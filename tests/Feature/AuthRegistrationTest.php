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

    public function test_login_and_register_pages_match_requirements(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Show password')
            ->assertSee('Create Account');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Show password')
            ->assertSee('Math Verification')
            ->assertSee('Student')
            ->assertSee('Parent / Guardian')
            ->assertSee('Teacher')
            ->assertSee('Accountant')
            ->assertSee('Librarian')
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Super Admin');
    }

    public function test_register_requires_valid_math_answer(): void
    {
        $this->get('/register')->assertOk();
        $wrong = ((int) session(MathChallengeService::SESSION_KEY)['answer']) + 1;

        $this->post('/register', [
            'role' => 'teacher',
            'name' => 'Test Teacher',
            'login' => 'T9999',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'math_answer' => $wrong,
        ])->assertSessionHasErrors('math_answer');

        $this->assertDatabaseMissing('users', ['login' => 'T9999']);
    }

    public function test_register_blocks_admin_and_super_admin_roles(): void
    {
        foreach (['admin', 'super_admin'] as $role) {
            $this->get('/register')->assertOk();
            $answer = session(MathChallengeService::SESSION_KEY)['answer'];

            $this->post('/register', [
                'role' => $role,
                'name' => 'Attacker',
                'login' => 'ADM999',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'math_answer' => $answer,
            ])->assertSessionHasErrors('role');
        }
    }

    public function test_staff_and_student_register_with_id_without_email_or_phone(): void
    {
        $this->get('/register')->assertOk();
        $ans = session(MathChallengeService::SESSION_KEY)['answer'];

        $this->post('/register', [
            'role' => 'teacher',
            'name' => 'Nayeem Chowdhury',
            'login' => 'T5050',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'math_answer' => $ans,
        ])->assertRedirect(route('login'))->assertSessionHas('ok');

        $created = User::query()->where('login', 'T5050')->firstOrFail();
        $this->assertFalse($created->is_active);
        $this->assertNull($created->email);
        $this->assertNull($created->phone);

        // Cannot login while pending
        $this->get('/login')->assertOk();
        $ans1 = session(MathChallengeService::SESSION_KEY)['answer'];
        $this->post('/login', [
            'login' => 'T5050',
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
            'login' => 'T5050',
            'password' => 'secret1234',
            'math_answer' => $ans2,
        ])->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($created);
    }

    public function test_parent_registers_with_phone_only_and_rejects_duplicate(): void
    {
        $this->get('/register')->assertOk();
        $ans1 = session(MathChallengeService::SESSION_KEY)['answer'];

        // Demo parent already uses 01711000001
        $this->post('/register', [
            'role' => 'parent',
            'name' => 'Duplicate Parent',
            'phone' => '01711000001',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'math_answer' => $ans1,
        ])->assertSessionHasErrors('phone');

        // Fresh parent phone succeeds
        $this->get('/register')->assertOk();
        $ans2 = session(MathChallengeService::SESSION_KEY)['answer'];

        $this->post('/register', [
            'role' => 'parent',
            'name' => 'New Parent',
            'phone' => '01811223344',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'math_answer' => $ans2,
        ])->assertRedirect(route('login'))->assertSessionHas('ok');

        $parent = User::query()->where('phone', '01811223344')->firstOrFail();
        $this->assertFalse($parent->is_active);
        $this->assertNull($parent->email);
    }
}
