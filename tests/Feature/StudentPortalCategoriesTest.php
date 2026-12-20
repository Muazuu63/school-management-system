<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_student_can_access_classes_results_payment_dues_and_payment_details(): void
    {
        $studentUser = User::query()->where('login', '2600001')->firstOrFail();
        $otherStudent = Student::query()->where('student_no', '2600002')->firstOrFail();

        // Publish exam so My Results renders marks
        Exam::query()->update(['is_published' => true]);

        // Create an unpaid invoice for another student that must NOT leak
        FeeInvoice::query()->create([
            'invoice_no' => 'INV-SECRET-999',
            'student_id' => $otherStudent->id,
            'fee_head_id' => FeeHead::query()->firstOrFail()->id,
            'title' => 'Private Other Student Fee',
            'period' => '2027-01',
            'amount' => 9999.00,
            'paid_amount' => 0.00,
            'due_date' => today()->addDays(5)->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($studentUser)->get('/student/classes')
            ->assertOk()
            ->assertSee('My Classes')
            ->assertSee('My Results')
            ->assertSee('Payment Dues')
            ->assertSee('Payment Details')
            ->assertSee('Mathematics');

        $this->actingAs($studentUser)->get('/student/results')
            ->assertOk()
            ->assertSee('My Exam Results')
            ->assertSee('View Result Card');

        $this->actingAs($studentUser)->get('/student/payment-dues')
            ->assertOk()
            ->assertSee('Payment Dues')
            ->assertDontSee('INV-SECRET-999')
            ->assertDontSee('Private Other Student Fee');

        $this->actingAs($studentUser)->get('/student/payment-details')
            ->assertOk()
            ->assertSee('Payment History');
    }

    public function test_non_students_cannot_access_student_category_pages(): void
    {
        foreach (['teacher', 'parent'] as $role) {
            $user = User::query()->where('role', $role)->firstOrFail();
            foreach (['/student/classes', '/student/results', '/student/payment-dues', '/student/payment-details'] as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }
}
