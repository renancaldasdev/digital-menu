<?php

declare(strict_types=1);

use App\Models\OptionGroup;
use App\Models\Store;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, mixed> */
function optionGroupData(array $changes = []): array
{
    return [
        'name' => 'Tamanho', 'min_select' => 1, 'max_select' => 1, 'product_ids' => [],
        'options' => [['name' => 'Média', 'price_cents' => 0], ['name' => 'Grande', 'price_cents' => 1200]],
        ...$changes,
    ];
}

beforeEach(function () {
    $this->store = Store::factory()->create();
    $this->pizza = $this->store->categories()->create(['name' => 'Pizzas'])
        ->products()->create(['store_id' => $this->store->id, 'name' => 'Margherita', 'price_cents' => 4200]);
    $this->actingAs($this->store->owner);
});

it('creates a group that the customer can choose in the public menu', function () {
    $this->post(route('option-groups.store'), optionGroupData(['product_ids' => [$this->pizza->public_id]]))->assertValid();

    $this->get(route('menu', $this->store->slug))->assertInertia(fn (Assert $page) => $page
        ->where('categories.0.products.0.price', 'a partir de R$ 42,00')
        ->where('categories.0.products.0.option_groups.0.name', 'Tamanho')
        ->where('categories.0.products.0.option_groups.0.options.1.name', 'Grande'));
});

it('keeps the id and the pause of the options that stay, in the new order, and unlinks the products', function () {
    $this->post(route('option-groups.store'), optionGroupData(['product_ids' => [$this->pizza->public_id]]));
    $group = OptionGroup::sole();
    [$medium, $large] = $group->options->all();
    $this->patch(route('options.availability', $large), ['is_active' => false]);

    $this->patch(route('option-groups.update', $group), optionGroupData(['options' => [
        ['name' => 'Família', 'price_cents' => 2400],
        ['id' => $large->public_id, 'name' => 'Grande (8 fatias)', 'price_cents' => 1500],
    ]]))->assertValid();

    expect($group->options()->pluck('name')->all())->toBe(['Família', 'Grande (8 fatias)'])
        ->and($large->fresh())->price_cents->toBe(1500)->is_active->toBeFalse()
        ->and($medium->fresh())->toBeNull()
        ->and($group->products()->count())->toBe(0);
});

it('orders the groups of the products as in the panel', function () {
    foreach (['Tamanho', 'Borda'] as $name) {
        $this->post(route('option-groups.store'), optionGroupData(['name' => $name, 'product_ids' => [$this->pizza->public_id]]));
    }
    $this->patch(route('option-groups.move', OptionGroup::where('name', 'Borda')->sole()), ['direction' => 'up']);

    expect($this->pizza->optionGroups()->pluck('name')->all())->toBe(['Borda', 'Tamanho']);
});

it('warns that the product left the menu when a required group runs out of options', function () {
    $this->post(route('option-groups.store'), optionGroupData(['product_ids' => [$this->pizza->public_id]]));
    OptionGroup::sole()->options->each(fn ($option) => $this->patch(route('options.availability', $option), ['is_active' => false]));

    $this->get(route('option-groups.index'))->assertInertia(fn (Assert $page) => $page->where('groups.0.can_be_fulfilled', false));
    $this->get(route('catalog'))->assertInertia(fn (Assert $page) => $page->where('categories.0.products.0.can_be_ordered', false));
    $this->get(route('menu', $this->store->slug))->assertInertia(fn (Assert $page) => $page->has('categories', 0));
});

it('only deletes a group that no product uses', function () {
    $this->post(route('option-groups.store'), optionGroupData(['product_ids' => [$this->pizza->public_id]]));
    $group = OptionGroup::sole();

    $this->delete(route('option-groups.destroy', $group))->assertInertiaFlash('toast.type', 'error');
    expect($group->fresh())->not->toBeNull();

    $group->products()->detach();
    $this->delete(route('option-groups.destroy', $group))->assertRedirect();
    expect($group->fresh())->toBeNull();
});

it('rejects invalid groups', function (array $changes, string $field) {
    $this->post(route('option-groups.store'), optionGroupData($changes))->assertInvalid([$field]);

    expect(OptionGroup::count())->toBe(0);
})->with([
    'no options' => [['options' => []], 'options'],
    'minimum above the maximum' => [['min_select' => 2], 'min_select'],
    'maximum above the options' => [['max_select' => 3], 'max_select'],
    'no choice allowed' => [['min_select' => 0, 'max_select' => 0], 'max_select'],
    'repeated name' => [['options' => [['name' => 'Média', 'price_cents' => 0], ['name' => 'média', 'price_cents' => 0]]], 'options.1.name'],
    'no price' => [['options' => [['name' => 'Média', 'price_cents' => null]]], 'options.0.price_cents'],
    'negative price' => [['options' => [['name' => 'Média', 'price_cents' => -1]]], 'options.0.price_cents'],
]);

it('does not touch the groups, options and products of another store', function () {
    $other = Store::factory()->create();
    $group = $other->optionGroups()->create(['name' => 'Alheio']);
    $option = $group->options()->create(['store_id' => $other->id, 'name' => 'Alheia']);
    $product = $other->categories()->create(['name' => 'Alheia'])
        ->products()->create(['store_id' => $other->id, 'name' => 'Alheio', 'price_cents' => 1]);

    $this->get(route('option-groups.index'))->assertInertia(fn (Assert $page) => $page->has('groups', 0)->has('categories', 1));
    $this->patch(route('option-groups.update', $group), optionGroupData())->assertNotFound();
    $this->patch(route('option-groups.move', $group), ['direction' => 'up'])->assertNotFound();
    $this->delete(route('option-groups.destroy', $group))->assertNotFound();
    $this->patch(route('options.availability', $option), ['is_active' => false])->assertNotFound();
    $this->post(route('option-groups.store'), optionGroupData(['product_ids' => [$product->public_id]]))->assertInvalid(['product_ids.0']);
    $this->post(route('option-groups.store'), optionGroupData([
        'options' => [['id' => $option->public_id, 'name' => 'X', 'price_cents' => 0]],
    ]))->assertInvalid(['options.0.id']);
});
