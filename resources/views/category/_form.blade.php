{{--
    Zajednička polja za create i edit. $category je null kod kreiranja.

    old('name', $category?->name):
      - posle neuspele validacije Laravel vraća korisnika na formu i pamti
        šta je uneo (flash u sesiji); old('name') vraća tu vrednost, pa
        korisnik ne mora sve da kuca ponovo;
      - drugi argument je podrazumevana vrednost kada "starog" unosa nema:
        kod izmene to je trenutni naziv iz baze, kod kreiranja prazno.

    @error('name') ... @enderror:
      - prikazuje sadržaj samo ako validacija za polje 'name' nije prošla;
      - unutar bloka $message je tekst greške (npr. "Polje naziv je obavezno.").
--}}
<div>
    <x-input-label for="name" value="Naziv *" />
    <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $category?->name)" required autofocus maxlength="100" />
    @error('name')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <x-input-label for="description" value="Opis" />
    <x-textarea-input id="description" name="description" class="mt-1.5 block w-full" maxlength="1000">{{ old('description', $category?->description) }}</x-textarea-input>
    @error('description')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
