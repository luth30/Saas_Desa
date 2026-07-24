<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example — the public homepage requires a resolved tenant.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        Tenant::create([
            'name' => 'Desa Test',
            'slug' => 'desa-test',
            'domain' => 'desa-test.smartvillage.id',
            'is_active' => true,
        ]);

        $response = $this->get('http://desa-test.smartvillage.id/');

        $response->assertStatus(200);
    }
}
