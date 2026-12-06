<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\NotificationPreference;
use App\Models\PaymentProof;
use App\Models\TelegramConnection;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class SendTelegramPaymentProofPhotoJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new queued job instance.
     */
    public function __construct(
        public string $businessId,
        public string $proofId,
        public string $caption,
        public ?string $preview = null,
        public ?string $branchId = null,
        public ?string $reviewUrl = null,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(TelegramBotService $botService): void
    {
        $business = Business::find($this->businessId);

        if (! $business || $business->status !== 'active') {
            return;
        }

        $connection = TelegramConnection::withoutGlobalScopes()
            ->where('business_id', $this->businessId)
            ->first();

        if (! $connection || ! $connection->is_active || ! $connection->notifications_enabled) {
            return;
        }

        $resolved = NotificationPreference::resolveForBusiness($this->businessId);
        $eventPref = $resolved['order.payment_proof_submitted'] ?? null;

        if ($eventPref !== null) {
            if (! $eventPref['telegram_enabled']) {
                return;
            }

            if ($eventPref['branch_id'] !== null && $this->branchId !== null && $eventPref['branch_id'] !== $this->branchId) {
                return;
            }
        }

        $proof = PaymentProof::withoutGlobalScopes()
            ->where('business_id', $this->businessId)
            ->find($this->proofId);

        if (! $proof) {
            return;
        }

        $bytes = '';
        if (! empty($proof->file_path) && Storage::disk('local')->exists($proof->file_path)) {
            $bytes = (string) Storage::disk('local')->get($proof->file_path);
        }

        if ($bytes === '' && ! empty($proof->encoded_content)) {
            $decoded = base64_decode((string) $proof->encoded_content, true);
            if (is_string($decoded)) {
                $bytes = $decoded;
            }
        }

        $filename = $proof->original_filename ?: ('payment-proof-' . $proof->id . '.png');
        $replyMarkup = null;

        if (is_string($this->reviewUrl) && str_starts_with($this->reviewUrl, 'https://')) {
            $replyMarkup = [
                'inline_keyboard' => [[
                    [
                        'text' => 'Review & Approve Order',
                        'url' => $this->reviewUrl,
                    ],
                ]],
            ];
        }

        $botService->deliverPhotoForConnection(
            connection: $connection,
            eventType: 'order.payment_proof_submitted',
            photoBytes: $bytes,
            filename: $filename,
            caption: $this->caption,
            preview: $this->preview,
            replyMarkup: $replyMarkup,
        );
    }
}
