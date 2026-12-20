<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Setting;
use App\Models\Student;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.certificates', [
            'students' => Student::query()
                ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
                ->orderBy('student_no')
                ->get(),
            'certificates' => Certificate::query()
                ->with(['student.user:id,name', 'student.schoolClass:id,name', 'student.section:id,name', 'issuer:id,name'])
                ->latest('id')
                ->paginate(20),
            'isReadOnly' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasRole('super_admin'), 403, 'Super Admin has read-only access to certificates.');

        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'type' => ['required', 'in:bonafide,tc,testimonial,character'],
            'issued_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $prefix = strtoupper($data['type']);
        $year = date('Y', strtotime($data['issued_on']));
        $seq = Certificate::query()->where('type', $data['type'])->whereYear('issued_on', $year)->count() + 1;
        $certificateNo = sprintf('CERT-%s-%s-%04d', $prefix, $year, $seq);
        $verifyCode = strtoupper(Str::random(10));

        $certificate = Certificate::query()->create($data + [
            'certificate_no' => $certificateNo,
            'verify_code' => $verifyCode,
            'status' => 'issued',
            'issued_by' => $request->user()->id,
        ]);

        AuditLogService::record(
            'certificate.issued',
            'Certificate',
            $certificate->id,
            "Issued {$certificate->typeLabel()} ({$certificateNo}) for student ID {$certificate->student_id}."
        );

        DataBackupService::snapshotSafe('certificate_issued');

        return back()->with('ok', "Certificate issued: {$certificateNo}");
    }

    public function show(Certificate $certificate): View
    {
        $certificate->load(['student.user:id,name', 'student.schoolClass:id,name', 'student.section:id,name', 'student.academicYear:id,name', 'issuer:id,name']);

        return view('shared.certificate-print', [
            'certificate' => $certificate,
            'schoolName' => Setting::getValue('school_name', 'Sunrise Model School'),
            'schoolAddress' => Setting::getValue('school_address', 'Dhaka, Bangladesh'),
        ]);
    }

    public function revoke(Request $request, Certificate $certificate): RedirectResponse
    {
        abort_if($request->user()->hasRole('super_admin'), 403, 'Super Admin has read-only access to certificates.');

        $certificate->update(['status' => 'revoked']);
        AuditLogService::record('certificate.revoked', 'Certificate', $certificate->id, "Revoked certificate {$certificate->certificate_no}.");

        return back()->with('ok', "Certificate {$certificate->certificate_no} marked as revoked.");
    }

    public function verify(string $code): View
    {
        $certificate = Certificate::query()
            ->with(['student.user:id,name', 'student.schoolClass:id,name', 'student.section:id,name'])
            ->where('verify_code', strtoupper(trim($code)))
            ->orWhere('certificate_no', strtoupper(trim($code)))
            ->first();

        return view('public.verify-certificate', [
            'code' => $code,
            'certificate' => $certificate,
            'schoolName' => Setting::getValue('school_name', 'Sunrise Model School'),
        ]);
    }
}
