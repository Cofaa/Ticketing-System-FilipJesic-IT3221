{{--
    Zajednička polja za create i edit. $user je null kod kreiranja.
    old() vraća unos posle neuspele validacije, @error prikazuje grešku
    polja (detaljnije u category/_form). Lozinka se namerno NE vraća kroz
    old(): Laravel ne flešuje polja password i password_confirmation u sesiju.
--}}
@php
    $isSelf = $user && $user->is(auth()->user());
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="name" value="Ime i prezime *" />
        <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user?->name)" required autofocus maxlength="255" />
        @error('name')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <x-input-label for="email" value="Email *" />
        <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user?->email)" required maxlength="255" autocomplete="off" />
        @error('email')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="sm:w-1/2 sm:pe-2">
    <x-input-label for="role" value="Uloga *" />
    @if ($isSelf)
        {{-- Onemogućen select se ne šalje, pa trenutnu ulogu šaljemo skrivenim poljem.
             Server ionako odbija promenu sopstvene uloge (UserUpdateRequest::after). --}}
        <input type="hidden" name="role" value="{{ $user->role }}">
    @endif
    <x-select-input id="role" :name="$isSelf ? null : 'role'" class="mt-1.5 block w-full" :disabled="$isSelf" required>
        @foreach (\App\Models\User::ROLES as $value => $label)
            <option value="{{ $value }}" @selected(old('role', $user?->role ?? \App\Models\User::ROLE_USER) === $value)>{{ $label }}</option>
        @endforeach
    </x-select-input>
    @if ($isSelf)
        <p class="mt-1.5 text-xs text-gray-500">Ne možete promeniti sopstvenu ulogu.</p>
    @endif
    @error('role')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="h-px bg-gray-200"></div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="password" :value="$user ? 'Nova lozinka' : 'Lozinka *'" />
        <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full" :required="! $user" autocomplete="new-password" />
        @if ($user)
            <p class="mt-1.5 text-xs text-gray-500">Ostavite prazno da lozinka ostane ista.</p>
        @endif
        @error('password')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <x-input-label for="password_confirmation" :value="$user ? 'Potvrda nove lozinke' : 'Potvrda lozinke *'" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1.5 block w-full" :required="! $user" autocomplete="new-password" />
    </div>
</div>
