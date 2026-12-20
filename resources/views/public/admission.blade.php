@extends('layouts.public')
@section('title', 'Online Admission')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Online Admission Application</h1>
        <p class="text-sm text-slate-500 mt-1 mb-6">Submit your details below. Our admission office will review and confirm your enrollment.</p>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 p-3 text-sm">
                <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('public.admission.store') }}" method="POST" class="grid sm:grid-cols-2 gap-4">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Student Full Name *</label>
                <input type="text" name="student_name" value="{{ old('student_name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Class Applying For *</label>
                <select name="applied_class_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('applied_class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Gender</label>
                <select name="gender" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Select</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Guardian Name *</label>
                <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Guardian Phone *</label>
                <input type="text" name="guardian_phone" value="{{ old('guardian_phone') }}" required placeholder="01XXXXXXXXX" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Date of Birth</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Email (optional)</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Previous School</label>
                <input type="text" name="previous_school" value="{{ old('previous_school') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Address</label>
                <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('address') }}</textarea>
            </div>
            <div class="sm:col-span-2 pt-2">
                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition">Submit Admission Application</button>
            </div>
        </form>
    </div>
</div>
@endsection
