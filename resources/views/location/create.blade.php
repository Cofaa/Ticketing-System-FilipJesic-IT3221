<x-app-layout>
    <x-slot name="title">Nova lokacija</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Nova lokacija</h2>
        <p class="mt-0.5 text-sm text-gray-600">Mesto na fakultetu na kome korisnici prijavljuju kvarove.</p>
    </x-slot>

    <div class="px-4 sm:px-0 py-6">
        <form method="POST" action="{{ route('locations.store') }}"
              class="max-w-3xl mx-auto bg-white rounded-lg shadow px-8 py-7 flex flex-col gap-[18px]">
            {{--
                @csrf ubacuje skriveno polje _token sa tajnim tokenom sesije.
                Laravel odbija (419) svaki POST/PUT/DELETE bez ispravnog tokena,
                pa tuđi sajt ne može da pošalje formu u ime prijavljenog admina
                (CSRF napad).
            --}}
            @csrf

            @include('location._form', ['location' => null])

            <div class="h-px bg-gray-200"></div>

            <div class="flex items-center gap-3">
                <p class="flex-1 text-[13px] text-gray-500">* obavezna polja</p>
                <x-secondary-button :href="route('locations.index')">Otkaži</x-secondary-button>
                <x-primary-button>Sačuvaj</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
