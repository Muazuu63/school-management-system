<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceMultiSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_take_multiple_time_sessions_on_same_date_and_see_copy_previous_option(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec = $teacher->employee->assignments()->firstOrFail()->section;
        $students = Student::query()->where('section_id', $sec->id)->where('status', 'active')->orderBy('roll')->get();
        $this->assertGreaterThanOrEqual(2, $students->count());

        $today = today()->toDateString();
        $subject = \App\Models\Subject::query()->where('school_class_id', $sec->school_class_id)->first();

        // First session at 09:00 with subject
        $statuses1 = [];
        foreach ($students as $idx => $st) {
            $statuses1[$st->id] = $idx === 0 ? 'absent' : 'present';
        }

        $this->actingAs($teacher)->post('/teacher/attendance', [
            'section_id' => $sec->id,
            'subject_id' => $subject?->id,
            'date' => $today,
            'time' => '09:00',
            'status' => $statuses1,
        ])->assertRedirect()->assertSessionHas('ok');

        // Verify subject_id stored on saved session
        if ($subject) {
            $this->assertSame(
                $subject->id,
                Attendance::query()->where('student_id', $students[0]->id)->whereDate('date', $today)->where('attendance_time', '09:00')->value('subject_id')
            );
        }

        // Open same date at a NEW time 11:30 -> sees Saved Session pill + Copy from 09:00 AM button
        $resp = $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$sec->id}&date={$today}&time=11:30&mode=take")
            ->assertOk()
            ->assertSee('Saved Times')
            ->assertSee('09:00 AM')
            ->assertSee('Copy from 09:00 AM');
        if ($subject) {
            $resp->assertSee($subject->name);
        }

        // Save second session at 11:30 (copied + tweaked)
        $statuses2 = $statuses1;
        $statuses2[$students[1]->id] = 'late';

        $this->actingAs($teacher)->post('/teacher/attendance', [
            'section_id' => $sec->id,
            'date' => $today,
            'time' => '11:30',
            'status' => $statuses2,
        ])->assertRedirect()->assertSessionHas('ok');

        // BOTH sessions must exist independently in DB (first session NOT overwritten!)
        $this->assertSame(
            'absent',
            Attendance::query()->where('student_id', $students[0]->id)->whereDate('date', $today)->where('attendance_time', '09:00')->value('status')
        );
        $this->assertSame(
            'present',
            Attendance::query()->where('student_id', $students[1]->id)->whereDate('date', $today)->where('attendance_time', '09:00')->value('status')
        );
        $this->assertSame(
            'late',
            Attendance::query()->where('student_id', $students[1]->id)->whereDate('date', $today)->where('attendance_time', '11:30')->value('status')
        );

        // Opening a 3rd time (14:00) displays Copy Previous dropdown with BOTH saved times
        $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$sec->id}&date={$today}&time=14:00&mode=take")
            ->assertOk()
            ->assertSee('Copy Previous')
            ->assertSee('09:00 AM')
            ->assertSee('11:30 AM');

        // View Attendance (class-wise monthly) shows Class card first, then BOTH time sessions in matrix
        $month = now()->format('Y-m');
        $this->actingAs($teacher)
            ->get("/teacher/attendance/view?month={$month}")
            ->assertOk()
            ->assertSee('View Attendance')
            ->assertSee($sec->schoolClass->name);

        $this->actingAs($teacher)
            ->get("/teacher/attendance/view?section_id={$sec->id}&month={$month}")
            ->assertOk()
            ->assertSee('09:00 AM')
            ->assertSee('11:30 AM')
            ->assertSee($students[0]->user->name);

        // Super Admin can view read-only (no Take Attendance button)
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get("/admin/attendance/view?section_id={$sec->id}&month={$month}")
            ->assertOk()
            ->assertDontSee('Take Attendance');

        // Student/Parent blocked
        $studentUser = User::query()->where('role', 'student')->firstOrFail();
        $this->actingAs($studentUser)->get('/teacher/attendance/view')->assertForbidden();
        $this->actingAs($studentUser)->get('/admin/attendance/view')->assertForbidden();
    }
}
