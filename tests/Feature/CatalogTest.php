<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** @param array<string, mixed> $attributes */
function catalogProduct(Category $category, array $attributes = []): Product
{
    return Product::create([
        'store_id' => $category->store_id, 'category_id' => $category->id, 'name' => 'Margherita', 'price_cents' => 4200, ...$attributes,
    ]);
}

beforeEach(function () {
    Storage::fake('public');
    $this->store = Store::factory()->create();
    $this->category = $this->store->categories()->create(['name' => 'Pizzas']);
    $this->other = Store::factory()->create()->categories()->create(['name' => 'Alheia']);
    $this->actingAs($this->store->owner);
});

it('lists only the menu of the own store, paused products included', function () {
    catalogProduct($this->category, ['is_active' => false]);
    catalogProduct($this->other);

    $this->get(route('catalog'))->assertInertia(fn (Assert $page) => $page
        ->component('Catalog')
        ->has('categories', 1)
        ->has('categories.0.products', 1)
        ->where('categories.0.products.0.is_active', false)
        ->where('categories.0.products.0.price', 'R$ 42,00'));
});

it('creates categories and products at the end of the list', function () {
    $this->post(route('categories.store'), ['name' => 'Bebidas', 'is_active' => true])->assertValid();
    $drinks = $this->store->categories()->where('name', 'Bebidas')->sole();
    foreach (['Água', 'Suco'] as $name) {
        $this->post(route('products.store'), ['name' => $name, 'category_id' => $drinks->public_id, 'price_cents' => 500])->assertValid();
    }

    expect($this->store->categories()->pluck('name')->all())->toBe(['Pizzas', 'Bebidas'])
        ->and($drinks->products()->pluck('name')->all())->toBe(['Água', 'Suco'])
        ->and($drinks->products()->first()->store_id)->toBe($this->store->id);
});

it('moves items up and down, even when old records share the same position', function () {
    foreach (['A', 'B', 'C'] as $name) {
        catalogProduct($this->category, ['name' => $name, 'position' => 0]);
    }
    $order = fn () => $this->category->products()->pluck('name')->all();
    $c = Product::where('name', 'C')->sole();

    $this->patch(route('products.move', $c), ['direction' => 'up']);
    expect($order())->toBe(['A', 'C', 'B']);
    $this->patch(route('products.move', $c), ['direction' => 'up']);
    $this->patch(route('products.move', $c), ['direction' => 'up']);
    expect($order())->toBe(['C', 'A', 'B']);
    $this->patch(route('products.move', $c), ['direction' => 'down']);
    expect($order())->toBe(['A', 'C', 'B']);
});

it('edits a product without losing its options, and pauses it', function () {
    $product = catalogProduct($this->category);
    $group = OptionGroup::create(['store_id' => $this->store->id, 'name' => 'Tamanho']);
    $product->optionGroups()->attach($group);
    $sweets = $this->store->categories()->create(['name' => 'Doces']);

    $this->patch(route('products.update', $product), [
        'name' => 'Nova', 'category_id' => $sweets->public_id, 'price_cents' => 4500, 'store_id' => $this->other->store_id,
    ])->assertValid();
    $this->patch(route('products.availability', $product), ['is_active' => false]);

    expect($product->fresh())
        ->name->toBe('Nova')
        ->category_id->toBe($sweets->id)
        ->price_cents->toBe(4500)
        ->store_id->toBe($this->store->id)
        ->is_active->toBeFalse()
        ->and($product->optionGroups()->count())->toBe(1);
});

it('rejects invalid products', function (array $changes, string $field) {
    $changes = array_map(fn ($value) => value($value), $changes);
    $this->post(route('products.store'), [
        'name' => 'Pizza', 'category_id' => $this->category->public_id, 'price_cents' => 4200, ...$changes,
    ])->assertInvalid([$field]);

    expect(Product::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no price' => [['price_cents' => null], 'price_cents'],
    'negative price' => [['price_cents' => -1], 'price_cents'],
    'price in decimals' => [['price_cents' => '42.50'], 'price_cents'],
    'photo of another type' => [['photo' => fn () => UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf')], 'photo'],
    'heavy photo' => [['photo' => fn () => UploadedFile::fake()->image('big.jpg')->size(6000)], 'photo'],
]);

it('saves the photo resized as webp and deletes the old one when it changes', function () {
    $product = catalogProduct($this->category);
    $data = ['name' => 'Pizza', 'category_id' => $this->category->public_id, 'price_cents' => 4200];

    $this->patch(route('products.update', $product), [...$data, 'photo' => UploadedFile::fake()->image('a.jpg', 2400, 1200)])->assertValid();
    $first = $product->fresh()->image_path;
    [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($first));
    expect([$width, $height, $type])->toBe([1200, 600, IMAGETYPE_WEBP]);

    $this->patch(route('products.update', $product), $data);
    expect($product->fresh()->image_path)->toBe($first);

    $this->patch(route('products.update', $product), [...$data, 'photo' => UploadedFile::fake()->image('b.png', 300, 300)])->assertValid();
    Storage::disk('public')->assertMissing($first);

    $this->patch(route('products.update', $product), [...$data, 'remove_photo' => true]);
    expect($product->fresh()->image_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('only deletes a category without products, ignoring the ones already deleted', function () {
    $product = catalogProduct($this->category);

    $this->delete(route('categories.destroy', $this->category))->assertInertiaFlash('toast.type', 'error');
    expect($this->category->fresh())->not->toBeNull();

    $this->delete(route('products.destroy', $product));
    $this->delete(route('categories.destroy', $this->category))->assertRedirect();
    expect($this->category->fresh())->toBeNull();
});

it('does not touch the menu of another store', function () {
    $product = catalogProduct($this->other);
    $data = ['name' => 'X', 'is_active' => true, 'price_cents' => 1, 'direction' => 'up', 'category_id' => $this->category->public_id];

    $this->patch(route('categories.update', $this->other), $data)->assertNotFound();
    $this->patch(route('categories.move', $this->other), $data)->assertNotFound();
    $this->delete(route('categories.destroy', $this->other))->assertNotFound();
    $this->patch(route('products.update', $product), $data)->assertNotFound();
    $this->patch(route('products.availability', $product), $data)->assertNotFound();
    $this->patch(route('products.move', $product), $data)->assertNotFound();
    $this->delete(route('products.destroy', $product))->assertNotFound();
    $this->post(route('products.store'), [...$data, 'category_id' => $this->other->public_id])->assertInvalid(['category_id']);
});

it('links and unlinks the option groups in the product form', function () {
    $group = OptionGroup::create(['name' => 'Tamanho', 'store_id' => $this->store->id]);
    $foreign = OptionGroup::create(['name' => 'Alheio', 'store_id' => $this->other->store_id]);
    $data = ['name' => 'Pizza', 'category_id' => $this->category->public_id, 'price_cents' => 4200];

    $this->post(route('products.store'), [...$data, 'option_group_ids' => [$foreign->public_id]])->assertInvalid(['option_group_ids.0']);
    $this->post(route('products.store'), [...$data, 'option_group_ids' => [$group->public_id]])->assertValid();
    $product = Product::sole();
    expect($product->optionGroups()->pluck('name')->all())->toBe(['Tamanho']);

    // An empty list travels as an empty text, because the form may carry a photo.
    $this->patch(route('products.update', $product), [...$data, 'option_group_ids' => ''])->assertValid();
    expect($product->optionGroups()->count())->toBe(0);
});
