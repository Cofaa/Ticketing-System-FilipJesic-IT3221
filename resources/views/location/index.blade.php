<x-app-layout>
    <x-slot name="title">Lokacije</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">Lokacije</h2>
                <p class="mt-0.5 text-sm text-gray-600">Prostorije u kojima korisnici prijavljuju kvarove</p>
            </div>

            <x-primary-button :href="route('locations.create')">+ Nova lokacija</x-primary-button>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 py-8 space-y-6">
        <x-flash />

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <th class="px-6 py-3">Naziv</th>
                            <th class="px-6 py-3 w-[180px]">Zgrada</th>
                            <th class="px-6 py-3 w-[140px]">Sprat</th>
                            <th class="px-6 py-3 w-[140px] text-right whitespace-nowrap">Broj tiketa</th>
                            <th class="px-6 py-3 w-[240px] text-right">Akcije</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($locations as $location)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    <a href="{{ route('locations.show', $location) }}" class="hover:underline">{{ $location->name }}</a>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $location->building }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $location->floor_label }}</td>
                                <td class="px-6 py-4 text-right text-gray-700">{{ $location->tickets_count }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-2">
                                        <x-secondary-button :href="route('locations.edit', $location)">Izmeni</x-secondary-button>

                                        {{-- DELETE preko forme: @method('DELETE') + @csrf (vidi category/index) --}}
                                        <form method="POST" action="{{ route('locations.destroy', $location) }}"
                                              onsubmit="return confirm('Obrisati lokaciju „{{ $location->name }}”?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-danger-button>Obriši</x-danger-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    Još nema lokacija.
                                    <a href="{{ route('locations.create') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Dodajte prvu</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-6 py-3 text-xs text-gray-500">
                Ukupno lokacija: {{ $locations->count() }}
            </div>
        </div>
    </div>
</x-app-layout>
