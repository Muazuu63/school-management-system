<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_roles_can_view_and_edit_profile_without_privilege_escalation(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();

        $this->actingAs($teacher)->get('/profile')->assertOk()->assertSee('Edit Profile Information');

        $this->actingAs($teacher)->put('/profile', [
            'name' => 'Farzana Updated',
            'phone' => '01799000111',
            'role' => 'super_admin',
            'login' => 'hacked',
            'is_active' => false,
        ])->assertRedirect()->assertSessionHas('ok');

        $teacher->refresh();
        $this->assertEquals('Farzana Updated', $teacher->name);
        $this->assertEquals('01799000111', $teacher->phone);
        $this->assertEquals('teacher', $teacher->roleValue());
        $this->assertEquals('T1001', $teacher->login);
        $this->assertTrue($teacher->is_active);
    }

    public function test_student_can_update_personal_details_but_not_class_or_roll(): void
    {
        $studentUser = User::query()->where('login', '2600001')->firstOrFail();
        $originalRoll = $studentUser->student->roll;
        $originalClass = $studentUser->student->school_class_id;

        $this->actingAs($studentUser)->put('/profile', [
            'name' => 'Ayaan K.',
            'phone' => '01711000001',
            'blood_group' => 'AB+',
            'address' => 'Uttara, Dhaka',
            'roll' => 99,
        ])->assertRedirect()->assertSessionHas('ok');

        $studentUser->refresh();
        $this->assertEquals('AB+', $studentUser->student->blood_group);
        $this->assertEquals('Uttara, Dhaka', $studentUser->student->address);
        $this->assertEquals($originalRoll, $studentUser->student->roll);
        $this->assertEquals($originalClass, $studentUser->student->school_class_id);
    }

    public function test_parent_cannot_take_another_parents_phone_number(): void
    {
        $parent1 = User::query()->where('login', 'P1001')->firstOrFail();
        $parent2 = User::query()->create([
            'name' => 'Second Parent',
            'login' => 'P2002',
            'phone' => '01822000002',
            'role' => 'parent',
            'is_active' => true,
            'password' => 'password123',
        ]);

        $this->actingAs($parent2)->put('/profile', [
            'name' => 'Second Parent',
            'phone' => $parent1->phone,
        ])->assertSessionHasErrors('phone');
    }
}
