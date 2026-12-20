@props([
    'name' => 'password',
    'placeholder' => '••••••••',
    'required' => true,
    'minlength' => null,
    'autocomplete' => 'current-password',
])

<div x-data="{ show: false }" class="relative">
    <input
        :type="show ? 'text' : 'password'"
        type="password"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        autocomplete="{{ $autocomplete }}"
        @if($required) required @endif
        @if($minlength) minlength="{{ $minlength }}" @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-300 px-4 py-2.5 pr-11 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none']) }}
    >
    <button
        type="button"
        @click="show = !show"
        :aria-label="show ? 'Hide password' : 'Show password'"
        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-indigo-600 focus:outline-none"
    >
        <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5z"/>
        </svg>
        <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587A2.25 2.25 0 0 0 13.413 13.416M9.88 5.09A9.77 9.77 0 0 1 12 4.875c6 0 9.75 7.125 9.75 7.125a18.23 18.23 0 0 1-3.164 4.19M6.228 6.228A18.23 18.23 0 0 0 2.25 12s3.75 7.125 9.75 7.125a9.77 9.77 0 0 0 4.307-.972"/>
        </svg>
    </button>
</div>
