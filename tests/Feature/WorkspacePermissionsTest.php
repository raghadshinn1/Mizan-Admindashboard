<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Company;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspacePermissionsTest extends TestCase
{
    use RefreshDatabase;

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
        $company = Company::create(['name' => 'Capture Test Co', 'currency_code' => 'JOD']);
        $accountant = User::create([
            'company_id' => $company->id,
            'name' => 'Capture Accountant',
            'email' => 'capture-accountant@example.test',
            'password' => 'secure-password',
            'role' => 'accountant',
            'is_active' => true,
        ]);

        $this->actingAs($accountant)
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

    public function test_owner_can_open_platform_admin_management(): void
    {
        Company::create(['name' => 'Northwind Ltd', 'currency_code' => 'JOD']);
        $owner = User::create([
            'company_id' => null,
            'name' => 'Platform Owner',
            'email' => 'owner@example.test',
            'password' => 'owner-password',
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Northwind Ltd')
            ->assertSee('Add company admin');
    }

    public function test_company_admin_cannot_open_platform_admin_management(): void
    {
        $this->actingAs($this->admin())
            ->get('/owner/dashboard')
            ->assertForbidden();
    }

    public function test_owner_is_routed_to_owner_dashboard_and_cannot_open_company_workspace(): void
    {
        User::create([
            'company_id' => null,
            'name' => 'Platform Owner',
            'email' => 'owner@example.test',
            'password' => 'owner-password',
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->post('/admin/login', [
            'email' => 'owner@example.test',
            'password' => 'owner-password',
        ])->assertRedirect('/owner/dashboard');

        $this->get('/app/dashboard')->assertForbidden();
    }

    public function test_owner_can_create_and_deactivate_a_company_admin(): void
    {
        $company = Company::create(['name' => 'Northwind Ltd', 'currency_code' => 'JOD']);
        $owner = User::create([
            'company_id' => null,
            'name' => 'Platform Owner',
            'email' => 'owner@example.test',
            'password' => 'owner-password',
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post('/owner/admins', [
                'company_id' => $company->id,
                'name' => 'Company Admin',
                'email' => 'company-admin@example.test',
                'password' => 'long-secure-password',
                'password_confirmation' => 'long-secure-password',
            ])
            ->assertRedirect();

        $admin = User::query()->where('email', 'company-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);

        $this->patch('/owner/admins/'.$admin->id.'/status', ['is_active' => 0])
            ->assertRedirect();

        $this->assertFalse($admin->fresh()->is_active);
    }

    public function test_deactivated_admin_is_logged_out_on_the_next_request(): void
    {
        $company = Company::create(['name' => 'Northwind Ltd', 'currency_code' => 'JOD']);
        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Company Admin',
            'email' => 'company-admin@example.test',
            'password' => 'admin-password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);
        $admin->update(['is_active' => false]);

        $this->get('/app/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_accountant_can_update_contact_details(): void
    {
        $company = Company::create(['name' => 'Contact Test Co', 'currency_code' => 'JOD']);
        $contact = Contact::create([
            'company_id' => $company->id,
            'type' => 'supplier',
            'name' => 'Old Supplier Name',
            'is_active' => true,
        ]);
        $accountant = User::create([
            'company_id' => $company->id,
            'name' => 'Contact Accountant',
            'email' => 'contact-accountant@example.test',
            'password' => 'secure-password',
            'role' => 'accountant',
            'is_active' => true,
        ]);

        $this->actingAs($accountant)
            ->put('/app/contacts/'.$contact->id, [
                'type' => 'supplier',
                'name' => 'Updated Supplier Name',
                'tax_number' => '123456789',
                'phone' => '0790000000',
                'email' => 'supplier@example.test',
            ])
            ->assertRedirect(route('contacts'));

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'name' => 'Updated Supplier Name',
            'tax_number' => '123456789',
        ]);
    }

    public function test_admin_archives_contact_without_deleting_it(): void
    {
        $company = Company::create(['name' => 'Archive Test Co', 'currency_code' => 'JOD']);
        $contact = Contact::create([
            'company_id' => $company->id,
            'type' => 'customer',
            'name' => 'Archived Customer',
            'is_active' => true,
        ]);
        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Contact Admin',
            'email' => 'contact-admin@example.test',
            'password' => 'secure-password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch('/app/contacts/'.$contact->id.'/status', ['is_active' => 0])
            ->assertRedirect(route('contacts'));

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'is_active' => 0]);
    }

    public function test_accountant_can_open_dedicated_expenses_page(): void
    {
        $company = Company::create(['name' => 'Expense Test Co', 'currency_code' => 'JOD']);
        $accountant = User::create([
            'company_id' => $company->id,
            'name' => 'Expense Accountant',
            'email' => 'expense-accountant@example.test',
            'password' => 'secure-password',
            'role' => 'accountant',
            'is_active' => true,
        ]);

        $this->actingAs($accountant)
            ->get('/app/expenses')
            ->assertOk()
            ->assertSee('Expense transactions')
            ->assertSee('Record expense');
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

    private function admin(): User
    {
        return new User([
            'company_id' => 1,
            'name' => 'Company admin',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
