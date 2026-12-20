<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Certificate — {{ $schoolName }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-lg w-full bg-white rounded-2xl ring-1 ring-gray-950/5 shadow-lg p-8 text-center space-y-4">
        <div class="text-xs font-bold uppercase tracking-wider text-amber-600">{{ $schoolName }}</div>
        <h1 class="text-xl font-extrabold text-gray-900">Certificate Verification</h1>

        @if($certificate)
            <div class="rounded-xl p-4 {{ $certificate->status === 'issued' ? 'bg-emerald-50 ring-1 ring-emerald-200' : 'bg-rose-50 ring-1 ring-rose-200' }}">
                <div class="text-sm font-bold {{ $certificate->status === 'issued' ? 'text-emerald-800' : 'text-rose-800' }}">
                    {{ $certificate->status === 'issued' ? 'VALID CERTIFICATE' : 'REVOKED CERTIFICATE' }}
                </div>
                <div class="text-xs text-gray-600 mt-1 font-mono">{{ $certificate->certificate_no }}</div>
            </div>
            <div class="text-left text-sm space-y-2 border-t border-gray-100 pt-4">
                <div class="flex justify-between"><span class="text-gray-500">Student Name:</span><strong>{{ $certificate->student?->user?->name }}</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Student ID:</span><strong class="font-mono">{{ $certificate->student?->student_no }}</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Certificate Type:</span><strong>{{ $certificate->typeLabel() }}</strong></div>
                <div class="flex justify-between"><span class="text-gray-500">Issued On:</span><strong>{{ $certificate->issued_on->format('d M Y') }}</strong></div>
            </div>
        @else
            <div class="rounded-xl p-4 bg-rose-50 ring-1 ring-rose-200 text-rose-800 text-sm font-semibold">
                No certificate found matching code <span class="font-mono">{{ $code }}</span>.
            </div>
        @endif

        <div class="pt-4">
            <a href="{{ route('home') }}" class="text-xs font-semibold text-amber-600 hover:underline">← Back to School Website</a>
        </div>
    </div>
</body>
</html>
