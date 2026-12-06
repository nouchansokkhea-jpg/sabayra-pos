<?php

namespace App\Services\Storage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SupabaseStorageService
{
    /**
     * Allowed real image MIME types mapped to safe canonical file extensions.
     *
     * @var array<string, string>
     */
    private const ALLOWED_MIME_MAP = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    protected string $baseUrl;
    protected string $serviceKey;
    protected string $anonKey;
    protected string $bucket;
    protected bool $verifySsl;

    public function __construct()
    {
        $rawUrl = (string) config('services.supabase.url', '');
        // Normalize baseUrl by stripping trailing slash or /rest/v1/
        $this->baseUrl = (string) preg_replace('#(/rest/v1/?|/storage/v1/?|/)$#', '', $rawUrl);
        $this->serviceKey = (string) config('services.supabase.service_key', '');
        $this->anonKey = (string) config('services.supabase.anon_key', '');
        $this->bucket = (string) config('services.supabase.bucket', 'menuhub-assets');
        // Always enforce TLS verification in production regardless of override env flag.
        $this->verifySsl = app()->isProduction()
            ? true
            : (bool) config('services.supabase.verify_ssl', true);
    }

    /**
     * Maximum default decoded byte size (5 MB) for uploaded or pasted image assets.
     */
    private const DEFAULT_MAX_BYTES = 5242880;

    /**
     * Build a Laravel validation closure accepting https URLs, stored /storage/ paths, or safe PNG/JPG/WebP/GIF data URIs.
     */
    public static function imageReferenceRule(int $maxBytes = self::DEFAULT_MAX_BYTES): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail) use ($maxBytes): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value)) {
                $fail("The {$attribute} must be a valid image URL or pasted image.");

                return;
            }

            $trimmed = trim($value);

            if ($trimmed === '') {
                return;
            }

            if (stripos($trimmed, 'data:') === 0) {
                try {
                    self::decodeImageDataUri($trimmed, $maxBytes);
                } catch (InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }

                return;
            }

            if (str_starts_with($trimmed, '/storage/')) {
                if (
                    strlen($trimmed) > 1000
                    || str_contains($trimmed, '..')
                    || preg_match('/[\x00-\x1F\x7F\s]/', $trimmed) === 1
                ) {
                    $fail("The {$attribute} path is invalid or exceeds 1000 characters.");
                }

                return;
            }

            if (strlen($trimmed) > 1000) {
                $fail("The {$attribute} field must not be greater than 1000 characters.");

                return;
            }

            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true) || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
                $fail("The {$attribute} field must be a valid http(s) URL or a pasted PNG/JPG/WebP/GIF image.");
            }
        };
    }

    /**
     * Validate and decode a base64 image data URI into verified raw image bytes.
     *
     * @throws InvalidArgumentException
     */
    public static function decodeImageDataUri(string $dataUri, int $maxBytes = self::DEFAULT_MAX_BYTES): string
    {
        if (! preg_match('#^data:(image/(?:png|jpeg|jpg|webp|gif));base64,([A-Za-z0-9+/=\s]+)$#i', trim($dataUri), $matches)) {
            throw new InvalidArgumentException('Pasted image data must be a valid base64 PNG, JPG, WebP, or GIF image.');
        }

        $maxBase64Length = (int) ceil($maxBytes * 1.4) + 128;
        if (strlen($matches[2]) > $maxBase64Length) {
            $maxMb = (int) max(1, round($maxBytes / 1048576));
            throw new InvalidArgumentException("Pasted image data exceeds the {$maxMb} MB limit.");
        }

        $decoded = base64_decode((string) preg_replace('/\s+/', '', $matches[2]), true);
        if (! is_string($decoded) || $decoded === '') {
            throw new InvalidArgumentException('Pasted image data is corrupted or invalid.');
        }

        if (strlen($decoded) > $maxBytes) {
            $maxMb = (int) max(1, round($maxBytes / 1048576));
            throw new InvalidArgumentException("Pasted image exceeds the {$maxMb} MB limit.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($decoded);
        if (! array_key_exists($detectedMime, self::ALLOWED_MIME_MAP) || @getimagesizefromstring($decoded) === false) {
            throw new InvalidArgumentException('Pasted image must be a genuine PNG, JPG, WebP, or GIF image.');
        }

        return $decoded;
    }

    /**
     * Decode a validated base64 image data URI and upload it cleanly to storage.
     */
    public function uploadDataUri(string $dataUri, string $folder = 'uploads', int $maxBytes = self::DEFAULT_MAX_BYTES): string
    {
        $bytes = self::decodeImageDataUri($dataUri, $maxBytes);
        $storedUrl = $this->upload($bytes, $folder);

        if (! is_string($storedUrl) || $storedUrl === '') {
            throw new InvalidArgumentException('Unable to store pasted image.');
        }

        return $storedUrl;
    }

    /**
     * Resolve final stored image URL from an uploaded file or pasted URL / base64 data URI.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function resolveSubmittedImageUrl(
        ?UploadedFile $file,
        ?string $rawUrl,
        string $folder,
        int $maxBytes = self::DEFAULT_MAX_BYTES,
        string $fileField = 'image',
        string $urlField = 'image_url'
    ): ?string {
        if ($file instanceof UploadedFile) {
            try {
                return $this->upload($file, $folder);
            } catch (InvalidArgumentException $e) {
                throw \Illuminate\Validation\ValidationException::withMessages([$fileField => $e->getMessage()]);
            }
        }

        $trimmed = trim((string) ($rawUrl ?? ''));
        if ($trimmed === '') {
            return null;
        }

        if (stripos($trimmed, 'data:') === 0) {
            try {
                return $this->uploadDataUri($trimmed, $folder, $maxBytes);
            } catch (InvalidArgumentException $e) {
                throw \Illuminate\Validation\ValidationException::withMessages([$urlField => $e->getMessage()]);
            }
        }

        return $trimmed;
    }

    /**
     * Upload an uploaded image file or raw image bytes to Supabase Storage bucket.
     *
     * @param  UploadedFile|string  $file
     * @param  string  $folder  e.g. 'products', 'logos', 'covers'
     * @return string|null Public URL of the uploaded asset
     */
    public function upload(UploadedFile|string $file, string $folder = 'uploads'): ?string
    {
        $safeFolder = $this->sanitizeFolder($folder);

        if ($file instanceof UploadedFile) {
            $contents = @file_get_contents($file->getRealPath());
        } else {
            $contents = $file;
        }

        if (! is_string($contents) || $contents === '') {
            throw new InvalidArgumentException('Uploaded image file is empty or unreadable.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($contents);
        $imageInfo = @getimagesizefromstring($contents);

        if (! array_key_exists($detectedMime, self::ALLOWED_MIME_MAP) || $imageInfo === false) {
            throw new InvalidArgumentException('Invalid image file. Only genuine PNG, JPG, WebP, or GIF images are accepted.');
        }

        $extension = self::ALLOWED_MIME_MAP[$detectedMime];
        $fileName = Str::uuid() . '_' . time() . '.' . $extension;
        $path = "{$safeFolder}/{$fileName}";

        if ($this->baseUrl !== '' && $this->serviceKey !== '') {
            $uploadUrl = "{$this->baseUrl}/storage/v1/object/{$this->bucket}/{$path}";

            $client = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => "Bearer {$this->serviceKey}",
                    'apiKey' => $this->serviceKey,
                    'Content-Type' => $detectedMime,
                ]);

            if (! $this->verifySsl) {
                $client = $client->withoutVerifying();
            }

            try {
                $response = $client->withBody($contents, $detectedMime)->post($uploadUrl);

                if ($response->successful()) {
                    return $this->getPublicUrl($path);
                }
            } catch (\Throwable) {
                // Fall back to local public storage disk when remote storage is unreachable.
            }
        }

        // Fallback to local public storage disk using canonical UUID filename and verified extension.
        $localPath = "uploads/{$safeFolder}/{$fileName}";
        \Illuminate\Support\Facades\Storage::disk('public')->put($localPath, $contents);

        return "/storage/{$localPath}";
    }

    /**
     * Get the public URL for an asset in Supabase Storage.
     */
    public function getPublicUrl(string $path): string
    {
        $cleanPath = $this->sanitizeObjectPath($path);

        return "{$this->baseUrl}/storage/v1/object/public/{$this->bucket}/{$cleanPath}";
    }

    /**
     * Delete an asset from Supabase Storage.
     */
    public function delete(string $path): bool
    {
        if ($this->baseUrl === '' || $this->serviceKey === '') {
            return false;
        }

        $cleanPath = $this->sanitizeObjectPath($path);
        $deleteUrl = "{$this->baseUrl}/storage/v1/object/{$this->bucket}/{$cleanPath}";

        $client = Http::timeout(15)
            ->withHeaders([
                'Authorization' => "Bearer {$this->serviceKey}",
                'apiKey' => $this->serviceKey,
            ]);

        if (! $this->verifySsl) {
            $client = $client->withoutVerifying();
        }

        $response = $client->delete($deleteUrl);

        return $response->successful();
    }

    private function sanitizeFolder(string $folder): string
    {
        $segments = array_filter(
            explode('/', str_replace('\\', '/', trim($folder))),
            static fn (string $seg): bool => $seg !== '' && $seg !== '.' && $seg !== '..' && preg_match('/^[A-Za-z0-9_-]+$/', $seg) === 1
        );

        return $segments !== [] ? implode('/', $segments) : 'uploads';
    }

    private function sanitizeObjectPath(string $path): string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            throw new InvalidArgumentException('Invalid storage object path.');
        }

        return $normalized;
    }
}
