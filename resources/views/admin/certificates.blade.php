@extends('layouts.app')
@section('title', 'Certificates & TC')
@section('page_title', 'Certificates, TC & Testimonials')

@section('content')
@if(! $isReadOnly)
    <div class="erp-card p-5">
        <div class="font-bold text-sm text-gray-900 mb-3">Issue New Certificate</div>
        <form action="{{ route('admin.certificates.store') }}" method="POST" class="grid sm:grid-cols-5 gap-3 items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Student *</label>
                <select name="student_id" required class="erp-input">
                    <option value="">Select Student</option>
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->user->name }} ({{ $st->student_no }} · {{ $st->schoolClass->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Certificate Type *</label>
                <select name="type" required class="erp-input">
                    <option value="bonafide">Study / Bonafide</option>
                    <option value="tc">Transfer Certificate (TC)</option>
                    <option value="testimonial">Testimonial</option>
                    <option value="character">Character Certificate</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Issue Date *</label>
                <input type="date" name="issued_on" value="{{ today()->toDateString() }}" required class="erp-input">
            </div>
            <button type="submit" class="erp-btn-primary">Issue Certificate</button>
            <div class="sm:col-span-5">
                <input type="text" name="reason" placeholder="Reason / remarks (optional, e.g. Higher studies / Guardian request)" class="erp-input text-xs">
            </div>
        </form>
    </div>
@endif

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Issued Certificates Register</div>
        @if($isReadOnly)
            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View</span>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Serial No</th>
                    <th class="px-4 py-2.5 text-left">Student</th>
                    <th class="px-4 py-2.5 text-left">Type</th>
                    <th class="px-4 py-2.5 text-left">Verify Code</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    <th class="px-4 py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($certificates as $cert)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 font-mono text-xs font-semibold text-gray-800">{{ $cert->certificate_no }}</td>
                        <td class="px-4 py-2.5">
                            <div class="font-medium text-gray-900">{{ $cert->student?->user?->name ?? '—' }}</div>
                            <div class="text-xs text-gray-500">{{ $cert->student?->student_no }} · {{ $cert->student?->schoolClass?->name }}</div>
                        </td>
                        <td class="px-4 py-2.5 text-xs text-gray-700">{{ $cert->typeLabel() }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-amber-700">
                            <a href="{{ route('certificates.verify', $cert->verify_code) }}" target="_blank" class="hover:underline">{{ $cert->verify_code }}</a>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $cert->status === 'issued' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                                {{ ucfirst($cert->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('certificates.print', $cert) }}" target="_blank" class="text-xs font-semibold text-amber-600 hover:underline">Print</a>
                            @if(! $isReadOnly && $cert->status === 'issued')
                                <form action="{{ route('admin.certificates.revoke', $cert) }}" method="POST" class="inline" onsubmit="return confirm('Revoke this certificate?')">
                                    @csrf
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Revoke</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No certificates issued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-gray-100">{{ $certificates->links() }}</div>
</div>
@endsection
