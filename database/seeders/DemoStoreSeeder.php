<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Example pizzeria, linked from the landing page. */
class DemoStoreSeeder extends Seeder
{
    public const SLUG = 'demo';

    public const EMAIL = 'demo@example.com';

    public const LOCAL_PASSWORD = 'password';

    /** @var array<string, list<array{string, string, int, list<string>}>> category => [product, description, price in cents, option groups] */
    private const MENU = [
        'Pizzas' => [
            ['Margherita', 'Molho de tomate, muçarela, tomate e manjericão fresco.', 4200, ['Tamanho', 'Borda', 'Adicionais']],
            ['Calabresa', 'Muçarela, calabresa fatiada, cebola roxa e azeitona.', 4600, ['Tamanho', 'Borda', 'Adicionais']],
            ['Quatro Queijos', 'Muçarela, provolone, parmesão e gorgonzola.', 5200, ['Tamanho', 'Borda', 'Adicionais']],
            ['Portuguesa', 'Muçarela, presunto, ovo, cebola, ervilha e azeitona.', 4700, ['Tamanho', 'Borda', 'Adicionais']],
        ],
        'Massas' => [
            ['Lasanha à bolonhesa', 'Massa fresca, molho bolonhesa e muçarela gratinada.', 3800, ['Adicionais']],
            ['Nhoque ao sugo', 'Nhoque de batata com molho de tomate e parmesão.', 3400, ['Adicionais']],
        ],
        'Bebidas' => [
            ['Refrigerante lata', '350 ml, bem gelado.', 700, ['Sabor']],
            ['Suco de laranja', 'Natural, 500 ml.', 1200, []],
            ['Água mineral', '500 ml.', 500, ['Gás']],
        ],
        'Sobremesas' => [
            ['Pudim de leite', 'Fatia com calda de caramelo.', 1400, []],
            ['Brownie de chocolate', 'Com nozes, servido morno.', 1600, []],
        ],
    ];

    /** @var array<string, array{int, int, array<string, int>}> group => [min, max, [option => price in cents]] */
    private const OPTION_GROUPS = [
        'Tamanho' => [1, 1, ['Média (6 fatias)' => 0, 'Grande (8 fatias)' => 1200, 'Família (12 fatias)' => 2400]],
        'Borda' => [0, 1, ['Catupiry' => 800, 'Cheddar' => 800]],
        'Adicionais' => [0, 3, ['Muçarela extra' => 600, 'Bacon' => 700, 'Parmesão' => 500, 'Azeitona' => 300]],
        'Sabor' => [1, 1, ['Cola' => 0, 'Guaraná' => 0, 'Laranja' => 0]],
        'Gás' => [1, 1, ['Sem gás' => 0, 'Com gás' => 0]],
    ];

    private const DELIVERY_ZONES = ['Centro' => 400, 'Jardim América' => 600, 'Vila Nova' => 600];

    public function run(): void
    {
        $existing = Store::withTrashed()->where('slug', self::SLUG)->first();

        if ($existing !== null) {
            // Demo stores created before the checkout have no zones, so they could not take deliveries.
            if ($existing->deliveryZones()->doesntExist()) {
                $this->createDeliveryZones($existing);
            }

            $this->command?->warn('A loja demo já existe. O cardápio não foi alterado.');

            return;
        }

        DB::transaction(function (): void {
            $store = $this->createStore();
            $this->createDeliveryZones($store);

            foreach (array_keys(self::OPTION_GROUPS) as $groupPosition => $name) {
                [$min, $max, $options] = self::OPTION_GROUPS[$name];
                $group = $store->optionGroups()->create([
                    'name' => $name, 'min_select' => $min, 'max_select' => $max, 'position' => $groupPosition,
                ]);

                foreach (array_keys($options) as $position => $option) {
                    $group->options()->create([
                        'store_id' => $store->id, 'name' => $option, 'price_cents' => $options[$option], 'position' => $position,
                    ]);
                }
            }

            $groupIds = $store->optionGroups()->pluck('id', 'name');

            foreach (array_keys(self::MENU) as $categoryPosition => $categoryName) {
                $category = $store->categories()->create(['name' => $categoryName, 'position' => $categoryPosition]);

                foreach (self::MENU[$categoryName] as $position => [$name, $description, $price, $groupNames]) {
                    $product = $store->products()->create([
                        'category_id' => $category->id, 'name' => $name, 'description' => $description,
                        'price_cents' => $price, 'position' => $position,
                    ]);

                    foreach ($groupNames as $groupPosition => $groupName) {
                        $product->optionGroups()->attach($groupIds[$groupName], ['position' => $groupPosition]);
                    }
                }
            }
        });
    }

    private function createDeliveryZones(Store $store): void
    {
        foreach (self::DELIVERY_ZONES as $name => $fee) {
            $store->deliveryZones()->create(['name' => $name, 'fee_cents' => $fee]);
        }
    }

    private function createStore(): Store
    {
        $owner = User::forceCreate([
            'name' => 'Forno & Brasa',
            'email' => self::EMAIL,
            'email_verified_at' => now(),
            // The demo store is public in production, so the known password is only for local use.
            'password' => app()->isLocal() ? self::LOCAL_PASSWORD : Str::random(40),
        ]);

        return $owner->store()->create([
            'name' => 'Forno & Brasa',
            'slug' => self::SLUG,
            'description' => 'Pizzas de forno a lenha, massas e sobremesas.',
            'whatsapp' => '11900000000',
            // No business hours: only the manual switch counts, so the demo is always open.
            'is_open' => true,
            'min_order_cents' => 3000,
            'delivery_time_minutes' => 45,
            'pickup_time_minutes' => 25,
        ]);
    }
}
