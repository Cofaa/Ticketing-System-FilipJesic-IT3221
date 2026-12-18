{{--
    Zajednička polja za create i edit. $location je null kod kreiranja.
    old('polje', podrazumevano) vraća vrednost koju je korisnik uneo pre
    neuspele validacije; @error('polje') prikazuje grešku za to polje
    (tekst je u $message). Detaljnije objašnjenje je u category/_form.
--}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="name" value="Naziv *" />
        <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $location?->name)" required autofocus maxlength="100" placeholder="npr. Računarska učionica 1" />
        @error('name')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <x-input-label for="building" value="Zgrada *" />
        <x-text-input id="building" name="building" type="text" class="mt-1.5 block w-full" :value="old('building', $location?->building)" required maxlength="100" placeholder="npr. Zgrada A" />
        @error('building')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="sm:w-1/2 sm:pe-2">
    <x-input-label for="floor" value="Sprat" />
    <x-text-input id="floor" name="floor" type="number" step="1" min="-10" max="200" class="mt-1.5 block w-full" :value="old('floor', $location?->floor)" placeholder="0 = prizemlje" />
    <p class="mt-1.5 text-xs text-gray-500">Opciono. Ceo broj, 0 je prizemlje, negativan broj je podrum.</p>
    @error('floor')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
