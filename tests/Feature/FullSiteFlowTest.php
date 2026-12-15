<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanySetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullSiteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_sidebar_links_open_their_registered_workspace_routes(): void
    {
        $company = Company::create([
            'name' => 'Workspace Flow Co',
            'currency_code' => 'JOD',
        ]);
        app(CompanySetupService::class)->seedDefaults($company);

        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Workspace Admin',
            'email' => 'workspace-admin@example.test',
            'password' => 'secure-password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->post('/admin/login', [
            'email' => 'workspace-admin@example.test',
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.dashboard'));

        $dashboard = $this->get(route('dashboard'))->assertOk();

        foreach ([
            'dashboard',
            'sales',
            'purchases',
            'ai-capture',
            'payments',
            'accounting',
            'reports',
            'contacts',
            'settings',
            'profile',
        ] as $routeName) {
            $destination = route($routeName);
            $dashboard->assertSee('href="'.$destination.'"', false);
            $this->get($destination)->assertOk();
        }

        $dashboard->assertSee('action="'.route('logout').'"', false);
    $this->post(route('logout'))->assertRedirect(route('login'));

        $owner = User::create([
            'company_id' => null,
            'name' => 'Platform Owner',
            'email' => 'platform-owner@example.test',
            'password' => 'secure-password',
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->post('/admin/login', [
            'email' => 'platform-owner@example.test',
            'password' => 'secure-password',
        ])->assertRedirect(route('owner.dashboard'));

        $ownerDashboard = $this->get(route('owner.dashboard'))->assertOk();

        foreach ([
            'owner.dashboard',
            'owner.companies',
            'owner.company-applications.index',
            'owner.company-admins',
            'owner.users',
            'owner.audit-log',
            'owner.login-activity',
            'owner.subscriptions',
            'owner.platform-invoices',
            'owner.settings',
        ] as $routeName) {
            $destination = route($routeName);
            $ownerDashboard->assertSee('href="'.$destination.'"', false);
            $this->get($destination)->assertOk();
        }
    }

    public function test_login_routes_are_separated_by_portal(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('action="'.route('login.store').'"', false);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Admin sign in')
            ->assertSee('action="'.route('admin.login.store').'"', false);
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
