<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WorkspacePermissionsTest extends TestCase
{
    public function test_viewers_cannot_create_contacts(): void
    {
        $viewer = $this->viewer();

        $this->actingAs($viewer)
            ->post('/app/contacts')
            ->assertForbidden();
    }

    public function test_viewers_cannot_create_invoices(): void
    {
        $this->actingAs($this->viewer())
            ->post('/app/invoices')
            ->assertForbidden();
    }

    public function test_viewers_cannot_create_payments(): void
    {
        $this->actingAs($this->viewer())
            ->post('/app/payments')
            ->assertForbidden();
    }

    public function test_viewers_cannot_create_journal_entries(): void
    {
        $this->actingAs($this->viewer())
            ->post('/app/journal-entries')
            ->assertForbidden();
    }

    public function test_admin_login_page_is_available(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Admin sign in');
    }

    public function test_viewers_cannot_open_admin_dashboard(): void
    {
        $this->actingAs($this->viewer())
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_viewers_cannot_open_team_settings(): void
    {
        $this->actingAs($this->viewer())
            ->get('/app/settings')
            ->assertForbidden();
    }

    public function test_accountants_cannot_manage_users_or_company_settings(): void
    {
        $this->actingAs($this->accountant())
            ->get('/app/settings')
            ->assertForbidden();

        $this->post('/app/users')
            ->assertForbidden();
    }

    public function test_accountants_can_open_invoice_capture(): void
    {
        $this->actingAs($this->accountant())
            ->get('/app/ai-invoice-capture')
            ->assertOk();
    }

    public function test_viewers_cannot_use_invoice_capture_or_extraction(): void
    {
        $this->actingAs($this->viewer())
            ->get('/app/ai-invoice-capture')
            ->assertForbidden();

        $this->post('/app/ai-invoice-capture/extract')
            ->assertForbidden();
    }

    public function test_admin_can_assign_the_admin_role_from_team_settings(): void
    {
        $admin = new User([
            'company_id' => 1,
            'name' => 'Company admin',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post('/app/users', ['role' => 'admin'])
            ->assertSessionDoesntHaveErrors('role');
    }

    private function viewer(): User
    {
        return new User([
            'company_id' => 1,
            'name' => 'Read-only user',
            'email' => 'viewer@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ]);
    }

    private function accountant(): User
    {
        return new User([
            'company_id' => 1,
            'name' => 'Company accountant',
            'email' => 'accountant@example.test',
            'role' => 'accountant',
            'is_active' => true,
        ]);
    }
}
