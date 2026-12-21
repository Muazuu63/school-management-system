<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Auth\PortalAuthController;
use App\Http\Controllers\Portal\RoleDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\Shared\AttendanceController;
use App\Http\Controllers\Shared\BulkMarksImportController;
use App\Http\Controllers\Shared\ExamMarkController;
use App\Http\Controllers\Shared\ExportController;
use App\Http\Controllers\Shared\FeeController;
use App\Http\Controllers\Shared\HomeworkController;
use App\Http\Controllers\Shared\LeavePayrollController;
use App\Http\Controllers\Shared\LibraryController;
use App\Http\Controllers\Shared\MarkRevisionController;
use App\Http\Controllers\Shared\ReportsController;
use App\Http\Controllers\Shared\ResultCardController;
use App\Http\Controllers\Shared\SectionManageController;
use App\Http\Controllers\Shared\StudentRemovalController;
use App\Http\Controllers\Shared\SubjectManageController;
use App\Http\Controllers\Shared\TimetableController;
use App\Http\Controllers\Student\StudentPortalController;
use App\Http\Controllers\SuperAdmin\SuperAdminController;
use App\Http\Controllers\Teacher\BulkClassImportController;
use App\Http\Controllers\Teacher\TeacherPortalController;
use Illuminate\Support\Facades\Route;

// ==================== PUBLIC SCHOOL WEBSITE ====================
Route::controller(PublicSiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/notices', 'notices')->name('public.notices');
    Route::get('/admission', 'admissionForm')->name('public.admission');
    Route::post('/admission', 'admissionStore')->middleware('throttle:6,1')->name('public.admission.store');
    Route::get('/results', 'resultForm')->middleware('throttle:20,1')->name('public.results');
    Route::get('/contact', 'contactForm')->name('public.contact');
    Route::post('/contact', 'contactStore')->middleware('throttle:6,1')->name('public.contact.store');
});
Route::get('/verify-certificate/{code}', [CertificateController::class, 'verify'])->name('certificates.verify');

// ==================== UNIFIED PORTAL AUTH ====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [PortalAuthController::class, 'loginForm'])->name('login');
    Route::get('/register', [PortalAuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [PortalAuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
    Route::redirect('/staff/login', '/login')->name('login.staff');
    Route::redirect('/portal/login', '/login')->name('login.portal');
    Route::post('/login', [PortalAuthController::class, 'login'])->middleware('throttle:15,1')->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/account/password', [PortalAuthController::class, 'changePasswordForm'])->name('password.form');
    Route::put('/account/password', [PortalAuthController::class, 'changePassword'])->name('password.update');
    Route::get('/receipts/{payment}', [FeeController::class, 'receipt'])->name('receipts.show');
    Route::get('/results/card/{exam}/{student}', [ResultCardController::class, 'show'])->name('results.card');
    Route::get('/id-card/{student}', [StudentController::class, 'idCard'])->name('students.id-card')
        ->middleware('role:super_admin,admin,teacher,student,parent');
});

// ==================== SUPER ADMIN PORTAL ====================
Route::middleware(['auth', 'role:super_admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
    Route::post('/users', [SuperAdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/{user}/toggle', [SuperAdminController::class, 'toggleUser'])->name('users.toggle');
    Route::get('/audit-logs', [SuperAdminController::class, 'auditLogs'])->name('audit-logs');
    Route::get('/settings', [SuperAdminController::class, 'settingsForm'])->name('settings');
    Route::put('/settings', [SuperAdminController::class, 'settingsUpdate'])->name('settings.update');
});

// ==================== ADMIN PORTAL ====================
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    // Class, Staff & Routine
    Route::get('/academics', [AcademicController::class, 'index'])->name('academics');
    Route::get('/staff', [AcademicController::class, 'staff'])->name('staff');
    Route::post('/academics/classes', [AcademicController::class, 'storeClass'])->middleware('role:admin')->name('classes.store');
    Route::post('/academics/sections', [AcademicController::class, 'storeSection'])->middleware('role:admin')->name('sections.store');
    Route::post('/academics/subjects', [AcademicController::class, 'storeSubject'])->middleware('role:admin')->name('subjects.store');
    Route::put('/subjects/{subject}', [SubjectManageController::class, 'update'])->middleware('role:admin')->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectManageController::class, 'destroy'])->middleware('role:admin')->name('subjects.destroy');
    Route::post('/academics/staff', [AcademicController::class, 'storeTeacher'])->middleware('role:admin')->name('staff.store');
    Route::put('/staff/{employee}', [AcademicController::class, 'updateStaff'])->middleware('role:admin')->name('staff.update');
    Route::delete('/staff/{employee}', [AcademicController::class, 'destroyStaff'])->middleware('role:admin')->name('staff.destroy');
    Route::post('/academics/assignments', [AcademicController::class, 'assignTeacher'])->middleware('role:admin')->name('assignments.store');
    Route::delete('/assignments/{assignment}', [AcademicController::class, 'destroyAssignment'])->middleware('role:admin')->name('assignments.destroy');

    // Students & Admissions
    Route::get('/students', [StudentController::class, 'index'])->name('students');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/remove', [StudentRemovalController::class, 'index'])->middleware('role:admin')->name('students.remove');
    Route::post('/students/bulk-remove', [StudentRemovalController::class, 'bulkRemove'])->middleware('role:admin')->name('students.bulk-remove');
    Route::post('/students/remove-range', [StudentRemovalController::class, 'removeByRange'])->middleware('role:admin')->name('students.remove-range');
    Route::post('/students/remove-section', [StudentRemovalController::class, 'removeSection'])->middleware('role:admin')->name('students.remove-section');
    Route::delete('/students/{student}', [StudentRemovalController::class, 'destroySingle'])->middleware('role:admin')->name('students.destroy');
    Route::post('/students/{student}/toggle', [StudentController::class, 'toggleStatus'])->name('students.toggle');

    Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions');
    Route::post('/admissions/{admission}/approve', [AdmissionController::class, 'approve'])->name('admissions.approve');
    Route::post('/admissions/{admission}/reject', [AdmissionController::class, 'reject'])->name('admissions.reject');

    // Attendance (Read-Only for Super Admin; Admin & Teacher can mark/update) & Timetable
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance');
    Route::get('/attendance/view', [ReportsController::class, 'viewAttendance'])->name('attendance.view');
    Route::post('/attendance', [AttendanceController::class, 'store'])->middleware('role:admin')->name('attendance.store');
    Route::put('/sections/{section}', [SectionManageController::class, 'update'])->middleware('role:admin')->name('sections.update');
    Route::delete('/sections/{section}', [SectionManageController::class, 'destroy'])->middleware('role:admin')->name('sections.destroy');
    Route::get('/timetable', [TimetableController::class, 'admin'])->name('timetable');
    Route::get('/timetable/teacher/{employee}', [TimetableController::class, 'adminTeacher'])->name('timetable.teacher');
    Route::post('/timetable', [TimetableController::class, 'store'])->middleware('role:admin')->name('timetable.store');
    Route::post('/timetable/bulk-import', [TimetableController::class, 'bulkStore'])->middleware('role:admin')->name('timetable.bulk-import');
    Route::post('/timetable/copy-day', [TimetableController::class, 'copyDay'])->middleware('role:admin')->name('timetable.copy-day');
    Route::delete('/timetable/{timetable}', [TimetableController::class, 'destroy'])->middleware('role:admin')->name('timetable.destroy');

    // Exams, Marks Approval & Publishing
    Route::get('/exams', [ExamMarkController::class, 'exams'])->name('exams');
    Route::post('/exams', [ExamMarkController::class, 'storeExam'])->name('exams.store');
    Route::post('/exams/{exam}/publish', [ExamMarkController::class, 'togglePublish'])->name('exams.publish');
    Route::post('/exams/{exam}/approve-marks', [ExamMarkController::class, 'approveMarks'])->name('exams.approve-marks');
    Route::post('/exams/{exam}/return-marks', [ExamMarkController::class, 'returnMarks'])->name('exams.return-marks');
    Route::get('/exams/{exam}/merit', [ExamMarkController::class, 'meritList'])->name('exams.merit');
    Route::get('/marks', [ExamMarkController::class, 'entryForm'])->name('marks');
    Route::post('/marks', [ExamMarkController::class, 'storeMarks'])->middleware('role:admin')->name('marks.store');
    Route::post('/marks/quick-import', [BulkMarksImportController::class, 'store'])->middleware('role:admin')->name('marks.quick-import');
    Route::get('/exports/attendance', [ExportController::class, 'attendanceExcel'])->name('exports.attendance');
    Route::get('/exports/marks', [ExportController::class, 'subjectMarksExcel'])->name('exports.marks');
    Route::get('/exports/exams/{exam}/results', [ExportController::class, 'examResultsExcel'])->name('exports.results');

    // Reports
    Route::get('/reports/attendance', [ReportsController::class, 'attendanceReport'])->name('reports.attendance');
    Route::get('/reports/academic', [ReportsController::class, 'academicReport'])->name('reports.academic');

    // Data Vault & Backups
    Route::get('/backups', [BackupController::class, 'index'])->name('backups');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/backups/{file}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::post('/backups/restore', [BackupController::class, 'restore'])->name('backups.restore');

    // Student Lifecycle, Certificates & Audit
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions');
    Route::post('/promotions', [PromotionController::class, 'promote'])->middleware('role:admin')->name('promotions.store');
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates');
    Route::post('/certificates', [CertificateController::class, 'store'])->middleware('role:admin')->name('certificates.store');
    Route::post('/certificates/{certificate}/revoke', [CertificateController::class, 'revoke'])->middleware('role:admin')->name('certificates.revoke');
    Route::get('/marks/revisions', [MarkRevisionController::class, 'index'])->name('marks.revisions');

    // Homework
    Route::get('/homework', [HomeworkController::class, 'index'])->name('homework');
    Route::post('/homework', [HomeworkController::class, 'store'])->middleware('role:admin')->name('homework.store');
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->middleware('role:admin')->name('homework.destroy');
    Route::get('/homework/{homework}/submissions', [HomeworkController::class, 'submissions'])->name('homework.submissions');
    Route::post('/homework/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->middleware('role:admin')->name('homework.grade');

    // HR, Leaves & Payroll
    Route::get('/leaves', [LeavePayrollController::class, 'leaves'])->name('leaves');
    Route::post('/leaves/{leave}/review', [LeavePayrollController::class, 'reviewLeave'])->middleware('role:admin')->name('leaves.review');
    Route::get('/payroll', [LeavePayrollController::class, 'payroll'])->name('payroll');
    Route::post('/payroll/generate', [LeavePayrollController::class, 'generatePayroll'])->middleware('role:admin')->name('payroll.generate');
    Route::post('/payroll/{payroll}/pay', [LeavePayrollController::class, 'markPayrollPaid'])->middleware('role:admin')->name('payroll.pay');

    // Fees & Library (admin shortcut)
    Route::get('/fees', [FeeController::class, 'index'])->name('fees');
    Route::post('/fees/heads', [FeeController::class, 'storeHead'])->name('fees.heads.store');
    Route::post('/fees/generate', [FeeController::class, 'generateBulk'])->name('fees.generate');
    Route::post('/fees/{invoice}/collect', [FeeController::class, 'collect'])->name('fees.collect');

    Route::get('/library', [LibraryController::class, 'index'])->name('library');
    Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
    Route::post('/library/issue', [LibraryController::class, 'issueBook'])->name('library.issue');
    Route::post('/library/return/{issue}', [LibraryController::class, 'returnBook'])->name('library.return');

    // Notices & Messages
    Route::get('/notices', [NoticeController::class, 'index'])->name('notices');
    Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
    Route::post('/messages/{message}/read', [NoticeController::class, 'markMessageRead'])->name('messages.read');
});

// ==================== TEACHER PORTAL ====================
Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', [RoleDashboardController::class, 'teacher'])->name('dashboard');

    // My Classes
    Route::get('/classes', [TeacherPortalController::class, 'classes'])->name('classes');
    Route::get('/subjects', [TeacherPortalController::class, 'subjects'])->name('subjects');
    Route::post('/subjects', [SubjectManageController::class, 'store'])->name('subjects.store');
    Route::post('/subjects/bulk-import', [SubjectManageController::class, 'bulkStore'])->name('subjects.bulk-import');
    Route::put('/subjects/{subject}', [SubjectManageController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectManageController::class, 'destroy'])->name('subjects.destroy');
    Route::post('/classes/bulk-import', [BulkClassImportController::class, 'store'])->name('classes.bulk-import');
    Route::put('/sections/{section}', [SectionManageController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SectionManageController::class, 'destroy'])->name('sections.destroy');
    Route::get('/timetable', [TimetableController::class, 'teacher'])->name('timetable');

    // Attendance
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance');
    Route::get('/attendance/view', [ReportsController::class, 'viewAttendance'])->name('attendance.view');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/report', [ReportsController::class, 'attendanceReport'])->name('attendance.report');

    // Reports
    Route::get('/reports/academic', [ReportsController::class, 'academicReport'])->name('reports.academic');

    // Examination
    Route::get('/exams', [TeacherPortalController::class, 'exams'])->name('exams');
    Route::get('/marks', [ExamMarkController::class, 'entryForm'])->name('marks');
    Route::post('/marks', [ExamMarkController::class, 'storeMarks'])->name('marks.store');
    Route::post('/marks/quick-import', [BulkMarksImportController::class, 'store'])->name('marks.quick-import');
    Route::get('/results', [TeacherPortalController::class, 'results'])->name('results');

    // Students (View Only for Teachers — Removal is Admin-only)
    Route::get('/students', [TeacherPortalController::class, 'students'])->name('students');
    Route::get('/students/remove', [StudentRemovalController::class, 'index'])->middleware('role:admin')->name('students.remove');
    Route::post('/students/bulk-remove', [StudentRemovalController::class, 'bulkRemove'])->middleware('role:admin')->name('students.bulk-remove');
    Route::post('/students/remove-range', [StudentRemovalController::class, 'removeByRange'])->middleware('role:admin')->name('students.remove-range');
    Route::post('/students/remove-section', [StudentRemovalController::class, 'removeSection'])->middleware('role:admin')->name('students.remove-section');
    Route::delete('/students/{student}', [StudentRemovalController::class, 'destroySingle'])->middleware('role:admin')->name('students.destroy');

    // Homework & Assignments
    Route::get('/homework', [HomeworkController::class, 'index'])->name('homework');
    Route::post('/homework', [HomeworkController::class, 'store'])->name('homework.store');
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->name('homework.destroy');
    Route::get('/homework/{homework}/submissions', [HomeworkController::class, 'submissions'])->name('homework.submissions');
    Route::post('/homework/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->name('homework.grade');

    // Excel Exports
    Route::get('/exports/attendance', [ExportController::class, 'attendanceExcel'])->name('exports.attendance');
    Route::get('/exports/marks', [ExportController::class, 'subjectMarksExcel'])->name('exports.marks');
    Route::get('/exports/exams/{exam}/results', [ExportController::class, 'examResultsExcel'])->name('exports.results');
});

// ==================== STUDENT PORTAL ====================
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', [RoleDashboardController::class, 'student'])->name('dashboard');
    Route::get('/classes', [StudentPortalController::class, 'classes'])->name('classes');
    Route::get('/results', [StudentPortalController::class, 'results'])->name('results');
    Route::get('/timetable', [TimetableController::class, 'student'])->name('timetable');
    Route::get('/homework', [HomeworkController::class, 'index'])->name('homework');
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->name('homework.submit');
    Route::get('/payment-dues', [StudentPortalController::class, 'paymentDues'])->name('payment-dues');
    Route::get('/payment-details', [StudentPortalController::class, 'paymentDetails'])->name('payment-details');
});

// ==================== PARENT PORTAL ====================
Route::middleware(['auth', 'role:parent'])->prefix('parent')->name('parent.')->group(function () {
    Route::get('/', [RoleDashboardController::class, 'parent'])->name('dashboard');
    Route::get('/homework', [HomeworkController::class, 'index'])->name('homework');
});

// ==================== SHARED AUTH ROUTES (LEAVES & CERTIFICATES) ====================
Route::middleware('auth')->group(function () {
    Route::get('/certificates/{certificate}/print', [CertificateController::class, 'show'])->middleware('role:super_admin,admin')->name('certificates.print');
    Route::get('/leaves', [LeavePayrollController::class, 'leaves'])->middleware('role:teacher,accountant,librarian,admin,super_admin')->name('leaves.index');
    Route::post('/leaves', [LeavePayrollController::class, 'storeLeave'])->middleware('role:teacher,accountant,librarian,admin')->name('leaves.store');
});

// ==================== ACCOUNTANT PORTAL ====================
Route::middleware(['auth', 'role:accountant'])->prefix('accountant')->name('accountant.')->group(function () {
    Route::get('/', [RoleDashboardController::class, 'accountant'])->name('dashboard');
    Route::get('/fees', [FeeController::class, 'index'])->name('fees');
    Route::post('/fees/heads', [FeeController::class, 'storeHead'])->name('fees.heads.store');
    Route::post('/fees/generate', [FeeController::class, 'generateBulk'])->name('fees.generate');
    Route::post('/fees/{invoice}/collect', [FeeController::class, 'collect'])->name('fees.collect');
});

// ==================== LIBRARIAN PORTAL ====================
Route::middleware(['auth', 'role:librarian'])->prefix('librarian')->name('librarian.')->group(function () {
    Route::get('/', [RoleDashboardController::class, 'librarian'])->name('dashboard');
    Route::get('/library', [LibraryController::class, 'index'])->name('library');
    Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
    Route::post('/library/issue', [LibraryController::class, 'issueBook'])->name('library.issue');
    Route::post('/library/return/{issue}', [LibraryController::class, 'returnBook'])->name('library.return');
});
