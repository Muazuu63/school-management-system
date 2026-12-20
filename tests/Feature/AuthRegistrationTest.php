<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MathChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_and_register_pages_render_password_eye_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Show password')
            ->assertSee('Create Account');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Show password')
            ->assertSee('Student')
            ->assertSee('Parent / Guardian')
            ->assertSee('Teacher')
            ->assertSee('Accountant')
            ->assertSee('Librarian')
            ->assertDontSee('Super Admin');
    }

    public function test_register_blocks_admin_and_super_admin_roles(): void
    {
        foreach (['admin', 'super_admin'] as $role) {
            $this->post('/register', [
                'role' => $role,
                'name' => 'Attacker',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertSessionHasErrors('role');
        }
    }

    public function test_registered_account_starts_pending_and_works_after_superadmin_activation(): void
    {
        $this->post('/register', [
            'role' => 'teacher',
            'name' => 'Nayeem Chowdhury',
            'phone' => '01799887766',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('login'))->assertSessionHas('ok');

        $created = User::query()->where('name', 'Nayeem Chowdhury')->firstOrFail();
        $this->assertFalse($created->is_active);
        $this->assertStringStartsWith('T', $created->login);

        // Cannot login while pending
        $this->get('/login')->assertOk();
        $ans1 = session(MathChallengeService::SESSION_KEY)['answer'];
        $this->post('/login', [
            'login' => $created->login,
            'password' => 'secret1234',
            'math_answer' => $ans1,
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Super Admin activates the account
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin)->post(route('superadmin.users.toggle', $created))->assertRedirect();
        $this->post('/logout');

        // Now logs in cleanly
        $this->get('/login')->assertOk();
        $ans2 = session(MathChallengeService::SESSION_KEY)['answer'];
        $this->post('/login', [
            'login' => $created->login,
            'password' => 'secret1234',
            'math_answer' => $ans2,
        ])->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($created);
    }

    public function test_parent_registration_requires_unique_phone_number(): void
    {
        // Demo parent already uses 01711000001
        $this->post('/register', [
            'role' => 'parent',
            'name' => 'Duplicate Parent',
            'phone' => '01711000001',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertSessionHasErrors('phone');
    }
}
