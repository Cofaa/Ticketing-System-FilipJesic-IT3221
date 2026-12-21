{{-- Izmena tiketa: vlasnik dok je tiket otvoren, ili admin (TicketPolicy::update).
     Status, prijavilac i agent se ne menjaju ovde, nego kroz akcije na detaljima tiketa. --}}
<x-app-layout>
    <x-slot name="title">Izmena {{ $ticket->number }}</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Izmena tiketa {{ $ticket->number }}</h2>
        <p class="mt-0.5 text-sm text-gray-600">Ispravite ili dopunite podatke o kvaru.</p>
    </x-slot>

    <div class="px-4 sm:px-0 py-6">
        <form method="POST" action="{{ route('tickets.update', $ticket) }}"
              class="max-w-3xl mx-auto bg-white rounded-lg shadow px-8 py-7 flex flex-col gap-[18px]">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="title" value="Naslov *" />
                <x-text-input id="title" name="title" type="text" class="mt-1.5 block w-full" :value="old('title', $ticket->title)" required autofocus maxlength="255" />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="category_id" value="Kategorija *" />
                    <x-select-input id="category_id" name="category_id" class="mt-1.5 block w-full" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $ticket->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="location_id" value="Lokacija *" />
                    <x-select-input id="location_id" name="location_id" class="mt-1.5 block w-full" required>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id', $ticket->location_id) == $location->id)>{{ $location->label }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="priority" value="Prioritet *" />
                    <x-select-input id="priority" name="priority" class="mt-1.5 block w-full" required>
                        @foreach (\App\Models\Ticket::PRIORITIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('priority', $ticket->priority) === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('priority')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="description" value="Opis problema *" />
                <x-textarea-input id="description" name="description" class="mt-1.5 block w-full" required>{{ old('description', $ticket->description) }}</x-textarea-input>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div class="h-px bg-gray-200"></div>

            <div class="flex items-center gap-3">
                <p class="flex-1 text-[13px] text-gray-500">* obavezna polja</p>
                <x-secondary-button :href="route('tickets.show', $ticket)">Otkaži</x-secondary-button>
                <x-primary-button>Sačuvaj izmene</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
