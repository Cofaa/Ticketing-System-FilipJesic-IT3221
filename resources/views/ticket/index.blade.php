@php
    $pageTitle = $seesAll ? 'Svi tiketi' : 'Moji tiketi';
    $countColors = [
        'open' => 'text-blue-800',
        'in_progress' => 'text-amber-800',
        'resolved' => 'text-green-800',
        'closed' => 'text-gray-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="title">{{ $pageTitle }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">{{ $pageTitle }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">
                    {{ $seesAll ? 'Pregled svih prijavljenih kvarova' : 'Pregled svih kvarova koje ste prijavili' }}
                </p>
            </div>

            <x-primary-button :href="route('tickets.create')">+ Prijavi kvar</x-primary-button>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 py-8 space-y-6">
        {{-- Brojači po statusu --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                <div class="bg-white rounded-lg shadow px-5 py-4">
                    <p class="text-sm text-gray-700">{{ $label }}</p>
                    <p class="mt-1 text-[28px] leading-[34px] font-semibold {{ $countColors[$value] }}">{{ $counts[$value] ?? 0 }}</p>
                </div>
            @endforeach
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            {{-- Pretraga i filteri (GET forma, pa se filteri vide u URL-u) --}}
            <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-col sm:flex-row gap-3 px-6 py-4">
                <div class="flex-1">
                    <x-input-label for="q" value="Pretraga" />
                    <x-text-input id="q" name="q" type="search" class="mt-1.5 block w-full" :value="$filters['q']" placeholder="Pretraži po naslovu ili broju…" />
                </div>

                <div class="sm:w-[200px]">
                    <x-input-label for="status" value="Status" />
                    <x-select-input id="status" name="status" class="mt-1.5 block w-full" onchange="this.form.submit()">
                        <option value="">Svi statusi</option>
                        @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                </div>

                <div class="sm:w-[200px]">
                    <x-input-label for="priority" value="Prioritet" />
                    <x-select-input id="priority" name="priority" class="mt-1.5 block w-full" onchange="this.form.submit()">
                        <option value="">Svi prioriteti</option>
                        @foreach (\App\Models\Ticket::PRIORITIES as $value => $label)
                            <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                </div>

                @if ($seesAll)
                    <div class="sm:w-[200px]">
                        <x-input-label for="assignment" value="Dodela" />
                        <x-select-input id="assignment" name="assignment" class="mt-1.5 block w-full" onchange="this.form.submit()">
                            <option value="">Svi tiketi</option>
                            <option value="unassigned" @selected($filters['assignment'] === 'unassigned')>Nedodeljeni</option>
                        </x-select-input>
                    </div>
                @endif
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
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-600 hover:text-indigo-800">{{ $ticket->number }}</a>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->title }}</a>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $ticket->category?->name }}</td>
                                <td class="px-6 py-4"><x-badge :value="$ticket->priority" /></td>
                                <td class="px-6 py-4"><x-badge :value="$ticket->status" /></td>
                                <td class="px-6 py-4 text-gray-700">{{ $ticket->created_at?->format('d.m.Y.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    @if ($total === 0)
                                        Još niste prijavili nijedan kvar.
                                        <a href="{{ route('tickets.create') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Prijavite kvar</a>
                                    @else
                                        Nijedan tiket ne odgovara pretrazi.
                                        <a href="{{ route('tickets.index') }}" class="font-medium text-indigo-600 hover:text-indigo-800">Poništi filtere</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-6 py-3 text-xs text-gray-500">
                Prikazano {{ $tickets->count() }} od {{ $total }} tiketa
            </div>
        </div>
    </div>
</x-app-layout>
