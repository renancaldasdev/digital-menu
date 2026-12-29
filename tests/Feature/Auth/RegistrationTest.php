<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_registering_creates_the_user_and_their_store(): void
    {
        $response = $this->post(route('register.store'), $this->validInput());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::sole();
        $this->assertSame('Forno & Brasa', $user->name);
        $this->assertSame('forno-e-brasa', $user->store->slug);
        $this->assertSame('11912345678', $user->store->whatsapp);
        $this->assertFalse($user->store->is_open);
    }

    #[DataProvider('invalidSlugs')]
    public function test_invalid_store_addresses_are_rejected_without_creating_a_user(string $slug): void
    {
        $this->post(route('register.store'), $this->validInput(['slug' => $slug]))
            ->assertSessionHasErrors('slug');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    /** @return array<string, array{string}> */
    public static function invalidSlugs(): array
    {
        return [
            'empty' => [''],
            'demo store' => ['demo'],
            'reserved' => ['app'],
            'uppercase' => ['Forno'],
            'trailing hyphen' => ['forno-'],
            'dot' => ['forno.brasa'],
            'too long' => [str_repeat('a', 64)],
        ];
    }

    public function test_the_address_of_a_deleted_store_cannot_be_reused(): void
    {
        Store::factory()->create(['slug' => 'forno-e-brasa'])->delete();

        $this->post(route('register.store'), $this->validInput())
            ->assertSessionHasErrors(['slug' => 'Este endereço já está em uso. Escolha outro.']);
    }

    public function test_whatsapp_needs_the_area_code(): void
    {
        $this->post(route('register.store'), $this->validInput(['whatsapp' => '91234-5678']))
            ->assertSessionHasErrors('whatsapp');
    }

    #[DataProvider('weakPasswords')]
    public function test_weak_passwords_are_rejected(string $password): void
    {
        $this->post(route('register.store'), $this->validInput(['password' => $password]))
            ->assertSessionHasErrors('password');
    }

    /** @return array<string, array{string}> */
    public static function weakPasswords(): array
    {
        return [
            'too short' => ['Senh@12'],
            'no uppercase' => ['senha@12'],
            'no lowercase' => ['SENHA@12'],
            'no number' => ['Senha@ab'],
            'no symbol' => ['Senha123'],
        ];
    }

    public function test_registration_is_limited_to_ten_attempts_per_minute_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('register.store'))->assertSessionHasErrors('store_name');
        }

        $this->post(route('register.store'), $this->validInput())->assertSessionHasErrors('email');
        $this->assertDatabaseEmpty('users');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post(route('register.store'), $this->validInput())
            ->assertSessionHasNoErrors();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validInput(array $overrides = []): array
    {
        return [
            'store_name' => 'Forno & Brasa',
            'slug' => 'forno-e-brasa',
            'whatsapp' => '(11) 91234-5678',
            'email' => 'test@example.com',
            'password' => 'Senha@12',
            ...$overrides,
        ];
    }
}
