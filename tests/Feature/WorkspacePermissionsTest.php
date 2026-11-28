<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WorkspacePermissionsTest extends TestCase
{
    public function test_viewers_cannot_create_contacts(): void
    {
        $viewer = new User([
            'company_id' => 1,
            'name' => 'Read-only user',
            'email' => 'viewer@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)
            ->post('/app/contacts')
            ->assertForbidden();
    }
}
