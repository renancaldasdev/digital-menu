<?php

declare(strict_types=1);

namespace Tests\Feature;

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
            ->where('baseDomain', 'localhost'));
    }
}
