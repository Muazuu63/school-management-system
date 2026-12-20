<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $certificate->typeLabel() }} — {{ $certificate->certificate_no }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-100 p-6 sm:p-10 text-gray-900">
    <div class="max-w-3xl mx-auto bg-white p-10 rounded-xl shadow-lg border-4 border-double border-amber-600/60 relative">
        @if($certificate->status === 'revoked')
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <div class="text-6xl font-extrabold text-rose-600/20 rotate-[-25deg] tracking-widest uppercase">REVOKED</div>
            </div>
        @endif

        <div class="text-center border-b border-gray-200 pb-6 mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">{{ $schoolName }}</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $schoolAddress }}</p>
            <div class="mt-4 inline-block px-4 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold uppercase tracking-wider">
                {{ $certificate->typeLabel() }}
            </div>
        </div>

        <div class="flex justify-between text-xs text-gray-600 mb-8 font-mono">
            <div>Serial No: <strong class="text-gray-900">{{ $certificate->certificate_no }}</strong></div>
            <div>Issued: <strong class="text-gray-900">{{ $certificate->issued_on->format('d M Y') }}</strong></div>
        </div>

        <div class="space-y-4 text-sm leading-relaxed text-gray-800">
            <p>
                This is to certify that <strong class="text-gray-900">{{ $certificate->student?->user?->name }}</strong>
                (Student ID: <strong class="font-mono">{{ $certificate->student?->student_no }}</strong>),
                enrolled in <strong>{{ $certificate->student?->schoolClass?->name }}@if($certificate->student?->section && $certificate->student->section->name !== 'None') – {{ $certificate->student->section->name }}@endif</strong>
                (Academic Year: <strong>{{ $certificate->student?->academicYear?->name ?? 'Current' }}</strong>),
                is/was a bonafide student of this institution.
            </p>
            @if($certificate->reason)
                <p><strong>Purpose / Reason:</strong> {{ $certificate->reason }}</p>
            @endif
            @if($certificate->remarks)
                <p><strong>Remarks:</strong> {{ $certificate->remarks }}</p>
            @endif
            <p>We wish them every success in their future endeavors.</p>
        </div>

        <div class="mt-14 pt-6 border-t border-gray-200 flex justify-between items-end text-xs">
            <div>
                <div class="text-gray-500">Verification Code:</div>
                <div class="font-mono font-bold text-amber-700 text-sm">{{ $certificate->verify_code }}</div>
                <div class="text-[10px] text-gray-400 mt-0.5">Verify online at /verify-certificate/{{ $certificate->verify_code }}</div>
            </div>
            <div class="text-center">
                <div class="w-44 border-b border-gray-400 mb-1"></div>
                <div class="font-semibold text-gray-700">Principal / Headmaster</div>
            </div>
        </div>

        <div class="mt-8 text-center print:hidden">
            <button onclick="window.print()" class="rounded-lg bg-amber-600 px-5 py-2 text-white text-sm font-semibold hover:bg-amber-500">Print Certificate</button>
        </div>
    </div>
</body>
</html>
