@extends('layouts.public')
@section('title', 'Contact Us')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 grid md:grid-cols-12 gap-8">
    <div class="md:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
        <h1 class="text-2xl font-bold text-slate-900">Contact Office</h1>
        <p class="text-sm text-slate-500">Reach out for admissions, transcripts, or general inquiries.</p>
        <div class="space-y-2 text-sm text-slate-700 pt-2">
            <div><span class="font-semibold">Address:</span> {{ $school['address'] ?? 'Dhaka, Bangladesh' }}</div>
            <div><span class="font-semibold">Phone:</span> {{ $school['phone'] ?? '+880 1700-000000' }}</div>
            <div><span class="font-semibold">Email:</span> {{ $school['email'] ?? 'info@sunriseschool.edu.bd' }}</div>
        </div>
    </div>

    <div class="md:col-span-7 bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Send a Message</h2>
        <form action="{{ route('public.contact.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid sm:grid-cols-2 gap-4">
                <input type="text" name="name" required placeholder="Your Name *" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                <input type="text" name="phone" placeholder="Phone Number" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <input type="email" name="email" placeholder="Email Address" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            <input type="text" name="subject" required placeholder="Subject *" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            <textarea name="message" rows="4" required placeholder="Your Message *" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm">Send Message</button>
        </form>
    </div>
</div>
@endsection
