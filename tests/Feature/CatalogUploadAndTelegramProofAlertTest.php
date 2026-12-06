<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMember;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Product;
use App\Models\TelegramConnection;
use App\Models\User;
use App\Services\Payment\PaymentGatewayVisibilityService;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogUploadAndTelegramProofAlertTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
        Storage::fake('local');
        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->business = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Bayon Bistro',
            'slug' => 'bayon-bistro',
            'business_type' => 'restaurant',
            'status' => 'active',
        ]);

        BusinessMember::create([
            'business_id' => $this->business->id,
            'user_id' => $this->owner->id,
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_category_and_product_forms_support_image_file_upload_and_reject_non_images(): void
    {
        // Views render multipart form and file input
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->get(route('business.categories.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->get(route('business.products.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        // Create Category with real PNG file upload (local disk fallback when Supabase is not configured)
        config(['services.supabase.url' => '', 'services.supabase.service_key' => '']);
        $catImage = UploadedFile::fake()->image('drinks.png', 240, 240);

        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.categories.store'), [
                'name_en' => 'Signature Drinks',
                'name_km' => 'ភេសជ្ជៈពិសេស',
                'image' => $catImage,
                'is_active' => '1',
            ])->assertRedirect(route('business.categories.index'));

        $category = Category::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->where('name_en', 'Signature Drinks')
            ->firstOrFail();

        $this->assertNotNull($category->image_url);
        $this->assertStringStartsWith('/storage/uploads/categories/', (string) $category->image_url);
        Storage::disk('public')->assertExists(ltrim(substr((string) $category->image_url, strlen('/storage/')), '/'));

        // Update Category with a new image upload
        $newCatImage = UploadedFile::fake()->image('drinks-updated.jpg', 300, 300);
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->put(route('business.categories.update', $category), [
                'name_en' => 'Signature Drinks',
                'slug' => $category->slug,
                'image' => $newCatImage,
                'is_active' => '1',
            ])->assertRedirect(route('business.categories.index'));

        $category->refresh();
        $this->assertStringEndsWith('.jpg', (string) $category->image_url);

        // Create & update Product with real image uploads
        $dishImage = UploadedFile::fake()->image('amok.png', 320, 320);
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.products.store'), [
                'name_en' => 'Fish Amok',
                'category_id' => $category->id,
                'product_type' => 'food',
                'base_price' => 6.50,
                'image' => $dishImage,
            ])->assertRedirect(route('business.products.index'));

        $product = Product::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->where('name_en', 'Fish Amok')
            ->firstOrFail();

        $this->assertNotNull($product->primary_image_url);
        $this->assertStringStartsWith('/storage/uploads/products/', (string) $product->primary_image_url);
        Storage::disk('public')->assertExists(ltrim(substr((string) $product->primary_image_url, strlen('/storage/')), '/'));

        // Edit Product form shows multipart & existing image preview
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->get(route('business.products.edit', $product))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        // Reject spoofed non-image payload on Category upload
        $fakePhp = UploadedFile::fake()->createWithContent('evil.png', '<?php echo "pwn"; ?>');
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.categories.store'), [
                'name_en' => 'Bad Category',
                'image' => $fakePhp,
            ])->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('categories', [
            'business_id' => $this->business->id,
            'name_en' => 'Bad Category',
        ]);
    }

    public function test_customer_payment_proof_submission_sends_photo_alert_to_owner_telegram_bot(): void
    {
        $botToken = '888777:PROOF_ALERT_BOT_SECRET_XYZ';
        TelegramConnection::withoutGlobalScopes()->create([
            'business_id' => $this->business->id,
            'user_id' => $this->owner->id,
            'connection_mode' => 'custom_bot',
            'bot_token' => $botToken,
            'chat_id' => '9988776655',
            'is_active' => true,
            'notifications_enabled' => true,
        ]);

        Http::fake([
            "https://api.telegram.org/bot{$botToken}/sendPhoto" => Http::response([
                'ok' => true,
                'result' => ['message_id' => 501],
            ], 200),
            "https://api.telegram.org/bot{$botToken}/sendMessage" => Http::response([
                'ok' => true,
                'result' => ['message_id' => 502],
            ], 200),
        ]);

        $order = Order::withoutGlobalScopes()->create([
            'business_id' => $this->business->id,
            'order_number' => 'ORD-PROOF-TG-1',
            'order_type' => 'takeaway',
            'customer_name' => 'Sophea',
            'customer_phone' => '012333444',
            'subtotal' => 8.40,
            'total_amount' => 8.40,
            'total_khr' => 34440,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'static_qr',
        ]);

        $proofToken = app(PaymentGatewayVisibilityService::class)->generateOrderProofToken($order);
        $proofPng = UploadedFile::fake()->image('aba_slip.png', 200, 200);

        $this->postJson("/{$this->business->slug}/order/{$order->order_number}/proof", [
            'proof_token' => $proofToken,
            'proof_file' => $proofPng,
            'customer_reference' => '100FT40572111056',
            'customer_note' => 'Paid via ABA Mobile',
        ])->assertStatus(201);

        $proof = PaymentProof::withoutGlobalScopes()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $proof->status);

        // Verify Telegram Bot sendPhoto multipart endpoint received the actual proof image & caption
        Http::assertSent(function ($request) use ($botToken): bool {
            if (! str_contains($request->url(), "/bot{$botToken}/sendPhoto")) {
                return false;
            }

            $body = $request->body();

            return str_contains($body, 'ORD-PROOF-TG-1')
                && str_contains($body, '100FT40572111056')
                && str_contains($body, 'name="photo"')
                && str_contains($body, '9988776655');
        });

        $this->assertDatabaseHas('telegram_notification_logs', [
            'business_id' => $this->business->id,
            'event_type' => 'order.payment_proof_submitted',
            'status' => 'sent',
        ]);

        $this->assertGreaterThan(0, $this->owner->notifications()->count());
    }

    public function test_telegram_proof_link_avoids_localhost_when_public_url_configured_and_switches_multi_business_safely(): void
    {
        config(['menuhub.qr_base_url' => 'https://sabayra-pos.onrender.com']);

        $secondBusiness = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Miss You Cafe',
            'slug' => 'miss-you-cafe',
            'business_type' => 'cafe',
            'status' => 'active',
        ]);
        BusinessMember::create([
            'business_id' => $secondBusiness->id,
            'user_id' => $this->owner->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $botToken = '777111:MULTI_BIZ_PROOF_BOT_SECRET';
        TelegramConnection::withoutGlobalScopes()->create([
            'business_id' => $secondBusiness->id,
            'user_id' => $this->owner->id,
            'connection_mode' => 'custom_bot',
            'bot_token' => $botToken,
            'chat_id' => '5544332211',
            'is_active' => true,
            'notifications_enabled' => true,
        ]);

        Http::fake([
            "https://api.telegram.org/bot{$botToken}/sendPhoto" => Http::response([
                'ok' => true,
                'result' => ['message_id' => 601],
            ], 200),
        ]);

        $order2 = Order::withoutGlobalScopes()->create([
            'business_id' => $secondBusiness->id,
            'order_number' => 'ORD-MISS-YOU-01',
            'order_type' => 'takeaway',
            'customer_name' => 'Dara',
            'customer_phone' => '012999888',
            'subtotal' => 1.00,
            'total_amount' => 1.00,
            'total_khr' => 4100,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'static_qr',
        ]);

        $proofToken = app(PaymentGatewayVisibilityService::class)->generateOrderProofToken($order2);
        $proofPng = UploadedFile::fake()->image('slip.png', 200, 200);

        $this->postJson("/{$secondBusiness->slug}/order/{$order2->order_number}/proof", [
            'proof_token' => $proofToken,
            'proof_file' => $proofPng,
        ])->assertStatus(201);

        // Link sent to Telegram uses live public base URL (NOT 127.0.0.1) + inline keyboard button
        Http::assertSent(function ($request) use ($botToken, $secondBusiness, $order2): bool {
            if (! str_contains($request->url(), "/bot{$botToken}/sendPhoto")) {
                return false;
            }

            $body = $request->body();
            $expectedUrl = "https://sabayra-pos.onrender.com/app/orders/{$order2->id}?business={$secondBusiness->id}";

            return str_contains($body, $expectedUrl)
                && ! str_contains($body, '127.0.0.1')
                && str_contains($body, 'Review & Approve Order');
        });

        // Owner currently active in Business 1 can still open Business 2 deep-link directly
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->get("/app/orders/{$order2->id}?business={$secondBusiness->id}")
            ->assertOk()
            ->assertSee('ORD-MISS-YOU-01');

        // Unrelated user CANNOT use ?business= to view Business 2 order
        $attacker = User::factory()->create();
        $attackerBiz = Business::create([
            'owner_id' => $attacker->id,
            'name' => 'Attacker Cafe',
            'slug' => 'attacker-cafe',
            'status' => 'active',
        ]);
        BusinessMember::create([
            'business_id' => $attackerBiz->id,
            'user_id' => $attacker->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        TenantContext::clear();
        $this->actingAs($attacker)
            ->withSession(['active_business_id' => $attackerBiz->id])
            ->get("/app/orders/{$order2->id}?business={$secondBusiness->id}")
            ->assertNotFound();
    }

    public function test_product_and_category_accept_pasted_base64_data_uri_and_stored_relative_paths(): void
    {
        config(['services.supabase.url' => '', 'services.supabase.service_key' => '']);

        $fakePng = UploadedFile::fake()->image('pasted.png', 160, 160);
        $rawPngBytes = file_get_contents($fakePng->getRealPath());
        $dataUri = 'data:image/png;base64,' . base64_encode((string) $rawPngBytes);

        // Pasted base64 data URI in Category image_url is decoded, verified, and persisted to storage
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.categories.store'), [
                'name_en' => 'Pasted Category',
                'image_url' => $dataUri,
                'is_active' => '1',
            ])->assertRedirect(route('business.categories.index'));

        $category = Category::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->where('name_en', 'Pasted Category')
            ->firstOrFail();

        $this->assertStringStartsWith('/storage/uploads/categories/', (string) $category->image_url);
        Storage::disk('public')->assertExists(ltrim(substr((string) $category->image_url, strlen('/storage/')), '/'));

        // Pasted base64 data URI (> 1000 chars) in Product primary_image_url stores as clean uploaded URL
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.products.store'), [
                'name_en' => 'Swag',
                'name_km' => 'អាវswag',
                'category_id' => $category->id,
                'product_type' => 'retail',
                'sku' => 'T1',
                'base_price' => 15.00,
                'primary_image_url' => $dataUri,
            ])->assertRedirect(route('business.products.index'));

        $product = Product::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->where('name_en', 'Swag')
            ->firstOrFail();

        $this->assertStringStartsWith('/storage/uploads/products/', (string) $product->primary_image_url);
        $this->assertLessThan(255, strlen((string) $product->primary_image_url));
        Storage::disk('public')->assertExists(ltrim(substr((string) $product->primary_image_url, strlen('/storage/')), '/'));

        // Updating product while keeping existing /storage/uploads/... relative URL succeeds
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->put(route('business.products.update', $product), [
                'name_en' => 'Swag Updated',
                'slug' => $product->slug,
                'category_id' => $category->id,
                'product_type' => 'retail',
                'base_price' => 18.00,
                'primary_image_url' => $product->primary_image_url,
            ])->assertRedirect(route('business.products.index'));

        $this->assertSame('/storage/uploads/products/', substr((string) $product->fresh()->primary_image_url, 0, 26));

        // Reject unsafe SVG data URIs or javascript: URLs
        $svgDataUri = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.products.store'), [
                'name_en' => 'XSS Tee',
                'category_id' => $category->id,
                'product_type' => 'retail',
                'base_price' => 12.00,
                'primary_image_url' => $svgDataUri,
            ])->assertSessionHasErrors('primary_image_url');

        $this->actingAs($this->owner)
            ->withSession(['active_business_id' => $this->business->id])
            ->post(route('business.products.store'), [
                'name_en' => 'JS Tee',
                'category_id' => $category->id,
                'product_type' => 'retail',
                'base_price' => 12.00,
                'primary_image_url' => 'javascript:alert(1)',
            ])->assertSessionHasErrors('primary_image_url');
    }
}
