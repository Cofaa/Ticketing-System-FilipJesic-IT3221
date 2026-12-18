<x-app-layout>
    <x-slot name="title">Kategorije</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">Kategorije</h2>
                <p class="mt-0.5 text-sm text-gray-600">Vrste kvarova koje korisnici biraju pri prijavi</p>
            </div>

            <x-primary-button :href="route('categories.create')">+ Nova kategorija</x-primary-button>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 py-8 space-y-6">
        <x-flash />

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <th class="px-6 py-3 w-[220px]">Naziv</th>
                            <th class="px-6 py-3">Opis</th>
                            <th class="px-6 py-3 w-[140px] text-right whitespace-nowrap">Broj tiketa</th>
                            <th class="px-6 py-3 w-[240px] text-right">Akcije</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($categories as $category)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    <a href="{{ route('categories.show', $category) }}" class="hover:underline">{{ $category->name }}</a>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ Str::limit($category->description, 90) ?: '—' }}</td>
                                <td class="px-6 py-4 text-right text-gray-700">{{ $category->tickets_count }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-2">
                                        <x-secondary-button :href="route('categories.edit', $category)">Izmeni</x-secondary-button>

                                        {{--
                                            Brisanje mora biti DELETE zahtev (ne link/GET), pa je u formi:
                                            @method('DELETE') dodaje _method=DELETE, a @csrf token.
                                        --}}
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                              onsubmit="return confirm('Obrisati kategoriju „{{ $category->name }}”?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-danger-button>Obriši</x-danger-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                                    Još nema kategorija.
                                    <a href="{{ route('categories.create') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Dodajte prvu</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-6 py-3 text-xs text-gray-500">
                Ukupno kategorija: {{ $categories->count() }}
            </div>
        </div>
    </div>
</x-app-layout>
