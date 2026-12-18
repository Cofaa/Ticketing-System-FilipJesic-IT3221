<x-app-layout>
    <x-slot name="title">{{ $location->name }}</x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 pt-6 pb-10 space-y-5">
        <a href="{{ route('locations.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-800">
            <img src="{{ asset('images/icons/nazad.svg') }}" alt="" width="16" height="16" class="size-4">
            Nazad na lokacije
        </a>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold text-gray-800">{{ $location->name }}</h1>

            <div class="flex gap-2">
                <x-secondary-button :href="route('locations.edit', $location)">Izmeni</x-secondary-button>
                <form method="POST" action="{{ route('locations.destroy', $location) }}"
                      onsubmit="return confirm('Obrisati lokaciju „{{ $location->name }}”?')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Obriši</x-danger-button>
                </form>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row items-start gap-6">
            <section class="w-full flex-1 min-w-0 bg-white rounded-lg shadow overflow-hidden">
                <h3 class="px-6 pt-6 pb-4 text-base font-semibold text-gray-900">Poslednji tiketi na ovoj lokaciji</h3>

                @include('partials.ticket-mini-table', ['tickets' => $location->tickets])
            </section>

            <aside class="w-full lg:w-[360px] shrink-0 bg-white rounded-lg shadow p-6 space-y-3.5">
                <h3 class="text-base font-semibold text-gray-900">Informacije</h3>
                <dl class="space-y-3.5 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Zgrada</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $location->building }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Sprat</dt>
                        <dd class="font-medium text-gray-900">{{ $location->floor_label }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Broj tiketa</dt>
                        <dd class="font-medium text-gray-900">{{ $location->tickets_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Kreirana</dt>
                        <dd class="font-medium text-gray-900">{{ $location->created_at?->format('d.m.Y.') }}</dd>
                    </div>
                </dl>
            </aside>
        </div>
    </div>
</x-app-layout>
