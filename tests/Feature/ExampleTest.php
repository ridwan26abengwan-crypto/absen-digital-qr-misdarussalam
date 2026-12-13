<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_to_login_and_renders_login_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('Selamat Datang');
    }
}
