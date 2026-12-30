<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrdersChanged;
use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasPublicId;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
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
    use BelongsToStore, HasFactory, HasPublicId;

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
        static::created(function (Order $order) {
            $order->statusHistories()->create(['status' => $order->status]);
            OrdersChanged::dispatch($order->store_id);
        });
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

    /** The step the merchant takes next. Pickup orders have no courier. Null when the order is finished. */
    public function nextStatus(): ?OrderStatus
    {
        return match ($this->status) {
            OrderStatus::Pending => OrderStatus::Confirmed,
            OrderStatus::Confirmed => OrderStatus::Preparing,
            OrderStatus::Preparing => $this->fulfillment_type === FulfillmentType::Pickup
                ? OrderStatus::Completed
                : OrderStatus::OutForDelivery,
            OrderStatus::OutForDelivery => OrderStatus::Completed,
            OrderStatus::Completed, OrderStatus::Cancelled => null,
        };
    }

    public function transitionTo(OrderStatus $to, ?string $reason = null): void
    {
        DB::transaction(function () use ($to, $reason) {
            // Two screens may act on the same order: check the saved status, not the one loaded before.
            $current = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail()->status;

            if (! $current->canTransitionTo($to)) {
                throw new InvalidArgumentException("Invalid transition: {$current->value} -> {$to->value}");
            }

            $this->update(['status' => $to]);
            $this->statusHistories()->create(['status' => $to, 'reason' => $reason]);
            OrdersChanged::dispatch($this->store_id);
        });
    }
}
