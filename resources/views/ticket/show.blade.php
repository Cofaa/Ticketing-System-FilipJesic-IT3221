@php
    $steps = array_keys(\App\Models\Ticket::STATUSES);
    $currentStep = array_search($ticket->status, $steps, true);

    // Podnaslov svakog koraka u "Toku tiketa". Čuva se samo trenutni status
    // (bez istorije promena), pa datum znamo samo za kreiranje i trenutni korak.
    $stepNote = function (int $index) use ($ticket, $currentStep) {
        if ($index === 0) {
            return $ticket->created_at?->format('d.m.Y. H:i');
        }
        if ($index > $currentStep) {
            return $index === 1 ? 'Čeka tehničara' : '—';
        }
        if ($index === 1 && $ticket->agent) {
            return 'Tehničar: '.$ticket->agent->name;
        }

        return $index === $currentStep ? $ticket->updated_at?->format('d.m.Y. H:i') : 'Završeno';
    };
@endphp

<x-app-layout>
    <x-slot name="title">{{ $ticket->number }}</x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-0 pt-6 pb-10 space-y-5">
        @if (session('ticket.created'))
            <div class="flex items-center gap-3 px-4 py-3 rounded-lg border border-emerald-200 bg-emerald-50" role="status">
                <img src="{{ asset('images/icons/uspeh.svg') }}" alt="" width="20" height="20" class="size-5 shrink-0">
                <div class="text-sm">
                    <p class="font-semibold text-emerald-800">Tiket je uspešno kreiran.</p>
                    <p class="mt-0.5 text-emerald-700">Broj tiketa je {{ $ticket->number }}. Obavestićemo vas kada tehničar preuzme prijavu.</p>
                </div>
            </div>
        @endif

        @if (session('success'))
            <div class="flex items-center gap-3 px-4 py-3 rounded-lg border border-emerald-200 bg-emerald-50" role="status">
                <img src="{{ asset('images/icons/uspeh.svg') }}" alt="" width="20" height="20" class="size-5 shrink-0">
                <p class="text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div class="px-4 py-3 rounded-lg border border-red-200 bg-red-50" role="alert">
                <p class="text-sm font-semibold text-red-800">{{ session('error') }}</p>
            </div>
        @endif

        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-800">
            <img src="{{ asset('images/icons/nazad.svg') }}" alt="" width="16" height="16" class="size-4">
            Nazad na {{ auth()->user()->isAdmin() || auth()->user()->isAgent() ? 'sve' : 'moje' }} tikete
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-xl font-semibold text-gray-500">{{ $ticket->number }}</h2>
            <h1 class="text-xl font-semibold text-gray-800">{{ $ticket->title }}</h1>
            <x-badge :value="$ticket->status" />
            <x-badge :value="$ticket->priority" />

            <div class="ms-auto flex items-center gap-2">
                {{-- Vlasnik dok tiket niko nije preuzeo, ili admin (TicketPolicy::update) --}}
                @can('update', $ticket)
                    <x-secondary-button :href="route('tickets.edit', $ticket)">Izmeni</x-secondary-button>
                @endcan

                {{-- Samo admin (TicketPolicy::delete); brišu se i komentari i prilog --}}
                @can('delete', $ticket)
                    <form method="POST" action="{{ route('tickets.destroy', $ticket) }}"
                          onsubmit="return confirm('Obrisati tiket {{ $ticket->number }} zajedno sa komentarima? Ovo ne može da se poništi.')">
                        @csrf
                        @method('DELETE')
                        <x-danger-button>Obriši</x-danger-button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="flex flex-col lg:flex-row items-start gap-6">
            {{-- Leva kolona: opis i komentari --}}
            <div class="w-full flex-1 min-w-0 space-y-5">
                <section class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-base font-semibold text-gray-900">Opis problema</h3>
                    <p class="mt-2.5 text-sm leading-[22px] text-gray-700 whitespace-pre-line">{{ $ticket->description }}</p>

                    @if ($ticket->attachment_path)
                        <a href="{{ route('tickets.attachment', $ticket) }}" target="_blank"
                           class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            <img src="{{ asset('images/icons/prilog.svg') }}" alt="" width="20" height="20" class="size-5">
                            Prilog ({{ strtoupper(pathinfo($ticket->attachment_path, PATHINFO_EXTENSION)) }})
                        </a>
                    @endif
                </section>

                <section class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-base font-semibold text-gray-900">Komentari</h3>

                    @forelse ($ticket->comments as $comment)
                        <div class="mt-3.5 pb-3.5 border-b border-gray-200">
                            <div class="flex items-baseline gap-2 text-sm">
                                <span class="font-semibold text-gray-900">{{ $comment->user?->name }}</span>
                                @if ($comment->user && $comment->user->id === $ticket->agent_id)
                                    <span class="text-xs font-medium text-indigo-600">Tehničar</span>
                                @endif
                                <span class="text-xs text-gray-400">{{ $comment->created_at?->format('d.m.Y. H:i') }}</span>
                            </div>
                            <p class="mt-1 text-sm leading-[22px] text-gray-700 whitespace-pre-line">{{ $comment->body }}</p>

                            {{-- Autor komentara ili admin (CommentPolicy::delete) --}}
                            @can('delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="mt-1"
                                      onsubmit="return confirm('Obrisati ovaj komentar?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800">Obriši komentar</button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <p class="mt-3.5 text-sm text-gray-500">Još nema komentara. Tehničar će ovde ostaviti odgovor.</p>
                    @endforelse

                    <form method="POST" action="{{ route('comments.store') }}" class="mt-3.5">
                        @csrf
                        <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">

                        <x-input-label for="body" value="Novi komentar" />
                        <x-text-input id="body" name="body" type="text" class="mt-1.5 block w-full" :value="old('body')" placeholder="Dodajte komentar…" required />
                        <x-input-error :messages="$errors->get('body')" class="mt-2" />

                        <div class="mt-3.5 flex justify-end">
                            <x-primary-button>Pošalji komentar</x-primary-button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- Desni panel: informacije i tok tiketa --}}
            <aside class="w-full lg:w-[360px] shrink-0 bg-white rounded-lg shadow p-6 space-y-3.5">
                <h3 class="text-base font-semibold text-gray-900">Informacije</h3>

                <dl class="space-y-3.5 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Status</dt>
                        <dd><x-badge :value="$ticket->status" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Prioritet</dt>
                        <dd><x-badge :value="$ticket->priority" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Kategorija</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $ticket->category?->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Lokacija</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $ticket->location?->label }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Prijavio/la</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $ticket->user?->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Kreiran</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $ticket->created_at?->format('d.m.Y. H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Dodeljeno</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $ticket->agent?->name ?? 'Nije još dodeljeno' }}</dd>
                    </div>
                </dl>

                {{-- UC2: agent preuzima nedodeljen tiket --}}
                @can('claim', $ticket)
                    <form method="POST" action="{{ route('tickets.claim', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-primary-button class="w-full">Preuzmi tiket</x-primary-button>
                    </form>
                @endcan

                {{-- UC2: admin dodeljuje tiket agentu --}}
                @can('assign', $ticket)
                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-input-label for="agent_id" :value="$ticket->agent ? 'Promeni agenta' : 'Dodeli agenta'" />
                        <div class="mt-1.5 flex gap-2">
                            <x-select-input id="agent_id" name="agent_id" class="block w-full min-w-0" required>
                                <option value="" disabled @selected(! old('agent_id', $ticket->agent_id))>Izaberite agenta…</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected(old('agent_id', $ticket->agent_id) == $agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </x-select-input>
                            <x-primary-button class="shrink-0">Dodeli</x-primary-button>
                        </div>
                        <x-input-error :messages="$errors->get('agent_id')" class="mt-2" />
                    </form>
                @endcan

                {{-- UC3: dodeljeni agent (ili admin) označava tiket kao rešen --}}
                @can('resolve', $ticket)
                    <form method="POST" action="{{ route('tickets.resolve', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-primary-button class="w-full">Označi kao rešen</x-primary-button>
                    </form>
                @endcan

                {{-- Agent ne može da reši tiket: vraća ga u "Nedodeljeni" da ga preuzme drugi agent --}}
                @can('release', $ticket)
                    <details class="group rounded-md border border-gray-200 px-4 py-3" @if ($errors->has('reason')) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-gray-700 hover:text-gray-900">Ne mogu da rešim – vrati u Nedodeljene</summary>

                        <form method="POST" action="{{ route('tickets.release', $ticket) }}" class="mt-3"
                              onsubmit="return confirm('Vratiti tiket među nedodeljene? Biće uklonjen sa vaše liste.')">
                            @csrf
                            @method('PATCH')
                            <x-input-label for="release_reason" value="Razlog (vidljiv u komentarima)" />
                            <x-textarea-input id="release_reason" name="reason" class="mt-1.5 block w-full" required minlength="5" maxlength="1000" placeholder="Npr. potreban je deo koji nemamo, ili nije moja oblast…">{{ old('reason') }}</x-textarea-input>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                            <x-secondary-button type="submit" class="mt-2 w-full">Vrati u Nedodeljene</x-secondary-button>
                        </form>
                    </details>
                @endcan

                {{-- UC3: vlasnik potvrđuje rešenje ili vraća tiket u obradu --}}
                @can('close', $ticket)
                    <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3">
                        <p class="text-sm font-semibold text-green-800">Tehničar je označio kvar kao rešen.</p>
                        <p class="mt-0.5 text-sm text-green-700">Proverite da li sve radi i potvrdite rešenje.</p>
                    </div>

                    <form method="POST" action="{{ route('tickets.close', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-primary-button class="w-full">Potvrdi rešenje</x-primary-button>
                    </form>
                @endcan

                @can('reopen', $ticket)
                    <form method="POST" action="{{ route('tickets.reopen', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-input-label for="reason" value="Problem nije rešen?" />
                        <x-text-input id="reason" name="reason" type="text" class="mt-1.5 block w-full" :value="old('reason')" placeholder="Ukratko opišite šta i dalje ne radi…" required minlength="5" maxlength="1000" />
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        <x-secondary-button type="submit" class="mt-2 w-full">Nije rešeno – vrati u obradu</x-secondary-button>
                    </form>
                @endcan

                <div class="h-px bg-gray-200"></div>

                <h3 class="text-base font-semibold text-gray-900">Tok tiketa</h3>

                <ol class="space-y-2.5">
                    @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                        @php($reached = $loop->index <= $currentStep)
                        <li class="flex items-center gap-3">
                            <img src="{{ asset($reached ? 'images/icons/tacka-aktivna.svg' : 'images/icons/tacka.svg') }}" alt="" width="12" height="12" class="size-3 shrink-0">
                            <div class="leading-tight">
                                <p class="text-sm {{ $reached ? 'font-semibold text-gray-900' : 'font-medium text-gray-500' }}">{{ $loop->iteration }}. {{ $label }}</p>
                                <p class="text-xs text-gray-400">{{ $stepNote($loop->index) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </aside>
        </div>
    </div>
</x-app-layout>
