<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_and_superadmin_can_view_backups_page_and_non_admins_are_blocked(): void
    {
        foreach (['admin', 'superadmin'] as $login) {
            $user = User::query()->where('login', $login)->firstOrFail();
            $this->actingAs($user)
                ->get('/admin/backups')
                ->assertOk()
                ->assertSee('School Data Vault')
                ->assertSee('Backup Now');
        }

        foreach (['T1001', '2600001', 'P1001'] as $login) {
            $user = User::query()->where('login', $login)->firstOrFail();
            $this->actingAs($user)->get('/admin/backups')->assertForbidden();
            $this->actingAs($user)->post('/admin/backups')->assertForbidden();
        }
    }

    public function test_backup_download_rejects_invalid_filenames(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/admin/backups/..%2F..%2F.env/download')->assertNotFound();
    }
}
