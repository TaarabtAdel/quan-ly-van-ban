<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_lock_revokes_sessions_and_requires_a_new_login_after_unlock(): void
    {
        $admin = User::factory()->create(['role' => 'Quản trị']);
        $staff = User::factory()->create(['role' => 'Nhân viên', 'password' => bcrypt('example-password')]);
        $login = ['email' => $staff->email, 'password' => 'example-password'];
        $url = route('users.lock', $staff);
        $this->actingAs($staff)->get('/users')->assertNotFound();
        $this->put(route('users.lock', $admin), ['locked' => 1])->assertForbidden();
        $this->actingAs($admin)->put(route('users.lock', $admin), ['locked' => 1])->assertForbidden();
        $this->put($url, ['locked' => 1])->assertRedirect();
        $this->assertDatabaseHas('admin_activity', ['action' => 'Khóa tài khoản', 'actor' => $admin->id]);
        $this->actingAs($staff->refresh())->get('/')->assertRedirect(route('login'));
        $this->post('/login', $login)->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($admin)->put($url, ['locked' => 0])->assertRedirect();
        $this->actingAs($staff->refresh())->withSession(['access_version' => 0])->get('/')->assertRedirect(route('login'));
        $this->post('/login', $login)->assertRedirect();
        $this->get('/')->assertOk();
        $this->assertAuthenticatedAs($staff);
    }
}
