<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear rol de administrador
        Role::create(['name' => 'admin']);

        // Crear usuario administrador
        $admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
        ]);
        $admin->assignRole('admin');
    }

    public function test_login_page_loads(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_projects(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/projects');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_tasks(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/tasks');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_daily_logs(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/daily-logs');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_meeting_minutes(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/meeting-minutes');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_delivery_acts(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/delivery-acts');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_improvement_suggestions(): void
    {
        $admin = User::where('email', 'admin@test.com')->first();

        $response = $this->actingAs($admin)->get('/improvements');

        $response->assertStatus(200);
    }

    public function test_non_admin_cannot_access_protected_routes(): void
    {
        $user = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
        ]);

        $routes = [
            '/projects',
            '/tasks',
            '/daily-logs',
            '/meeting-minutes',
            '/delivery-acts',
            '/improvements',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($user)->get($route);
            $response->assertStatus(403);
        }
    }
}
