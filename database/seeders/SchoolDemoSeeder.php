<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\Attendance;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Database\Seeder;

class SchoolDemoSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::query()->firstOrCreate(
            ['name' => '2026'],
            ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]
        );

        // Staff accounts (dev only)
        $superAdmin = User::query()->firstOrCreate(['login' => 'superadmin'], [
            'name' => 'Mahmudul Hasan', 'email' => 'superadmin@sunriseschool.edu.bd', 'role' => 'super_admin', 'password' => 'password', 'is_active' => true,
        ]);
        $admin = User::query()->firstOrCreate(['login' => 'admin'], [
            'name' => 'Principal Rahman', 'email' => 'admin@sunriseschool.edu.bd', 'role' => 'admin', 'password' => 'password', 'is_active' => true,
        ]);
        $teacherUser1 = User::query()->firstOrCreate(['login' => 'T1001'], [
            'name' => 'Farzana Akter', 'email' => 'farzana@sunriseschool.edu.bd', 'role' => 'teacher', 'password' => 'password', 'is_active' => true,
        ]);
        $teacherUser2 = User::query()->firstOrCreate(['login' => 'T1002'], [
            'name' => 'Karim Uddin', 'email' => 'karim@sunriseschool.edu.bd', 'role' => 'teacher', 'password' => 'password', 'is_active' => true,
        ]);
        $accountantUser = User::query()->firstOrCreate(['login' => 'ACC1001'], [
            'name' => 'Salma Begum', 'email' => 'accounts@sunriseschool.edu.bd', 'role' => 'accountant', 'password' => 'password', 'is_active' => true,
        ]);
        $librarianUser = User::query()->firstOrCreate(['login' => 'LIB1001'], [
            'name' => 'Rashed Mia', 'email' => 'library@sunriseschool.edu.bd', 'role' => 'librarian', 'password' => 'password', 'is_active' => true,
        ]);
        $parentUser = User::query()->firstOrCreate(['login' => 'P1001'], [
            'name' => 'Abdul Karim', 'phone' => '01711000001', 'role' => 'parent', 'password' => 'password', 'is_active' => true,
        ]);

        $emp1 = Employee::query()->firstOrCreate(['user_id' => $teacherUser1->id], [
            'employee_no' => 'T1001', 'designation' => 'Senior Teacher', 'department' => 'Science & Math', 'phone' => '01712000001', 'joining_date' => '2020-01-15', 'basic_salary' => '35000.00', 'status' => 'active',
        ]);
        $emp2 = Employee::query()->firstOrCreate(['user_id' => $teacherUser2->id], [
            'employee_no' => 'T1002', 'designation' => 'Assistant Teacher', 'department' => 'Languages', 'phone' => '01712000002', 'joining_date' => '2022-03-01', 'basic_salary' => '28000.00', 'status' => 'active',
        ]);

        // Classes & Sections
        $class6 = SchoolClass::query()->firstOrCreate(['name' => 'Class 6'], ['numeric_level' => 6, 'sort_order' => 6]);
        $class7 = SchoolClass::query()->firstOrCreate(['name' => 'Class 7'], ['numeric_level' => 7, 'sort_order' => 7]);
        $class8 = SchoolClass::query()->firstOrCreate(['name' => 'Class 8'], ['numeric_level' => 8, 'sort_order' => 8]);

        $sec6A = Section::query()->firstOrCreate(['school_class_id' => $class6->id, 'name' => 'A'], ['room' => '101', 'capacity' => 40]);
        $sec6B = Section::query()->firstOrCreate(['school_class_id' => $class6->id, 'name' => 'B'], ['room' => '102', 'capacity' => 40]);
        $sec7A = Section::query()->firstOrCreate(['school_class_id' => $class7->id, 'name' => 'A'], ['room' => '201', 'capacity' => 40]);
        Section::query()->firstOrCreate(['school_class_id' => $class8->id, 'name' => 'A'], ['room' => '301', 'capacity' => 40]);

        // Subjects
        $math6 = Subject::query()->firstOrCreate(['school_class_id' => $class6->id, 'code' => 'MATH-6'], ['name' => 'Mathematics', 'full_marks' => 100, 'pass_marks' => 33]);
        $eng6 = Subject::query()->firstOrCreate(['school_class_id' => $class6->id, 'code' => 'ENG-6'], ['name' => 'English', 'full_marks' => 100, 'pass_marks' => 33]);
        $sci6 = Subject::query()->firstOrCreate(['school_class_id' => $class6->id, 'code' => 'SCI-6'], ['name' => 'General Science', 'full_marks' => 100, 'pass_marks' => 33]);
        Subject::query()->firstOrCreate(['school_class_id' => $class7->id, 'code' => 'MATH-7'], ['name' => 'Mathematics', 'full_marks' => 100, 'pass_marks' => 33]);

        // Assign T1001 to Class 6 A (Math & Science) — NOT Class 6 B (tests isolation!)
        TeacherAssignment::query()->firstOrCreate([
            'academic_year_id' => $year->id, 'employee_id' => $emp1->id, 'school_class_id' => $class6->id, 'section_id' => $sec6A->id, 'subject_id' => $math6->id,
        ], ['is_class_teacher' => true]);
        TeacherAssignment::query()->firstOrCreate([
            'academic_year_id' => $year->id, 'employee_id' => $emp1->id, 'school_class_id' => $class6->id, 'section_id' => $sec6A->id, 'subject_id' => $sci6->id,
        ], ['is_class_teacher' => false]);
        TeacherAssignment::query()->firstOrCreate([
            'academic_year_id' => $year->id, 'employee_id' => $emp2->id, 'school_class_id' => $class6->id, 'section_id' => $sec6A->id, 'subject_id' => $eng6->id,
        ], ['is_class_teacher' => false]);
        TeacherAssignment::query()->firstOrCreate([
            'academic_year_id' => $year->id, 'employee_id' => $emp2->id, 'school_class_id' => $class6->id, 'section_id' => $sec6B->id, 'subject_id' => $eng6->id,
        ], ['is_class_teacher' => true]);

        // Students
        $studentRows = [
            ['2600001', 'Ayaan Karim', $sec6A, 1, $parentUser->id, 'Abdul Karim', '01711000001'],
            ['2600002', 'Nusrat Jahan', $sec6A, 2, null, 'Kamrul Islam', '01711000002'],
            ['2600003', 'Tariqul Islam', $sec6A, 3, null, 'Sofiqul Islam', '01711000003'],
            ['2600004', 'Mehedi Hasan', $sec6B, 1, null, 'Anwar Hossain', '01711000004'],
            ['2600005', 'Sadia Afrin', $sec7A, 1, $parentUser->id, 'Abdul Karim', '01711000001'],
        ];

        $students = [];
        foreach ($studentRows as [$no, $name, $sec, $roll, $parentId, $gName, $gPhone]) {
            $u = User::query()->firstOrCreate(['login' => $no], [
                'name' => $name, 'role' => 'student', 'phone' => $gPhone, 'password' => 'password', 'is_active' => true,
            ]);
            $students[$no] = Student::query()->firstOrCreate(['student_no' => $no], [
                'user_id' => $u->id,
                'parent_user_id' => $parentId,
                'academic_year_id' => $year->id,
                'school_class_id' => $sec->school_class_id,
                'section_id' => $sec->id,
                'roll' => $roll,
                'guardian_name' => $gName,
                'guardian_phone' => $gPhone,
                'gender' => in_array($name, ['Nusrat Jahan', 'Sadia Afrin']) ? 'female' : 'male',
                'blood_group' => 'O+',
                'admitted_on' => '2026-01-10',
                'status' => 'active',
            ]);
        }

        // Timetable
        foreach (['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'] as $day) {
            Timetable::query()->firstOrCreate([
                'academic_year_id' => $year->id, 'section_id' => $sec6A->id, 'day_of_week' => $day, 'start_time' => '09:00',
            ], [
                'school_class_id' => $class6->id, 'subject_id' => $math6->id, 'employee_id' => $emp1->id, 'end_time' => '09:45', 'room' => '101',
            ]);
            Timetable::query()->firstOrCreate([
                'academic_year_id' => $year->id, 'section_id' => $sec6A->id, 'day_of_week' => $day, 'start_time' => '09:50',
            ], [
                'school_class_id' => $class6->id, 'subject_id' => $eng6->id, 'employee_id' => $emp2->id, 'end_time' => '10:35', 'room' => '101',
            ]);
        }

        // Attendance (today)
        foreach (['2600001' => 'present', '2600002' => 'present', '2600003' => 'absent'] as $no => $status) {
            Attendance::query()->firstOrCreate(
                ['student_id' => $students[$no]->id, 'date' => today()->toDateString()],
                ['school_class_id' => $class6->id, 'section_id' => $sec6A->id, 'status' => $status, 'marked_by' => $teacherUser1->id]
            );
        }

        // Exam & Approved Marks
        $exam = Exam::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Final Term Exam 2026'],
            ['term' => 'Final', 'starts_on' => '2026-11-15', 'ends_on' => '2026-11-30', 'is_published' => true, 'published_at' => now()->subDays(2)]
        );

        $marksSeed = [
            '2600001' => [$math6->id => 92, $eng6->id => 85, $sci6->id => 88],
            '2600002' => [$math6->id => 78, $eng6->id => 82, $sci6->id => 75],
            '2600003' => [$math6->id => 64, $eng6->id => 70, $sci6->id => 68],
        ];
        foreach ($marksSeed as $no => $subScores) {
            foreach ($subScores as $subjectId => $score) {
                Mark::query()->firstOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $students[$no]->id, 'subject_id' => $subjectId],
                    ['marks_obtained' => $score, 'full_marks' => 100, 'status' => 'approved', 'entered_by' => $teacherUser1->id, 'reviewed_by' => $admin->id]
                );
            }
        }

        // Fees & Payments
        $tuition = FeeHead::query()->firstOrCreate(['name' => 'Monthly Tuition Fee'], ['default_amount' => '1500.00', 'frequency' => 'monthly']);
        FeeHead::query()->firstOrCreate(['name' => 'Exam Fee'], ['default_amount' => '800.00', 'frequency' => 'term']);

        $inv1 = FeeInvoice::query()->firstOrCreate(
            ['student_id' => $students['2600001']->id, 'fee_head_id' => $tuition->id, 'period' => '2026-12'],
            ['invoice_no' => 'INV-202612-0001', 'title' => 'Monthly Tuition Fee', 'amount' => '1500.00', 'paid_amount' => '1500.00', 'due_date' => '2026-12-10', 'status' => 'paid']
        );
        FeePayment::query()->firstOrCreate(['receipt_no' => 'RCP-202612-0001'], [
            'fee_invoice_id' => $inv1->id, 'amount' => '1500.00', 'method' => 'bkash', 'reference' => 'BKH982341', 'paid_on' => today()->toDateString(), 'received_by' => $accountantUser->id,
        ]);

        FeeInvoice::query()->firstOrCreate(
            ['student_id' => $students['2600002']->id, 'fee_head_id' => $tuition->id, 'period' => '2026-12'],
            ['invoice_no' => 'INV-202612-0002', 'title' => 'Monthly Tuition Fee', 'amount' => '1500.00', 'paid_amount' => '0.00', 'due_date' => '2026-12-10', 'status' => 'unpaid']
        );

        // Library
        $book1 = Book::query()->firstOrCreate(['isbn' => '978-0132350884'], ['title' => 'Clean Code Fundamentals', 'author' => 'R. Martin', 'category' => 'Technology', 'shelf' => 'A-1', 'total_copies' => 6, 'available_copies' => 5]);
        Book::query()->firstOrCreate(['isbn' => '978-0140449136'], ['title' => 'World History Classics', 'author' => 'Various', 'category' => 'History', 'shelf' => 'B-2', 'total_copies' => 8, 'available_copies' => 8]);
        BookIssue::query()->firstOrCreate(
            ['book_id' => $book1->id, 'student_id' => $students['2600001']->id, 'status' => 'issued'],
            ['issued_on' => now()->subDays(5)->toDateString(), 'due_on' => now()->addDays(9)->toDateString(), 'issued_by' => $librarianUser->id]
        );

        // Notices & Pending Admission
        Notice::query()->firstOrCreate(['title' => 'Final Term Exam Results 2026 Published'], [
            'body' => 'Students and guardians can now check full subject-wise GPA results and class merit rank from the Results page using their Student ID.',
            'audience' => 'all', 'is_pinned' => true, 'published_at' => now()->subDay(), 'created_by' => $admin->id,
        ]);
        Notice::query()->firstOrCreate(['title' => 'Winter Vacation Schedule Notice'], [
            'body' => 'School will remain closed for winter vacation from 25 December to 01 January. Regular classes resume on 02 January.',
            'audience' => 'public', 'is_pinned' => false, 'published_at' => now()->subDays(3), 'created_by' => $superAdmin->id,
        ]);

        Admission::query()->firstOrCreate(['application_no' => 'ADM-2026-DEMO1'], [
            'student_name' => 'Tanvir Ahmed', 'guardian_name' => 'Nazmul Ahmed', 'guardian_phone' => '01755123456',
            'applied_class_id' => $class6->id, 'gender' => 'male', 'previous_school' => 'Greenfield Primary', 'status' => 'pending',
        ]);
    }
}
