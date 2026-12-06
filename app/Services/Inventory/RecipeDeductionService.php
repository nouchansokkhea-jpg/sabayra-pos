<?php

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Recipe;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RecipeDeductionService
{
    /**
     * Deduct raw ingredients for all items in an order that have associated recipes.
     */
    public function deductOrderIngredients(Order $order): void
    {
        $transitions = DB::transaction(function () use ($order): array {
            $recorded = [];

            // Idempotency: serialize per order and never deduct the same order's ingredients twice.
            Order::withoutGlobalScopes()->whereKey($order->id)->lockForUpdate()->first();

            $alreadyDeducted = InventoryMovement::withoutGlobalScopes()
                ->where('business_id', $order->business_id)
                ->where('type', 'recipe_deduction')
                ->where('reference_id', $order->order_number)
                ->exists();

            if ($alreadyDeducted) {
                return $recorded;
            }

            foreach ($order->items as $orderItem) {
                // Find matching recipe (variant-specific or base product)
                $recipe = null;

                if ($orderItem->variant_id) {
                    $recipe = Recipe::where('product_id', $orderItem->product_id)
                        ->where('variant_id', $orderItem->variant_id)
                        ->with('items.inventoryItem')
                        ->first();
                }

                if (!$recipe) {
                    $recipe = Recipe::where('product_id', $orderItem->product_id)
                        ->whereNull('variant_id')
                        ->with('items.inventoryItem')
                        ->first();
                }

                if (!$recipe || $recipe->items->isEmpty()) {
                    continue;
                }

                $multiplier = (float) $orderItem->quantity;

                foreach ($recipe->items as $recipeItem) {
                    if (! $recipeItem->inventoryItem) {
                        continue;
                    }

                    $inventoryItem = InventoryItem::withoutGlobalScopes()
                        ->where('business_id', $order->business_id)
                        ->whereKey($recipeItem->inventoryItem->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $inventoryItem) {
                        continue;
                    }

                    $deductQuantity = (float) $recipeItem->quantity * $multiplier;
                    $previousStock = (float) $inventoryItem->current_stock;

                    // Decrement stock
                    $inventoryItem->decrement('current_stock', $deductQuantity);
                    $freshItem = $inventoryItem->fresh();
                    $balanceAfter = (float) $freshItem->current_stock;

                    $recorded[] = [$freshItem, $previousStock, $balanceAfter];

                    // Record movement
                    InventoryMovement::create([
                        'business_id' => $order->business_id,
                        'inventory_item_id' => $inventoryItem->id,
                        'user_id' => Auth::id(),
                        'type' => 'recipe_deduction',
                        'quantity' => -$deductQuantity,
                        'balance_after' => $balanceAfter,
                        'cost_per_unit' => $inventoryItem->unit_cost,
                        'reference_id' => $order->order_number,
                        'reason' => "Recipe consumption: {$orderItem->product_name} x {$orderItem->quantity}",
                        'created_at' => now(),
                    ]);
                }
            }

            return $recorded;
        });

        DB::afterCommit(function () use ($transitions, $order): void {
            $service = app(\App\Services\Notifications\BusinessNotificationService::class);

            foreach ($transitions as [$freshItem, $previousStock, $balanceAfter]) {
                $service->notifyInventoryStockTransition($freshItem, $previousStock, $balanceAfter, $order->branch_id);
            }
        });
    }
}
