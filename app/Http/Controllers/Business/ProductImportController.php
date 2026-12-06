<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Tenant\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    /**
     * Maximum number of data rows accepted per CSV import (resource exhaustion guard).
     */
    public const MAX_IMPORT_ROWS = 2000;

    /**
     * Upper bound for numeric price / stock values accepted from CSV.
     */
    private const MAX_NUMERIC_VALUE = 99999999.99;

    /**
     * Show bulk product import screen.
     */
    public function index(): View
    {
        $business = TenantContext::get();
        $categories = Category::where('business_id', $business->id)->get();
        $totalProducts = Product::where('business_id', $business->id)->count();

        return view('business.products.import', compact('business', 'categories', 'totalProducts'));
    }

    /**
     * Download a clean CSV template for bulk importing products.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sabayra_products_import_template.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Name_English',
                'Name_Khmer',
                'Category',
                'Base_Price_USD',
                'Cost_Price_USD',
                'SKU',
                'Barcode',
                'Description_English',
                'Description_Khmer',
                'Stock_Quantity',
                'Unit'
            ]);

            fputcsv($handle, [
                'Iced Latte',
                'ឡាតេទឹកកក',
                'Coffee',
                '2.50',
                '0.80',
                'COF-LAT-01',
                '8851234567890',
                'Rich espresso with fresh milk and ice',
                'កាហ្វេអេសប្រេសសូជាមួយទឹកដោះគោស្រស់ និងទឹកកក',
                '100',
                'cup'
            ]);

            fputcsv($handle, [
                'Lok Lak Beef with Rice',
                'បាយឡុកឡាក់សាច់គោ',
                'Main Dishes',
                '5.50',
                '2.20',
                'FOOD-LL-01',
                '8859876543210',
                'Tender marinated beef stir-fried with lime pepper dip',
                'សាច់គោប្រឡាក់ទន់ឆាជាមួយទឹកត្រីម្រេចក្រូចឆ្មា',
                '50',
                'plate'
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Parse and import uploaded CSV records.
     */
    public function store(Request $request): RedirectResponse
    {
        $business = TenantContext::get();

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'The uploaded CSV file could not be read.']);
        }

        fgetcsv($handle);

        $rows = [];
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (! is_array($row) || empty($row[0]) || trim((string) $row[0]) === '') {
                continue;
            }

            if (count($rows) >= self::MAX_IMPORT_ROWS) {
                fclose($handle);

                return back()->withErrors([
                    'csv_file' => 'CSV imports are limited to ' . self::MAX_IMPORT_ROWS . ' products per file. Please split the file and try again.',
                ]);
            }

            $parsed = $this->parseRow($row);
            if ($parsed === null) {
                $skipped++;

                continue;
            }

            $rows[] = $parsed;
        }

        fclose($handle);

        $imported = DB::transaction(function () use ($business, $rows): int {
            $count = 0;

            foreach ($rows as $data) {
                $category = Category::firstOrCreate(
                    ['business_id' => $business->id, 'name_en' => $data['category']],
                    ['slug' => Str::slug($data['category']) ?: 'cat-' . Str::lower(Str::random(6))]
                );

                $baseSlug = Str::slug($data['name_en']) ?: 'product-' . Str::lower(Str::random(6));
                $slug = $baseSlug;
                $counter = 1;
                while (Product::where('business_id', $business->id)->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                Product::create([
                    'business_id' => $business->id,
                    'category_id' => $category->id,
                    'name_en' => $data['name_en'],
                    'name_km' => $data['name_km'],
                    'slug' => $slug,
                    'sku' => $data['sku'],
                    'barcode' => $data['barcode'],
                    'base_price' => $data['price'],
                    'cost_price' => $data['cost'],
                    'description_en' => $data['description_en'],
                    'description_km' => $data['description_km'],
                    'track_inventory' => $data['stock'] > 0,
                    'stock_quantity' => $data['stock'],
                    'unit' => $data['unit'],
                    'is_available' => true,
                ]);

                $count++;
            }

            return $count;
        });

        $message = "Successfully imported {$imported} products from CSV into your catalog!";
        if ($skipped > 0) {
            $message .= " {$skipped} invalid row(s) were skipped.";
        }

        return redirect()->route('business.products.index')->with('status', $message);
    }

    /**
     * Normalize and validate a single CSV row. Returns null when the row contains invalid values.
     *
     * @param  array<int, string|null>  $row
     * @return array{name_en: string, name_km: ?string, category: string, price: float, cost: float, sku: ?string, barcode: ?string, description_en: ?string, description_km: ?string, stock: float, unit: string}|null
     */
    private function parseRow(array $row): ?array
    {
        $price = $this->parseNonNegativeNumber($row[3] ?? null);
        $cost = $this->parseNonNegativeNumber($row[4] ?? null);
        $stock = $this->parseNonNegativeNumber($row[9] ?? null);

        if ($price === null || $cost === null || $stock === null) {
            return null;
        }

        return [
            'name_en' => $this->cleanString($row[0] ?? null, 255) ?? '',
            'name_km' => $this->cleanString($row[1] ?? null, 255),
            'category' => $this->cleanString($row[2] ?? null, 100) ?? 'General',
            'price' => $price,
            'cost' => $cost,
            'sku' => $this->cleanString($row[5] ?? null, 100),
            'barcode' => $this->cleanString($row[6] ?? null, 100),
            'description_en' => $this->cleanString($row[7] ?? null, 2000),
            'description_km' => $this->cleanString($row[8] ?? null, 2000),
            'stock' => $stock,
            'unit' => $this->cleanString($row[10] ?? null, 50) ?? 'item',
        ];
    }

    private function cleanString(?string $value, int $maxLength): ?string
    {
        $clean = trim(strip_tags((string) $value));

        return $clean === '' ? null : Str::limit($clean, $maxLength, '');
    }

    private function parseNonNegativeNumber(?string $value): ?float
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return 0.00;
        }

        if (! is_numeric($trimmed)) {
            return null;
        }

        $number = (float) $trimmed;
        if ($number < 0 || $number > self::MAX_NUMERIC_VALUE || ! is_finite($number)) {
            return null;
        }

        return round($number, 2);
    }
}
