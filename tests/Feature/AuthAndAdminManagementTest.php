<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_internal_routes_require_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/imports')->assertRedirect('/login');
        $this->get('/tickets')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/customers')->assertRedirect('/login');
        $this->get('/categories')->assertRedirect('/login');
        $this->get('/admins')->assertRedirect('/login');
    }

    public function test_active_admin_can_login_and_inactive_admin_cannot(): void
    {
        $activeAdmin = User::factory()->create([
            'email' => 'admin1@netciti.co.id',
            'password' => 'Secret123!',
            'is_active' => true,
        ]);

        $inactiveAdmin = User::factory()->create([
            'email' => 'inactive@netciti.co.id',
            'password' => 'Secret123!',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $inactiveAdmin->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $activeAdmin->email,
            'password' => 'Secret123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($activeAdmin);
        $this->assertNotNull($activeAdmin->fresh()->last_login_at);
    }

    public function test_admin_can_manage_other_admins_but_cannot_deactivate_self(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);

        // Create second admin
        $this->post('/admins', [
            'name' => 'Admin Kedua',
            'email' => 'admin2@netciti.co.id',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'is_active' => '1',
        ])->assertRedirect('/admins');

        $second = User::query()->where('email', 'admin2@netciti.co.id')->firstOrFail();
        $this->assertTrue($second->is_active);

        // Cannot deactivate self
        $this->put("/admins/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => '0',
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($admin->fresh()->is_active);

        // Can delete second admin
        $this->delete("/admins/{$second->id}")->assertRedirect('/admins');
        $this->assertDatabaseMissing('users', ['id' => $second->id]);
    }
}

