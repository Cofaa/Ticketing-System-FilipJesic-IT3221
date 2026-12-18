{{-- Kratka tabela tiketa (detalji kategorije i lokacije). --}}
@if ($tickets->isEmpty())
    <p class="px-6 pb-6 text-sm text-gray-500">Nema tiketa.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-y border-gray-200">
                <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                    <th class="px-6 py-3 w-[110px]">Broj</th>
                    <th class="px-6 py-3">Naslov</th>
                    <th class="px-6 py-3 w-[120px]">Status</th>
                    <th class="px-6 py-3 w-[120px]">Datum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach ($tickets as $ticket)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3">
                            <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-600 hover:text-indigo-800">{{ $ticket->number }}</a>
                        </td>
                        <td class="px-6 py-3 font-medium text-gray-900">{{ $ticket->title }}</td>
                        <td class="px-6 py-3"><x-badge :value="$ticket->status" /></td>
                        <td class="px-6 py-3 text-gray-700">{{ $ticket->created_at?->format('d.m.Y.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
