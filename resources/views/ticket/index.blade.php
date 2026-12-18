@php
    $isStaff = auth()->user()->isAdmin() || auth()->user()->isAgent();
    $pageTitle = $isStaff ? 'Tiketi' : 'Moji tiketi';
    $hasFilters = $filters['q'] !== '' || $filters['status'] || $filters['priority'];
    // Pri promeni kartice zadržavamo pretragu i prioritet; status se razlikuje po kartici.
    $tabQuery = array_filter(['q' => $filters['q'], 'priority' => $filters['priority']]);
@endphp

<x-app-layout>
    <x-slot name="title">{{ $pageTitle }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">{{ $pageTitle }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">
                    {{ $isStaff ? 'Pregled prijavljenih kvarova po karticama' : 'Pregled kvarova koje ste prijavili' }}
                </p>
            </div>

            <x-primary-button :href="route('tickets.create')">+ Prijavi kvar</x-primary-button>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 py-8 space-y-6">
        <x-flash />

        <div class="bg-white rounded-lg shadow overflow-hidden">
            {{-- Kartice: obični linkovi sa ?view=..., pa se izbor vidi u URL-u i radi "Nazad" --}}
            <nav class="flex gap-6 px-6 border-b border-gray-200 overflow-x-auto" aria-label="Kartice">
                @foreach ($tabs as $key => $tab)
                    <a href="{{ route('tickets.index', ['view' => $key, ...$tabQuery]) }}"
                       @class([
                           'inline-flex items-center gap-2 whitespace-nowrap border-b-2 pt-4 pb-3 text-sm font-medium',
                           'border-indigo-600 text-gray-900' => $key === $view,
                           'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' => $key !== $view,
                       ])
                       @if ($key === $view) aria-current="page" @endif>
                        {{ $tab['label'] }}
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                            'bg-indigo-100 text-indigo-700' => $key === $view,
                            'bg-gray-100 text-gray-600' => $key !== $view,
                        ])>{{ $tabCounts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            {{-- Pretraga i filteri (GET forma, pa se filteri vide u URL-u) --}}
            <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-col sm:flex-row gap-3 px-6 py-4">
                {{-- Pretraga i filteri rade unutar izabrane kartice. --}}
                <input type="hidden" name="view" value="{{ $view }}">
                <div class="flex-1">
                    <x-input-label for="q" value="Pretraga" />
                    <x-text-input id="q" name="q" type="search" class="mt-1.5 block w-full" :value="$filters['q']" placeholder="Pretraži po naslovu ili broju…" />
                </div>

                {{-- Status ima smisla samo ako kartica sadrži više statusa. --}}
                @if (count($tabs[$view]['statuses']) > 1)
                    <div class="sm:w-[200px]">
                        <x-input-label for="status" value="Status" />
                        <x-select-input id="status" name="status" class="mt-1.5 block w-full" onchange="this.form.submit()">
                            <option value="">Svi statusi</option>
                            @foreach ($tabs[$view]['statuses'] as $value)
                                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ \App\Models\Ticket::STATUSES[$value] }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                @endif

                <div class="sm:w-[200px]">
                    <x-input-label for="priority" value="Prioritet" />
                    <x-select-input id="priority" name="priority" class="mt-1.5 block w-full" onchange="this.form.submit()">
                        <option value="">Svi prioriteti</option>
                        @foreach (\App\Models\Ticket::PRIORITIES as $value => $label)
                            <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                </div>

            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-y border-gray-200">
                        <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <th class="px-6 py-3 w-[116px]">Broj</th>
                            <th class="px-6 py-3">Naslov</th>
                            <th class="px-6 py-3 w-[166px]">Kategorija</th>
                            <th class="px-6 py-3 w-[126px]">Prioritet</th>
                            <th class="px-6 py-3 w-[126px]">Status</th>
                            <th class="px-6 py-3 w-[134px]">Datum</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($tickets as $ticket)
                            @php
                                // Korisnik treba da potvrdi rešenje (ili vrati tiket na doradu).
                                $awaitsConfirmation = ! $isStaff && $ticket->status === 'resolved';
                            @endphp
                            <tr @class(['hover:bg-gray-50', 'bg-amber-50/60' => $awaitsConfirmation])>
                                <td class="px-6 py-4">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-600 hover:text-indigo-800">{{ $ticket->number }}</a>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->title }}</a>
                                    @if ($awaitsConfirmation)
                                        <span class="ms-2 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-300">Čeka vašu potvrdu</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $ticket->category?->name }}</td>
                                <td class="px-6 py-4"><x-badge :value="$ticket->priority" /></td>
                                <td class="px-6 py-4"><x-badge :value="$ticket->status" /></td>
                                <td class="px-6 py-4 text-gray-700">{{ $ticket->created_at?->format('d.m.Y.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    @if ($hasFilters)
                                        Nijedan tiket na ovoj kartici ne odgovara pretrazi.
                                        <a href="{{ route('tickets.index', ['view' => $view]) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Poništi filtere</a>
                                    @else
                                        {{ $tabs[$view]['empty'] }}
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-6 py-3 text-xs text-gray-500">
                Prikazano {{ $tickets->count() }} od {{ $tabCounts[$view] }} tiketa na kartici „{{ $tabs[$view]['label'] }}”
            </div>
        </div>
    </div>
</x-app-layout>
