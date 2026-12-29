<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToStore;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * @property OrderStatus $status
 * @property FulfillmentType $fulfillment_type
 * @property PaymentMethod $payment_method
 * @property PaymentStatus $payment_status
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToStore, HasFactory;

    /** Mirrors the database defaults: the created hook reads the status before any refresh. */
    protected $attributes = [
        'status' => 'pending',
        'payment_status' => 'pending',
    ];

    protected $fillable = [
        'store_id', 'customer_id', 'number', 'status', 'fulfillment_type', 'payment_method', 'payment_status',
        'change_for_cents', 'customer_name', 'customer_phone',
        'address_street', 'address_number', 'address_complement', 'address_neighborhood', 'address_reference',
        'delivery_zone_id', 'subtotal_cents', 'delivery_fee_cents', 'total_cents', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'fulfillment_type' => FulfillmentType::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->public_id ??= (string) Str::ulid();
        });

        static::created(function (Order $order) {
            $order->statusHistories()->create(['status' => $order->status]);
        });
    }

    /** Public tracking URL uses the ULID, never the sequential id. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<DeliveryZone, $this> */
    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** Orders still in progress (panel kanban). */
    /** @param Builder<$this> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]);
    }

    public function transitionTo(OrderStatus $to): void
    {
        if (! $this->status->canTransitionTo($to)) {
            throw new InvalidArgumentException("Invalid transition: {$this->status->value} -> {$to->value}");
        }

        DB::transaction(function () use ($to) {
            $this->update(['status' => $to]);
            $this->statusHistories()->create(['status' => $to]);
        });
    }
}
