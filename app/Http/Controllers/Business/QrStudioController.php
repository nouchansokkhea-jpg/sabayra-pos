<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Services\Business\CategoryExperienceService;
use App\Services\Qr\QrCodeService;
use App\Services\Tenant\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QrStudioController extends Controller
{
    public function __construct(
        protected QrCodeService $qrCodeService,
        protected CategoryExperienceService $categoryExperience
    ) {}

    /**
     * Display QR Code Studio with category-aware framing and downloads.
     */
    public function index(): View
    {
        $business = TenantContext::get();
        $tablesEnabled = $this->categoryExperience->isModuleEnabled($business, 'tables');
        $tables = $tablesEnabled
            ? RestaurantTable::with('qrCode')->where('business_id', $business->id)->orderBy('table_number')->get()
            : collect();
        $publicMenuUrl = QrCodeService::getMenuUrl($business);
        $categoryMeta = $this->categoryExperience->meta($business);
        $storefrontConfig = $this->categoryExperience->storefrontConfig($business);

        $qrSettings = $business->theme_settings['qr'] ?? [
            'color' => '#f97316',
            'background' => '#ffffff',
            'frame' => 'minimal',
            'show_logo' => true,
        ];

        return view('business.qr.index', compact(
            'business',
            'tables',
            'tablesEnabled',
            'publicMenuUrl',
            'qrSettings',
            'categoryMeta',
            'storefrontConfig'
        ));
    }

    /**
     * Redirect direct GET visits to /app/qr-codes/settings back to QR Code Studio.
     */
    public function redirectToStudio(): RedirectResponse
    {
        return redirect()->route('business.qr.index');
    }

    /**
     * Save QR Code customization styles.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $business = TenantContext::get();

        $validated = $request->validate([
            'color' => ['required', 'string', 'max:20', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
            'background' => ['required', 'string', 'max:20', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
            'frame' => ['required', 'in:minimal,badge,standee'],
            'show_logo' => ['nullable', 'boolean'],
        ]);

        $settings = $business->theme_settings ?? [];
        $settings['qr'] = [
            'color' => strtolower($validated['color']),
            'background' => strtolower($validated['background']),
            'frame' => $validated['frame'],
            'show_logo' => $request->boolean('show_logo'),
        ];

        $business->update(['theme_settings' => $settings]);

        return redirect()
            ->route('business.qr.index')
            ->with('status', 'QR code branding settings saved successfully!');
    }
}
