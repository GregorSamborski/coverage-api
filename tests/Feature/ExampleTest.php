<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_health_endpoint_returns_a_successful_response(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_guests_cannot_access_import_status_or_start_imports(): void
    {
        $this->get(route('admin.imports.status'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.imports.start'))
            ->assertRedirect(route('admin.login'));
    }
}
