# Helpdesk – prijava i praćenje kvarova

Web aplikacija u kojoj studenti i zaposleni prijavljuju kvarove na fakultetu (računari, mreža, projektori, štampači, softver…), a tehničari ih preuzimaju i rešavaju. Napravljena je u Laravel 13 (Blade, Tailwind, Alpine.js) i ima i REST API zaštićen tokenom (Laravel Sanctum).

## Sadržaj

- [Uloge](#uloge)
- [Stanja tiketa](#stanja-tiketa)
- [Potrebni alati](#potrebni-alati)
- [Instalacija i pokretanje](#instalacija-i-pokretanje)
- [Demo korisnici](#demo-korisnici)
- [REST API](#rest-api)
- [Testovi](#testovi)
- [Blueprint](#blueprint)
- [CI](#ci)
- [Struktura projekta](#struktura-projekta)
- [Licenca](#licenca)

## Uloge

Samostalne registracije nema: naloge otvara administrator, na stranici **Korisnici**.

| Uloga | Šta radi |
|---|---|
| **User** (korisnik) | Prijavljuje kvar, uz opcioni prilog (JPG, PNG, PDF do 5 MB). Vidi samo svoje tikete i komentariše ih. Menja tiket dok ga niko nije preuzeo. Kada agent označi tiket kao rešen, korisnik potvrđuje rešenje (zatvara tiket) ili ga uz razlog vraća u obradu. |
| **Agent** (tehničar) | Vidi sve tikete. Sa kartice **Nedodeljeni** preuzima otvorene tikete, a na kartici **Moji tiketi** su tiketi koje trenutno rešava. Označava tiket kao rešen ili ga, ako ne može da ga reši, uz razlog vraća u Nedodeljene, da ga preuzme drugi agent. Može da otvori tiket **u ime korisnika** (npr. kada je korisnik javio kvar telefonom); takav tiket se odmah dodeljuje tom agentu. |
| **Admin** | Sve što i agent, i pored toga: dodeljuje tiket bilo kom agentu, briše tikete i upravlja kategorijama, lokacijama i korisnicima. Ne može da obriše sopstveni nalog niti da sebi promeni ulogu. Kategorija, lokacija ili korisnik koji imaju tikete ne mogu da se obrišu. |

## Stanja tiketa

```
          preuzimanje / dodela          agent rešio           korisnik potvrdio
  Otvoren ───────────────────► U obradi ───────────► Rešen ──────────────────► Zatvoren
     ▲                           │   ▲                 │
     └─── agent vratio ──────────┘   └── nije rešeno ──┘
          u Nedodeljene                  (korisnik)
```

| Iz | U | Ko i kada |
|---|---|---|
| `open` (Otvoren) | `in_progress` (U obradi) | agent preuzme tiket ili ga admin dodeli agentu |
| `in_progress` | `resolved` (Rešen) | dodeljeni agent ili admin |
| `in_progress` | `open` | dodeljeni agent ili admin vraća tiket u Nedodeljene (uz razlog) |
| `resolved` | `closed` (Zatvoren) | korisnik koji je prijavio kvar potvrđuje rešenje |
| `resolved` | `in_progress` | korisnik javlja da problem nije rešen (uz razlog) |
| `closed` | – | zatvoren tiket je konačan |

Dozvoljeni prelazi su na jednom mestu, u `Ticket::TRANSITIONS` (`app/Models/Ticket.php`), a ko sme da ih izvrši određuje `app/Policies/TicketPolicy.php`.

## Potrebni alati

| Alat | Verzija | Napomena |
|---|---|---|
| PHP | 8.3 ili novija | ekstenzije: `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml` i `pdo_sqlite` (ili `pdo_mysql` za MySQL) |
| Composer | 2.x | upravlja PHP paketima |
| Node.js | 22 ili novija (sa npm-om) | potreban za build CSS-a i JavaScript-a |
| Baza | SQLite (podrazumevano) ili MySQL 8 | za SQLite ne treba ništa instalirati, baza je jedan fajl |
| Git | bilo koja novija verzija | za preuzimanje koda |

Proverite verzije ovim komandama; svaka ispisuje verziju alata:

```bash
php -v
composer -V
node -v
```

Ekstenzije koje PHP ima ispisuje `php -m`.

Na macOS-u i Windows-u najlakše je instalirati [Laravel Herd](https://herd.laravel.com), koji sadrži PHP, Composer i Node.

## Instalacija i pokretanje

### 1. Preuzimanje koda

```bash
git clone https://github.com/Cofaa/Ticketing-System-FilipJesic-IT3221.git
cd Ticketing-System-FilipJesic-IT3221
```

`git clone` preuzima ceo repozitorijum u novi folder, a `cd` ulazi u njega. Sve sledeće komande pokrećete iz tog foldera.

### 2. Instalacija zavisnosti

```bash
composer install
npm install
```

`composer install` instalira PHP pakete (Laravel, Sanctum, alate za testove) u folder `vendor/`, tačno u verzijama iz `composer.lock`. `npm install` instalira frontend pakete (Vite, Tailwind, Alpine.js) u folder `node_modules/`.

### 3. Konfiguracija (`.env`)

```bash
cp .env.example .env
php artisan key:generate
```

`cp` pravi lokalni konfiguracioni fajl `.env` od šablona; na Windows-u (cmd) umesto toga koristite `copy .env.example .env`. `php artisan key:generate` upisuje u `.env` slučajan ključ (`APP_KEY`) kojim aplikacija šifruje sesije i kolačiće.

Fajl `.env` se ne commit-uje, jer svako ima svoja podešavanja.

**SQLite (podrazumevano).** U `.env.example` je već `DB_CONNECTION=sqlite`, pa ne treba ništa menjati. Baza je fajl `database/database.sqlite`, koji pravi komanda za migracije.

**MySQL (opciono).** Napravite praznu bazu (npr. `helpdesk`) i u `.env` zamenite red `DB_CONNECTION=sqlite` ovim:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=vasa_lozinka
```

Ako ste `.env` menjali dok aplikacija radi, pokrenite `php artisan config:clear`. Ta komanda briše keširanu konfiguraciju, pa se nova podešavanja učitavaju odmah.

### 4. Baza i demo podaci

```bash
php artisan migrate --seed
```

Pravi sve tabele i puni ih demo podacima: korisnicima, kategorijama, lokacijama, tiketima i komentarima. Kod SQLite-a komanda prvo pita da li da napravi fajl `database/database.sqlite`; odgovorite `yes`.

```bash
php artisan migrate:fresh --seed
```

Briše **sve** tabele i pravi ih ponovo sa svežim demo podacima. Korisno je kada želite da vratite bazu u početno stanje.

### 5. Frontend

```bash
npm run build
```

Pravi CSS i JavaScript za produkciju u folderu `public/build`. Potrebno je jednom posle instalacije i posle svake izmene stilova ili šablona. Bez ovoga stranice javljaju grešku „Vite manifest not found”.

```bash
npm run dev
```

Pokreće Vite u režimu razvoja: izmene u Blade šablonima i CSS-u se odmah vide u browseru, bez ponovnog `build`-a. Radi dok ga ne zaustavite sa **Ctrl+C**.

### 6. Pokretanje i zaustavljanje

```bash
php artisan serve
```

Pokreće ugrađeni PHP server. Aplikacija je dostupna na adresi **http://127.0.0.1:8000**, gde vas dočekuje stranica za prijavu. Server zaustavljate sa **Ctrl+C** u istom terminalu.

**Laravel Herd:** ako je projekat u Herd folderu (npr. `~/Herd`), Herd ga sam servira na adresi `http://<ime-foldera>.test`, npr. `http://ticketing-system-filipjesic-it3221.test`, pa `php artisan serve` nije potreban. U tom slučaju u `.env` postavite `APP_URL` na tu adresu.

### Kratko: sve komande redom

```bash
git clone https://github.com/Cofaa/Ticketing-System-FilipJesic-IT3221.git
cd Ticketing-System-FilipJesic-IT3221
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Demo korisnici

Napravljeni su komandom `php artisan migrate --seed`.

| Uloga | Email | Lozinka |
|---|---|---|
| Admin | `admin@helpdesk.test` | `password` |
| Agent | `agent@helpdesk.test` | `password` |
| User | `user@helpdesk.test` | `password` |

Seeder pravi i još nekoliko nasumičnih korisnika i agenata (sa lozinkom `password`), da lista ne bi bila prazna.

## REST API

Sve rute počinju sa `/api`. Osim `login`, sve traže token u zaglavlju `Authorization: Bearer <token>`. Uz svaki zahtev pošaljite i `Accept: application/json`; bez njega Laravel greške vraća kao HTML ili preusmerenje umesto kao JSON.

| Metoda | Ruta | Opis | Ko sme |
|---|---|---|---|
| `POST` | `/api/login` | prima `email` i `password` (i opciono `device_name`), vraća token; pogrešni podaci daju 422 | svi (najviše 6 pokušaja u minuti) |
| `POST` | `/api/logout` | briše token kojim je poslat zahtev | prijavljeni |
| `GET` | `/api/tickets` | lista tiketa | korisnik vidi svoje, agent i admin sve |
| `POST` | `/api/tickets` | novi tiket (`title`, `description`, `priority`, `category_id`, `location_id`); vraća 201 | svi prijavljeni; prijavilac je vlasnik tokena, status je `open` |
| `GET` | `/api/tickets/{id}` | jedan tiket, sa komentarima | vlasnik, agent, admin |
| `PUT`/`PATCH` | `/api/tickets/{id}` | izmena naslova, opisa, prioriteta, kategorije, lokacije | admin; vlasnik dok je tiket otvoren |
| `DELETE` | `/api/tickets/{id}` | brisanje; vraća 204 | admin |

Status se preko API-ja ne menja: on se menja samo kroz akcije u web aplikaciji (preuzimanje, rešavanje, zatvaranje…), koje proveravaju dijagram stanja. Polja `user_id`, `status` i `agent_id` iz zahteva se ignorišu.

Odgovor sadrži i čitljive nazive, ne samo id-jeve: `category.name`, `location.label`, `reporter.name`, `agent.name`, `number` (npr. `HD-015`), `status_label`, `priority_label`.

### Primeri (curl)

U primerima je adresa `php artisan serve` servera; za Herd zamenite `BASE` adresom `.test` sajta.

```bash
BASE=http://127.0.0.1:8000
```

Postavlja promenljivu sa adresom aplikacije, da je ne bi trebalo kucati u svakoj komandi.

**Login.** Šalje email i lozinku i vraća JSON sa tokenom:

```bash
curl -X POST $BASE/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"user@helpdesk.test","password":"password","device_name":"curl"}'
```

Odgovor: `{"token":"1|abc…","token_type":"Bearer","user":{…}}`. Token sačuvajte u promenljivu; ova komanda to radi:

```bash
TOKEN="1|abc..."
```

**Lista tiketa.** Vraća tikete koje prijavljeni korisnik sme da vidi:

```bash
curl $BASE/api/tickets \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

**Kreiranje tiketa.** Pravi novi tiket i vraća ga sa statusom 201:

```bash
curl -X POST $BASE/api/tickets \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"Ne radi projektor","description":"Nema slike u sali 2.","priority":"high","category_id":1,"location_id":1}'
```

Dozvoljeni prioriteti su `low`, `medium` i `high`.

**Brisanje tiketa.** Briše tiket i vraća 204 bez sadržaja. Sme samo admin, pa se prvo prijavite kao `admin@helpdesk.test` i koristite taj token; ostali dobijaju 403:

```bash
curl -X DELETE $BASE/api/tickets/5 \
  -H "Accept: application/json" -H "Authorization: Bearer $ADMIN_TOKEN"
```

**Odjava.** Poništava token, posle čega isti token dobija 401:

```bash
curl -X POST $BASE/api/logout \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

## Testovi

Testovi koriste posebnu SQLite bazu u memoriji (podešeno u `phpunit.xml`), pa ne diraju vaše podatke. Pre prvog pokretanja potreban je `npm run build`, jer testovi renderuju stranice.

```bash
php artisan test
```

Pokreće sve testove (unit i feature).

```bash
php artisan test tests/Feature/Http/Controllers/UserControllerTest.php
```

Pokreće samo testove iz jednog fajla.

```bash
php artisan test --filter=admin_cannot_delete_self
```

Pokreće samo testove čije ime sadrži dati tekst. Može i `--filter=UserControllerTest` za celu klasu.

```bash
vendor/bin/pint --test
```

Proverava stil koda (Laravel Pint) bez menjanja fajlova. Bez `--test` Pint sam ispravlja stil.

**Unit testovi** su u `tests/Unit`. Rade bez baze; test pada ako se pokrene ijedan SQL upit.
- `TicketTransitionTest`: dijagram stanja (`Ticket::TRANSITIONS`, `canTransitionTo()`), tj. svi dozvoljeni i zabranjeni prelazi.
- `TicketPolicyTest`: ko sme šta sa tiketom (preuzimanje, rešavanje, vraćanje, zatvaranje, izmena, brisanje).

**Feature testovi** su u `tests/Feature`. Šalju HTTP zahteve aplikaciji, sa praznom bazom za svaki test.
- `Http/Controllers/TicketControllerTest`:
  - lista i kartice po ulozi, pretraga i filteri;
  - kreiranje (i u ime korisnika), prilozi, izmena (forma ne prima status, prijavioca ni agenta);
  - preuzimanje, dodela, rešavanje, zatvaranje, vraćanje u obradu i u Nedodeljene;
  - prava pristupa.
- `Http/Controllers/Api/TicketControllerTest`: REST API (401 bez tokena, login, logout, pravila pristupa, 201 i 204).
- `CategoryControllerTest`, `LocationControllerTest`, `UserControllerTest`: šifarnici i korisnici (samo admin, validacija, zabrana brisanja zapisa koji imaju tikete).
- `CommentControllerTest`: komentari.
- `Database/DemoDataTest`: posle `migrate --seed` demo nalozi imaju tikete (i preko API-ja).
- `HomeAndRegistrationTest`: početna strana i to da registracija ne postoji.
- `Auth/*`, `ProfileTest`: prijava, lozinka, profil (Laravel Breeze).

## Blueprint

Osnovni kod (modeli, migracije, fabrike, kontroleri, form request klase, testovi) generisan je alatom [Laravel Blueprint](https://blueprint.laravelshift.com) iz specifikacije [`draft.yaml`](draft.yaml), a zatim ručno dorađen.

```bash
php artisan blueprint:build
```

Čita `draft.yaml` i generiše fajlove koje opisuje.

> **Pažnja:** ne pokrećite ovu komandu u postojećem projektu. Ona ponovo piše generisane fajlove (kontrolere, modele, rute, seedere, testove) i pravi duplirane migracije, pa bi ručne dorade bile izgubljene. `draft.yaml` služi kao dokumentacija početnog modela.

Ako je ipak pokrenete, ove dve komande vraćaju projekat u stanje iz git-a:

```bash
git restore .
git clean -f database/migrations
```

`git restore .` poništava izmene u svim praćenim fajlovima, a `git clean -f database/migrations` briše nove, nepraćene migracije koje je komanda napravila.

## CI

[`.github/workflows/ci.yml`](.github/workflows/ci.yml) se na GitHub Actions pokreće pri svakom push-u i pull request-u. Ima dva posla:

- **Pint:** PHP 8.3, `composer install`, `vendor/bin/pint --test` (provera stila koda).
- **Testovi:** PHP 8.3 i Node 22, `composer install`, `npm ci`, `npm run build`, pravljenje `.env` sa ključem i `php artisan test`.

Pre spajanja pull request-a oba posla treba da prođu (zeleni ✓ na GitHub-u).

## Struktura projekta

```
app/
  Http/Controllers/          web kontroleri (tiketi, komentari, kategorije, lokacije, korisnici)
  Http/Controllers/Api/      REST API (AuthController, TicketController)
  Http/Requests/             validacija formi (Form Request klase), i za API u Api/
  Http/Resources/Api/        JSON oblik tiketa i komentara u API-ju
  Models/                    Ticket (statusi, prelazi, scope-ovi), User (uloge), Category, Location, Comment
  Policies/                  TicketPolicy i CommentPolicy: ko sme šta
  Providers/AppServiceProvider.php   Gate "admin"
  Support/TicketTabs.php     kartice liste tiketa po ulozi
database/
  migrations/                šema baze
  factories/, seeders/       demo podaci
resources/views/
  ticket/, category/, location/, user/   ekrani aplikacije
  components/, layouts/, partials/       zajednički delovi (dugmad, polja, meni)
routes/
  web.php, auth.php          web rute
  api.php                    REST API rute
tests/
  Unit/                      dijagram stanja i politike
  Feature/                   HTTP testovi za web i API
draft.yaml                   Blueprint specifikacija
```

## Licenca

Projekat je objavljen pod [MIT licencom](LICENSE). © 2026 Filip Ješić
