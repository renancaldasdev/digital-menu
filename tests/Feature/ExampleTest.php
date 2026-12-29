<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DemoStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_the_landing_with_links_to_the_merchant_app()
    {
        config(['app.base_domain' => 'localhost']);

        $response = $this->get('http://localhost:8000/');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Landing')
            ->where('registerUrl', 'http://app.localhost:8000/register')
            ->where('loginUrl', 'http://app.localhost:8000/login')
            ->where('baseDomain', 'localhost')
            ->where('demoUrl', null)
            ->where('demoLogin', null));
    }

    public function test_home_links_to_the_demo_store_without_exposing_its_login()
    {
        config(['app.base_domain' => 'localhost']);
        $this->seed(DemoStoreSeeder::class);

        $this->get('http://localhost:8000/')->assertInertia(fn (Assert $page) => $page
            ->where('demoUrl', 'http://demo.localhost:8000')
            ->where('demoLogin', null));
    }

    public function test_home_shows_a_working_demo_login_in_the_local_environment()
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(DemoStoreSeeder::class);

        $login = $this->get('/')->inertiaProps('demoLogin');

        $this->assertTrue(auth()->validate($login));
    }
}
