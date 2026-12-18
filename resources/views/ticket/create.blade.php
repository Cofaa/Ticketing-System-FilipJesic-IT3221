<x-app-layout>
    <x-slot name="title">Prijavi kvar</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Prijavi kvar</h2>
        <p class="mt-0.5 text-sm text-gray-600">Opišite problem što preciznije kako bi ga tehničar brže rešio.</p>
    </x-slot>

    <div class="px-4 sm:px-0 py-6">
        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data"
              class="max-w-3xl mx-auto bg-white rounded-lg shadow px-8 py-7 flex flex-col gap-[18px]">
            @csrf

            {{-- Agent otvara tiket u ime korisnika (npr. prijava telefonom).
                 Ovo je samo pomoć u formi: pravo pravilo je u TicketStoreRequest. --}}
            @if (auth()->user()->isAgent())
                <div class="rounded-md border border-indigo-100 bg-indigo-50/60 px-4 py-3.5">
                    <x-input-label for="user_id" value="Korisnik koji prijavljuje kvar *" />
                    <x-select-input id="user_id" name="user_id" class="mt-1.5 block w-full" required autofocus>
                        <option value="" disabled @selected(! old('user_id'))>Izaberite korisnika…</option>
                        @foreach ($reporters as $reporter)
                            <option value="{{ $reporter->id }}" @selected(old('user_id') == $reporter->id)>{{ $reporter->name }} – {{ $reporter->email }}</option>
                        @endforeach
                    </x-select-input>
                    <p class="mt-1.5 text-xs text-gray-600">Tiket se otvara u ime ovog korisnika i odmah se dodeljuje vama.</p>
                    <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="title" value="Naslov *" />
                <x-text-input id="title" name="title" type="text" class="mt-1.5 block w-full" :value="old('title')" required :autofocus="! auth()->user()->isAgent()" maxlength="255" />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="category_id" value="Kategorija *" />
                    <x-select-input id="category_id" name="category_id" class="mt-1.5 block w-full" required>
                        <option value="" disabled @selected(! old('category_id'))>Izaberite…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="location_id" value="Lokacija *" />
                    <x-select-input id="location_id" name="location_id" class="mt-1.5 block w-full" required>
                        <option value="" disabled @selected(! old('location_id'))>Izaberite…</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->label }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="priority" value="Prioritet *" />
                    <x-select-input id="priority" name="priority" class="mt-1.5 block w-full" required>
                        @foreach (\App\Models\Ticket::PRIORITIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('priority')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="description" value="Opis problema *" />
                <x-textarea-input id="description" name="description" class="mt-1.5 block w-full" required>{{ old('description') }}</x-textarea-input>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            {{-- Prilog: zona u koju se fajl prevlači ili se bira klikom --}}
            <div x-data="{ fileName: '', dragging: false }">
                <x-input-label for="attachment" value="Prilog (opciono)" />
                <label for="attachment"
                       class="mt-1.5 flex flex-wrap items-center justify-center gap-2.5 py-[18px] px-4 rounded-md border border-dashed cursor-pointer transition"
                       :class="dragging ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300 bg-gray-50'"
                       @dragover.prevent="dragging = true"
                       @dragleave.prevent="dragging = false"
                       @drop.prevent="dragging = false; $refs.file.files = $event.dataTransfer.files; fileName = $refs.file.files[0]?.name ?? ''">
                    <img src="{{ asset('images/icons/prilog.svg') }}" alt="" width="20" height="20" class="size-5">
                    <template x-if="! fileName">
                        <span class="text-sm text-gray-600">
                            Prevucite fotografiju ovde ili
                            <span class="font-medium text-indigo-600 underline">izaberite fajl</span>
                            <span class="ms-1.5 text-[13px] text-gray-400">(JPG, PNG, PDF do 5 MB)</span>
                        </span>
                    </template>
                    <template x-if="fileName">
                        <span class="text-sm text-gray-700">
                            <span class="font-medium" x-text="fileName"></span>
                            <span class="ms-1.5 font-medium text-indigo-600 underline">promeni</span>
                        </span>
                    </template>
                </label>
                <input id="attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only"
                       x-ref="file" @change="fileName = $event.target.files[0]?.name ?? ''">
                <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
            </div>

            <div class="h-px bg-gray-200"></div>

            <div class="flex items-center gap-3">
                <p class="flex-1 text-[13px] text-gray-500">* obavezna polja</p>
                <x-secondary-button :href="route('tickets.index')">Otkaži</x-secondary-button>
                <x-primary-button>Pošalji prijavu</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
