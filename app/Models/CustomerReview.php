<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReview extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'business_id',
        'order_id',
        'customer_id',
        'product_id',
        'customer_name',
        'rating',
        'comment',
        'sentiment',
        'status',
        'merchant_response',
        'responded_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'responded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (CustomerReview $review): void {
            app(\App\Services\Notifications\BusinessNotificationService::class)->notifyReviewEvent($review);
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
