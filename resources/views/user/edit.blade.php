<x-app-layout>
    <x-slot name="title">Izmena korisnika</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Izmena korisnika</h2>
        <p class="mt-0.5 text-sm text-gray-600">{{ $user->name }} · {{ $user->email }}</p>
    </x-slot>

    <div class="px-4 sm:px-0 py-6">
        <form method="POST" action="{{ route('users.update', $user) }}"
              class="max-w-3xl mx-auto bg-white rounded-lg shadow px-8 py-7 flex flex-col gap-[18px]">
            @csrf
            {{--
                HTML forma zna samo GET i POST. @method('PUT') dodaje skriveno
                polje _method=PUT; Laravel ga čita i zahtev tretira kao PUT,
                pa ga ruta users.update (Route::resource) prihvata.
            --}}
            @method('PUT')

            @include('user._form', ['user' => $user])

            <div class="h-px bg-gray-200"></div>

            <div class="flex items-center gap-3">
                <p class="flex-1 text-[13px] text-gray-500">* obavezna polja</p>
                <x-secondary-button :href="route('users.index')">Otkaži</x-secondary-button>
                <x-primary-button>Sačuvaj izmene</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
