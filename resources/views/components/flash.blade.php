{{-- Poruke posle akcije: session('success') zeleno, session('error') crveno. --}}
@if (session('success'))
    <div {{ $attributes->merge(['class' => 'flex items-center gap-3 px-4 py-3 rounded-lg border border-emerald-200 bg-emerald-50']) }} role="status">
        <img src="{{ asset('images/icons/uspeh.svg') }}" alt="" width="20" height="20" class="size-5 shrink-0">
        <p class="text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div {{ $attributes->merge(['class' => 'px-4 py-3 rounded-lg border border-red-200 bg-red-50']) }} role="alert">
        <p class="text-sm font-semibold text-red-800">{{ session('error') }}</p>
    </div>
@endif
