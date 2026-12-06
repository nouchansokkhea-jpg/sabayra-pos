<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\BusinessMember;
use App\Models\BusinessPaymentConfig;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductVariant;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RestaurantTable;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\Inventory\RecipeDeductionService;
use App\Services\Security\TwoFactorAuthenticationService;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnterpriseSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    private function createBusinessWithOwner(string $name, string $slug, string $type = 'restaurant'): array
    {
        $owner = User::factory()->create();
        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'slug' => $slug,
            'business_type' => $type,
            'status' => 'active',
        ]);

        BusinessMember::create([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        return [$owner, $business];
    }

    public function test_cross_tenant_route_binding_and_foreign_key_injection_are_blocked(): void
    {
        [$ownerA, $bizA] = $this->createBusinessWithOwner('Tenant Alpha', 'tenant-alpha');
        [$ownerB, $bizB] = $this->createBusinessWithOwner('Tenant Beta', 'tenant-beta');

        TenantContext::set($bizA);
        $catA = Category::create(['business_id' => $bizA->id, 'name_en' => 'Mains', 'slug' => 'mains']);
        $prodA = Product::create([
            'business_id' => $bizA->id,
            'category_id' => $catA->id,
            'name_en' => 'Secret Dish',
            'slug' => 'secret-dish',
            'product_type' => 'food',
            'base_price' => 12.00,
            'cost_price' => 4.25,
            'is_available' => true,
        ]);
        $variantA = ProductVariant::create([
            'product_id' => $prodA->id,
            'name_en' => 'Promo Hacked',
            'price_adjustment' => -11.99,
            'stock_quantity' => 10,
        ]);
        $addonA = ProductAddon::create([
            'business_id' => $bizA->id,
            'name_en' => 'Secret Addon',
            'price' => 1.00,
        ]);
        $invA = InventoryItem::create([
            'business_id' => $bizA->id,
            'name_en' => 'Secret Rice',
            'unit' => 'kg',
            'current_stock' => 50,
            'unit_cost' => 1.00,
        ]);
        $tableA = RestaurantTable::create([
            'business_id' => $bizA->id,
            'table_number' => 'A1',
            'capacity' => 4,
            'status' => 'available',
        ]);
        $branchA = BusinessBranch::create([
            'business_id' => $bizA->id,
            'name' => 'Alpha Main',
            'is_active' => true,
        ]);
        $orderA = Order::create([
            'business_id' => $bizA->id,
            'order_number' => 'ORD-ALPHA-1',
            'order_type' => 'dine_in',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 12.00,
            'total_amount' => 12.00,
            'total_khr' => 49200,
        ]);
        TenantContext::clear();

        // Cross-tenant route-model binding returns 404 before controller execution
        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->put(route('business.products.update', $prodA), [
                'name_en' => 'Pwned',
                'slug' => 'pwned',
                'product_type' => 'food',
                'base_price' => 0.01,
            ])->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->put(route('business.categories.update', $catA), [
                'name_en' => 'Pwned Cat',
                'slug' => 'pwned-cat',
            ])->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->post(route('business.inventory.adjust-stock', $invA), [
                'type' => 'out',
                'quantity' => 10,
                'reason' => 'Tamper',
            ])->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->post(route('business.kitchen.bump', $orderA))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->put(route('business.tables.update', $tableA), [
                'capacity' => 99,
                'status' => 'occupied',
            ])->assertNotFound();

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->put(route('business.branches.update', $branchA), [
                'name' => 'Pwned Branch',
            ])->assertNotFound();

        $this->assertSame('Secret Dish', Product::withoutGlobalScopes()->findOrFail($prodA->id)->name_en);
        $this->assertSame(50.0, (float) InventoryItem::withoutGlobalScopes()->findOrFail($invA->id)->current_stock);

        // Cross-tenant FK injection on Product & Recipe creation is rejected with 422
        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->post(route('business.products.store'), [
                'name_en' => 'Legit Beta Item',
                'category_id' => $catA->id,
                'product_type' => 'food',
                'base_price' => 5.00,
                'addons' => [$addonA->id],
            ])->assertSessionHasErrors(['category_id', 'addons.0']);

        $catB = Category::withoutGlobalScopes()->create(['business_id' => $bizB->id, 'name_en' => 'Beta Cat', 'slug' => 'beta-cat']);
        $prodB = Product::withoutGlobalScopes()->create([
            'business_id' => $bizB->id,
            'category_id' => $catB->id,
            'name_en' => 'Beta Dish',
            'slug' => 'beta-dish',
            'product_type' => 'food',
            'base_price' => 10.00,
            'is_available' => true,
        ]);

        $this->actingAs($ownerB)
            ->withSession(['active_business_id' => $bizB->id])
            ->post(route('business.recipes.store'), [
                'product_id' => $prodA->id,
                'items' => [['inventory_item_id' => $invA->id, 'quantity' => 1]],
            ])->assertSessionHasErrors(['product_id', 'items.0.inventory_item_id']);

        // Cross-tenant variant_id on public checkout for Business B is ignored (charged full Beta price)
        $checkout = $this->postJson("/{$bizB->slug}/checkout", [
            'customer_name' => 'Tester',
            'customer_phone' => '012345678',
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'items' => [[
                'product_id' => $prodB->id,
                'variant_id' => $variantA->id,
                'quantity' => 1,
            ]],
        ])->assertOk();

        $createdOrder = Order::withoutGlobalScopes()->where('order_number', $checkout->json('order_number'))->firstOrFail();
        $this->assertEquals(10.00, (float) $createdOrder->total_amount);
        $this->assertNull($createdOrder->items()->first()->variant_id);
    }

    public function test_cross_tenant_global_spatie_role_bleed_is_blocked_and_per_business_rbac_enforced(): void
    {
        [$ownerA, $bizA] = $this->createBusinessWithOwner('Cafe One', 'cafe-one');
        [$ownerB, $bizB] = $this->createBusinessWithOwner('Cafe Two', 'cafe-two');

        // Simulate legacy global Spatie role assignment on ownerA
        $spatieOwnerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $ownerA->assignRole($spatieOwnerRole);

        // Invite ownerA as low-privilege 'waiter' in Business B
        BusinessMember::create([
            'business_id' => $bizB->id,
            'user_id' => $ownerA->id,
            'role' => 'waiter',
            'is_active' => true,
        ]);

        $orderB = Order::withoutGlobalScopes()->create([
            'business_id' => $bizB->id,
            'order_number' => 'ORD-B-RBAC',
            'order_type' => 'dine_in',
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'payment_method' => 'bank_transfer',
            'subtotal' => 5.00,
            'total_amount' => 5.00,
            'total_khr' => 20500,
        ]);

        // Inside Business B, waiter CANNOT access owner/manager/cashier controls despite global role on Business A
        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->get(route('business.settings.index', ['section' => 'payment']))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->get(route('business.reports.index'))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->get(route('business.reports.export'))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->post(route('business.orders.payment.approve', $orderB))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->get(route('business.staff.index'))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizB->id])
            ->get(route('business.ai.overview'))
            ->assertForbidden();

        // Switching back to Business A restores owner access seamlessly
        $this->actingAs($ownerA)
            ->withSession(['active_business_id' => $bizA->id])
            ->get(route('business.reports.index'))
            ->assertOk();
    }

    public function test_pos_shift_close_ownership_and_under_tendered_cash_controls(): void
    {
        [$owner, $biz] = $this->createBusinessWithOwner('POS Bistro', 'pos-bistro');

        $cashier1 = User::factory()->create();
        $cashier2 = User::factory()->create();
        BusinessMember::create(['business_id' => $biz->id, 'user_id' => $cashier1->id, 'role' => 'cashier', 'is_active' => true]);
        BusinessMember::create(['business_id' => $biz->id, 'user_id' => $cashier2->id, 'role' => 'cashier', 'is_active' => true]);

        $cat = Category::withoutGlobalScopes()->create(['business_id' => $biz->id, 'name_en' => 'Drinks', 'slug' => 'drinks']);
        $prod = Product::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'category_id' => $cat->id,
            'name_en' => 'Espresso',
            'slug' => 'espresso',
            'product_type' => 'beverage',
            'base_price' => 5.00,
            'is_available' => true,
        ]);

        $session = PosSession::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'user_id' => $cashier1->id,
            'opening_cash' => 25.00,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // Cashier 2 cannot close Cashier 1's register shift
        $this->actingAs($cashier2)
            ->withSession(['active_business_id' => $biz->id])
            ->post(route('business.pos.close-session', $session), ['closing_cash' => 25.00])
            ->assertForbidden();
        $this->assertSame('open', $session->fresh()->status);

        // Cashier 1 cannot check out cash with amount_tendered less than total_amount
        $this->actingAs($cashier1)
            ->withSession(['active_business_id' => $biz->id])
            ->postJson(route('business.pos.checkout'), [
                'order_type' => 'takeaway',
                'payment_method' => 'cash',
                'amount_tendered' => 1.00,
                'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            ])->assertStatus(422);
    }

    public function test_password_reset_never_leaks_tokens_and_avoids_account_enumeration(): void
    {
        $user = User::factory()->create(['email' => 'merchant@sabayra.test']);

        $resExisting = $this->post('/forgot-password', ['email' => 'merchant@sabayra.test']);
        $resUnknown = $this->post('/forgot-password', ['email' => 'nobody@sabayra.test']);

        $resExisting->assertSessionMissing('direct_reset_url');
        $resUnknown->assertSessionMissing('direct_reset_url');
        $resExisting->assertSessionMissing('errors');
        $resUnknown->assertSessionMissing('errors');

        $this->assertSame(
            'If an active account exists for that email address, a password reset link has been sent.',
            session('status')
        );

        // Even when mailer fails, no token URL or raw error leaks
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP connection refused: secret-host'));
        $resMailerFail = $this->post('/forgot-password', ['email' => 'merchant@sabayra.test']);
        $resMailerFail->assertSessionMissing('direct_reset_url');
        $resMailerFail->assertSessionMissing('errors');
    }

    public function test_suspended_user_and_suspended_business_are_blocked_and_cannot_self_unsuspend(): void
    {
        [$owner, $biz] = $this->createBusinessWithOwner('Suspended Shop', 'suspended-shop');

        $staff = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
            'status' => 'suspended',
        ]);
        BusinessMember::create([
            'business_id' => $biz->id,
            'user_id' => $staff->id,
            'role' => 'cashier',
            'is_active' => true,
        ]);

        // Suspended user blocked at login
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'StrongPass123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active user suspended mid-session gets terminated on next request
        $activeStaff = User::factory()->create(['status' => 'active']);
        BusinessMember::create([
            'business_id' => $biz->id,
            'user_id' => $activeStaff->id,
            'role' => 'cashier',
            'is_active' => true,
        ]);
        $activeStaff->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($activeStaff)
            ->withSession(['active_business_id' => $biz->id])
            ->get('/app')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // Suspended business is blocked on dashboard and public storefront, and cannot self-unsuspend
        $biz->update(['status' => 'suspended']);

        $this->actingAs($owner)
            ->withSession(['active_business_id' => $biz->id])
            ->get('/app')
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession(['active_business_id' => $biz->id])
            ->put(route('business.settings.general.update'), [
                'status' => 'active',
                'slug' => 'suspended-shop',
            ])->assertForbidden();
        $this->assertSame('suspended', $biz->fresh()->status);

        $this->get('/suspended-shop')->assertNotFound();
    }

    public function test_password_change_invalidates_other_sessions_and_super_admin_mfa_gate_enforced(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('InitialPass123!'),
        ]);

        // Establish valid session fingerprint for device 1
        $this->actingAs($user)
            ->get('/account/security')
            ->assertOk();

        // Simulate stolen session cookie holding old password fingerprint
        $staleFingerprint = hash_hmac('sha256', (string) $user->password, (string) config('app.key'));
        $user->forceFill(['password' => Hash::make('RotatedPass123!')])->save();

        $this->actingAs($user)
            ->withSession(["sabayra_pw_hash_{$user->id}" => $staleFingerprint])
            ->get('/account/security')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // Super Admin MFA policy enforcement
        Config::set('security.require_super_admin_mfa', true);
        $admin = User::factory()->create(['is_super_admin' => true]);

        // Un-enrolled Super Admin redirected to /account/security
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('account.security.index'));

        // Enrolling TOTP on /account/security unlocks /admin
        $this->actingAs($admin)
            ->post(route('account.security.2fa.setup'))
            ->assertRedirect(route('account.security.index'));

        $admin->refresh();
        $code = app(TwoFactorAuthenticationService::class)->getCurrentCode((string) $admin->two_factor_secret);

        $this->actingAs($admin)
            ->post(route('account.security.2fa.confirm'), ['code' => $code])
            ->assertRedirect(route('account.security.index'));

        $this->actingAs($admin->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($admin->fresh())
            ->get(route('admin.activity-logs.index', ['tab' => 'security']))
            ->assertOk()
            ->assertSee('Security Audit Trail');
    }

    public function test_security_headers_debug_db_removed_xss_sinks_csv_injection_and_storefront_secrets_fixed(): void
    {
        [$owner, $biz] = $this->createBusinessWithOwner('Hardened Cafe', 'hardened-cafe');
        $biz->update([
            'theme_settings' => [
                'primary_color' => 'red; background:url(javascript:alert(1))',
                'font' => "Inter; } body::before { content:'xss'; } /*",
                'layout' => 'invalid_xss',
            ],
        ]);

        $cat = Category::withoutGlobalScopes()->create(['business_id' => $biz->id, 'name_en' => 'Tea', 'slug' => 'tea']);
        Product::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'category_id' => $cat->id,
            'name_en' => 'Jasmine Tea',
            'slug' => 'jasmine-tea',
            'product_type' => 'beverage',
            'base_price' => 3.50,
            'cost_price' => 0.77,
            'is_available' => true,
        ]);

        // /debug-db route no longer exists
        $this->get('/debug-db')->assertNotFound();

        // Storefront sanitizes CSS XSS & does NOT expose internal cost_price
        $storeRes = $this->get("/{$biz->slug}")->assertOk();
        $storeRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $storeRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $storeRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $html = (string) $storeRes->getContent();
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
        $this->assertStringNotContainsString("content:'xss'", $html);
        $this->assertStringNotContainsString('"cost_price"', $html);

        // CSV Export neutralizes spreadsheet formulas
        Order::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'order_number' => 'ORD-CSV-1',
            'order_type' => 'takeaway',
            'customer_name' => '=HYPERLINK("https://evil.example","Click")',
            'customer_phone' => '+855123456',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 3.50,
            'total_amount' => 3.50,
            'total_khr' => 14350,
        ]);

        $csvRes = $this->actingAs($owner)
            ->withSession(['active_business_id' => $biz->id])
            ->get(route('business.reports.export'))
            ->assertOk();

        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csvContent);
    }

    public function test_aba_webhook_rejects_partial_signature_and_amount_mismatch_recipe_deduction_idempotent_and_security_logs_immutable(): void
    {
        [$owner, $biz] = $this->createBusinessWithOwner('PaySafe Store', 'paysafe-store');
        $secretKey = 'aba-strict-raw-body-hmac-secret';

        BusinessPaymentConfig::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'aba_payway_enabled' => true,
            'aba_merchant_id' => 'ec999111',
            'aba_api_key' => $secretKey,
            'aba_environment' => 'sandbox',
        ]);

        $order = Order::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'order_number' => 'ORD-ABA-SEC',
            'order_type' => 'takeaway',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'aba_payway',
            'subtotal' => 10.00,
            'total_amount' => 10.00,
            'total_khr' => 41000,
        ]);

        $tx = PaymentTransaction::withoutGlobalScopes()->create([
            'business_id' => $biz->id,
            'order_id' => $order->id,
            'gateway' => 'aba_payway',
            'reference_number' => 'ABA-REF-SEC-1',
            'amount' => 10.00,
            'currency' => 'USD',
            'status' => 'pending',
            'idempotency_key' => 'aba:sec:1',
        ]);

        // Legacy partial signature over reference+status ONLY (not full raw body) must be rejected
        $payloadArray = ['tran_id' => $tx->reference_number, 'status' => '0', 'amount' => 0.01];
        $rawBody = (string) json_encode($payloadArray);
        $partialSig = base64_encode(hash_hmac('sha512', $tx->reference_number . '0', $secretKey, true));

        $this->call(
            'POST',
            "/webhooks/aba-payway/{$tx->reference_number}",
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYWAY_HMAC_SHA512' => $partialSig],
            $rawBody
        )->assertStatus(403);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Full raw-body signature with mismatched amount must also be rejected (422)
        $fullSigWrongAmt = base64_encode(hash_hmac('sha512', $rawBody, $secretKey, true));
        $this->call(
            'POST',
            "/webhooks/aba-payway/{$tx->reference_number}",
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYWAY_HMAC_SHA512' => $fullSigWrongAmt],
            $rawBody
        )->assertStatus(422);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // RecipeDeductionService runs idempotently even if invoked twice for the same order
        TenantContext::set($biz);
        $cat = Category::create(['business_id' => $biz->id, 'name_en' => 'Food', 'slug' => 'food']);
        $prod = Product::create([
            'business_id' => $biz->id,
            'category_id' => $cat->id,
            'name_en' => 'Matcha Latte',
            'slug' => 'matcha-latte',
            'product_type' => 'beverage',
            'base_price' => 4.00,
        ]);
        $inv = InventoryItem::create([
            'business_id' => $biz->id,
            'name_en' => 'Matcha Powder',
            'unit' => 'g',
            'current_stock' => 100,
            'unit_cost' => 0.10,
        ]);
        $recipe = Recipe::create(['product_id' => $prod->id, 'yield_quantity' => 1]);
        RecipeItem::create([
            'recipe_id' => $recipe->id,
            'inventory_item_id' => $inv->id,
            'quantity' => 10,
            'unit' => 'g',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $prod->id,
            'product_name' => 'Matcha Latte',
            'unit_price' => 4.00,
            'quantity' => 2,
            'subtotal' => 8.00,
        ]);

        $deductor = new RecipeDeductionService();
        $deductor->deductOrderIngredients($order->fresh('items'));
        $deductor->deductOrderIngredients($order->fresh('items'));

        $this->assertEquals(80.0, (float) $inv->fresh()->current_stock);
        $this->assertSame(
            1,
            InventoryMovement::withoutGlobalScopes()
                ->where('business_id', $biz->id)
                ->where('reference_id', $order->order_number)
                ->count()
        );
        TenantContext::clear();

        // SecurityLog is immutable at the application model layer
        $log = SecurityLog::create([
            'user_id' => $owner->id,
            'business_id' => $biz->id,
            'event_type' => 'audit_immutability_test',
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(\LogicException::class);
        $log->update(['event_type' => 'tampered']);
    }
}
