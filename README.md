# Helpdesk – prijava i praćenje kvarova

Školski projekat za predmet **Uvod u softversko inženjerstvo** (Filip Ješić, IT 32/21).

Veb aplikacija u kojoj korisnici prijavljuju kvarove (tikete), administrator ih dodeljuje agentima,
a agenti ih rešavaju. Tiket prolazi kroz stanja **Otvoren → U obradi → Rešen → Zatvoren**.

Uloge: **User** (prijavljuje kvar), **Agent** (rešava tikete), **Admin** (dodeljuje tikete, upravlja kategorijama i lokacijama).

## Tehnologije

| Alat | Verzija |
|---|---|
| PHP | 8.3 ili noviji (ekstenzije: pdo_sqlite ili pdo_mysql, mbstring, xml) |
| Composer | 2.x |
| Node.js / npm | 22.x (za Vite i Tailwind) |
| Laravel | 13 |
| Laravel Breeze | 2 (Blade) – autentifikacija |
| Laravel Blueprint | 2 – generisanje koda iz `draft.yaml` |
| Baza | SQLite (podrazumevano) ili MySQL 8 |
| Docker (opciono) | Docker Desktop sa Docker Compose v2 |

## Pokretanje sa Dockerom (preporučeno za razvoj)

Potreban je samo [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows, macOS uključujući Apple Silicon, Linux).
PHP, Composer, Node i MySQL nije potrebno instalirati.

```bash
git clone https://github.com/Cofaa/Ticketing-System-FilipJesic-IT3221.git
cd Ticketing-System-FilipJesic-IT3221
docker compose up -d
```

Prvo pokretanje traje nekoliko minuta. Kontejner `app` sam instalira Composer zavisnosti, pravi `.env`,
generiše ključ, pokreće migracije i unosi demo podatke (samo kada je baza prazna).
Napredak se prati sa `docker compose logs -f app`.

| Servis | Namena | Adresa |
|---|---|---|
| app | PHP 8.3, Laravel aplikacija | http://localhost:8000 |
| vite | Node 22, Vite dev server (CSS/JS, automatsko osvežavanje) | http://localhost:5173 |
| mysql | MySQL 8.4 baza `helpdesk` (korisnik/lozinka `helpdesk`) | localhost:3306 |

Česte komande:

```bash
docker compose exec app php artisan test            # testovi
docker compose exec app vendor/bin/pint --test      # provera stila
docker compose exec app php artisan migrate:fresh --seed   # baza od nule
docker compose exec app composer require <paket>    # nova zavisnost
docker compose stop                                 # zaustavljanje
docker compose down -v                              # brisanje kontejnera i baze
```

U Dockeru aplikacija koristi MySQL (podešeno u `compose.yaml`), a testovi uvek koriste SQLite u memoriji,
pa ne diraju razvojnu bazu. Ako je port zauzet, može se promeniti, npr. `APP_PORT=8080 docker compose up -d`.

## Pokretanje bez Dockera

### Preuzimanje i instalacija

```bash
git clone https://github.com/Cofaa/Ticketing-System-FilipJesic-IT3221.git
cd Ticketing-System-FilipJesic-IT3221

composer install
npm install
```

### Konfiguracija (.env)

```bash
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Podrazumevano se koristi **SQLite** – potrebno je samo napraviti prazan fajl baze:

```bash
touch database/database.sqlite   # Windows: type nul > database\database.sqlite
```

Za **MySQL** u `.env` izmeniti:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=
```

i prethodno napraviti bazu `helpdesk`.

### Baza i inicijalni podaci

```bash
php artisan migrate --seed
```

Za ponovno pravljenje baze od nule: `php artisan migrate:fresh --seed`.

### Frontend resursi

```bash
npm run build      # jednokratni build
# ili tokom razvoja:
npm run dev
```

### Pokretanje i zaustavljanje

```bash
php artisan serve
```

Aplikacija je dostupna na http://localhost:8000. Zaustavlja se sa `Ctrl+C` u terminalu.

## Demo korisnici

Lozinka za sve naloge je `password`.

| Uloga | Email |
|---|---|
| Admin | admin@helpdesk.test |
| Agent | agent@helpdesk.test |
| User | user@helpdesk.test |

## REST API

> U izradi: API se generiše iz `draft.yaml` pomoću Blueprinta.

Resurs `tickets` je dostupan na `/api/tickets` (JSON).

| Metoda | Ruta | Opis |
|---|---|---|
| GET | /api/tickets | lista svih tiketa |
| POST | /api/tickets | novi tiket |
| GET | /api/tickets/{id} | jedan tiket |
| PUT/PATCH | /api/tickets/{id} | izmena tiketa |
| DELETE | /api/tickets/{id} | brisanje tiketa |

Primer: `curl -H "Accept: application/json" http://localhost:8000/api/tickets`

## Blueprint

Specifikacija modela i kontrolera je u [`draft.yaml`](draft.yaml) (u izradi). Kod se generiše komandom:

```bash
php artisan blueprint:build
```

## Testovi

```bash
php artisan test                                   # svi testovi
php artisan test --filter=ProfileTest              # jedna klasa
php artisan test --filter=test_profile_page_is_displayed   # jedan test
vendor/bin/pint --test                             # provera stila koda
```

Testovi koriste SQLite bazu u memoriji (podešeno u `phpunit.xml`), pa ne diraju lokalnu bazu.
Pre prvog pokretanja testova potrebno je uraditi `npm run build`.

## Kontinuirana integracija

GitHub Actions workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) se pokreće na svaki push
(na svim granama) i na svaki pull request. Ima dva posla: proveru stila sa `pint --test` i pokretanje testova.
Ako bilo koji ne prođe, workflow je neuspešan.
