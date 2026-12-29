<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\StoreFactory;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/** The tenant. Does NOT use BelongsToStore. */
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory, SoftDeletes;

    public const SLUG_REGEX = '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/';

    public const RESERVED_SLUGS = [
        'app', 'www', 'api', 'admin', 'painel', 'mail', 'static', 'cdn', 'suporte', 'ajuda', 'blog',
    ];

    protected $fillable = [
        'user_id', 'name', 'slug', 'description', 'whatsapp', 'logo_path', 'cover_path', 'brand_color',
        'zip_code', 'street', 'number', 'neighborhood', 'city', 'state',
        'is_open', 'accepts_delivery', 'accepts_pickup', 'min_order_cents',
        'delivery_time_minutes', 'pickup_time_minutes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'accepts_delivery' => 'boolean',
            'accepts_pickup' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<BusinessHour, $this> */
    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('position');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<Product, $this> check canBeOrdered() on the results */
    public function productsOnSale(): HasMany
    {
        return $this->products()
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->with(['optionGroups.options' => fn ($query) => $query->active()]);
    }

    /** @return HasMany<OptionGroup, $this> */
    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class)->orderBy('position');
    }

    /** @return HasMany<DeliveryZone, $this> */
    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Public example linked from the landing page. Nobody works there, so its orders are never saved. */
    public function isDemo(): bool
    {
        return $this->slug === DemoStoreSeeder::SLUG;
    }

    /** Why a customer could not finish an order here, even with the store open. Null when nothing is missing. */
    public function missingToSell(): ?string
    {
        if (! $this->productsOnSale()->get()->contains(fn (Product $product) => $product->canBeOrdered())) {
            return 'Falta um produto disponível no cardápio.';
        }

        if (! $this->accepts_pickup && ! ($this->accepts_delivery && $this->deliveryZones()->where('is_active', true)->exists())) {
            return 'Falta um bairro de entrega ou ativar a retirada.';
        }

        return null;
    }

    /** Manual switch AND inside a business-hours shift (no shifts registered = only the switch counts). */
    public function isOpenNow(?CarbonInterface $now = null): bool
    {
        if (! $this->is_open) {
            return false;
        }

        $hours = $this->businessHours;

        if ($hours->isEmpty()) {
            return true;
        }

        $now ??= now();

        return $hours->contains(fn (BusinessHour $shift) => $shift->coversInstant($now));
    }

    /** "Abre hoje às 18h". Null when the store is open, switched off or has no business hours. */
    public function nextOpeningLabel(?CarbonInterface $now = null): ?string
    {
        $now ??= now();

        if (! $this->is_open || $this->isOpenNow($now)) {
            return null;
        }

        // Up to 7, because the next shift may be on this same weekday, next week.
        foreach (range(0, 7) as $days) {
            $date = $now->toImmutable()->addDays($days);
            $opensAt = $this->businessHours
                ->where('weekday', $date->dayOfWeek)
                ->map(fn (BusinessHour $shift) => $date->setTimeFromTimeString($shift->opens_at))
                ->filter(fn (CarbonInterface $opening) => $opening->greaterThan($now))
                ->min();

            if ($opensAt !== null) {
                $day = match ($days) {
                    0 => 'hoje',
                    1 => 'amanhã',
                    default => BusinessHour::WEEKDAYS[$date->dayOfWeek],
                };

                return "Abre {$day} às ".$opensAt->format($opensAt->minute === 0 ? 'G\\h' : 'G\\hi');
            }
        }

        return null;
    }

    /**
     * Next per-store order number. Call inside the transaction that creates the order,
     * so the lock lasts until the order is saved.
     */
    public function nextOrderNumber(): int
    {
        return DB::transaction(function () {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $locked->increment('last_order_number');

            return (int) $locked->last_order_number;
        });
    }
}
