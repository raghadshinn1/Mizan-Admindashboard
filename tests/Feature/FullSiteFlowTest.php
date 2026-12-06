<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FullSiteFlowTest extends TestCase
{
    public function test_login_routes_are_separated_by_portal(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Admin sign in');
    }

    public function test_viewer_cannot_open_admin_portal(): void
    {
        $viewer = new User([
            'company_id' => 1,
            'name' => 'Viewer',
            'email' => 'viewer@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_public_and_admin_routes_are_registered(): void
    {
        $this->assertTrue(app('router')->has('login'));
        $this->assertTrue(app('router')->has('admin.login'));
        $this->assertTrue(app('router')->has('admin.dashboard'));
        $this->assertTrue(app('router')->has('dashboard'));
    }
}
