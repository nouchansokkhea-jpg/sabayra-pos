<?php

namespace App\Services\Qr;

use App\Models\Business;
use Illuminate\Support\Str;

class QrCodeService
{
    /**
     * Get the base URL for QR codes that mobile devices can reach.
     */
    public static function getBaseUrl(?Business $business = null): string
    {
        // 1. If currently handling a web request on a live public host (e.g. Render, Cloudflare tunnel, LAN IP)
        if (! app()->runningInConsole() && request()->hasHeader('Host')) {
            $currentHost = request()->getHost();
            if (! in_array($currentHost, ['localhost', '127.0.0.1', '::1'], true)) {
                $customPublicUrl = $business?->theme_settings['public_url'] ?? $business?->theme_settings['custom_domain'] ?? null;
                if ($customPublicUrl && ! Str::contains($customPublicUrl, ['kheatopup.store', 'localhost', '127.0.0.1'])) {
                    $parsedHost = parse_url(str_starts_with($customPublicUrl, 'http') ? $customPublicUrl : 'https://' . $customPublicUrl, PHP_URL_HOST);
                    if ($parsedHost === $currentHost) {
                        return rtrim(request()->schemeAndHttpHost(), '/');
                    }
                }

                return rtrim(request()->schemeAndHttpHost(), '/');
            }
        }

        // 2. Explicit QR_BASE_URL in config / .env (for local Wi-Fi LAN / tunnel testing)
        $qrUrl = config('menuhub.qr_base_url');
        if (is_string($qrUrl) && $qrUrl !== '' && ! self::isLoopbackUrl($qrUrl) && ! Str::contains($qrUrl, 'kheatopup.store')) {
            return rtrim($qrUrl, '/');
        }

        // 3. Business-specific public custom domain or tunnel URL
        if ($business) {
            $customPublicUrl = $business->theme_settings['public_url'] ?? $business->theme_settings['custom_domain'] ?? null;
            if (is_string($customPublicUrl) && trim($customPublicUrl) !== '' && ! Str::contains($customPublicUrl, 'kheatopup.store')) {
                $clean = rtrim(trim($customPublicUrl), '/');
                if (! str_starts_with($clean, 'http://') && ! str_starts_with($clean, 'https://')) {
                    $clean = 'https://' . $clean;
                }
                if (! self::isLoopbackUrl($clean)) {
                    return $clean;
                }
            }
        }

        // 4. Configured APP_URL if not localhost / 127.0.0.1 (used by queue workers in production)
        $appUrl = config('app.url');
        if (is_string($appUrl) && $appUrl !== '' && ! self::isLoopbackUrl($appUrl) && ! Str::contains($appUrl, 'kheatopup.store')) {
            return rtrim($appUrl, '/');
        }

        // 5. Hosting platform external URL (e.g. Render automatic RENDER_EXTERNAL_URL)
        $renderUrl = getenv('RENDER_EXTERNAL_URL') ?: ($_SERVER['RENDER_EXTERNAL_URL'] ?? null);
        if (is_string($renderUrl) && trim($renderUrl) !== '' && ! self::isLoopbackUrl($renderUrl)) {
            return rtrim(trim($renderUrl), '/');
        }

        // 6. Explicit localhost QR_BASE_URL if provided
        if (is_string($qrUrl) && $qrUrl !== '') {
            return rtrim($qrUrl, '/');
        }

        // 7. Fallback
        $requestOrigin = ! app()->runningInConsole() && request()->hasHeader('Host')
            ? request()->schemeAndHttpHost()
            : null;

        return rtrim($requestOrigin ?: ($appUrl ?: 'http://localhost'), '/');
    }

    /**
     * Determine whether a URL points to a local loopback host unreachable from remote phones.
     */
    public static function isLoopbackUrl(string $url): bool
    {
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));

        return in_array($host, ['', 'localhost', '127.0.0.1', '::1', '0.0.0.0'], true);
    }

    /**
     * Generate the public menu URL for a business.
     */
    public static function getMenuUrl(Business $business): string
    {
        return self::getBaseUrl($business) . '/' . $business->slug;
    }

    /**
     * Generate the table-specific ordering URL.
     */
    public static function getTableUrl(Business $business, string $tableNumber): string
    {
        return self::getBaseUrl($business) . '/' . $business->slug . '/table/' . $tableNumber;
    }
}
