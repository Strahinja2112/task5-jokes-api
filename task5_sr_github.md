# Zadatak 5 – JokeAPI, PHP i REST API

Napraviti PHP aplikaciju koja preuzima šale o programiranju sa servisa JokeAPI, čuva ih u MySQL bazi i prikazuje na veb stranici. Napraviti i sopstveni REST API za pregled, unos, izmenu i brisanje šala iz baze i testirati ga u Postman-u.

## 1. Composer, Guzzle i baza podataka

- Koristiti Composer za upravljanje zavisnostima. Instalirati Guzzle komandom `composer require guzzlehttp/guzzle` i učitati `vendor/autoload.php`.
- Instalirati paket `vlucas/phpdotenv` komandom `composer require vlucas/phpdotenv`. Parametre za povezivanje sa MySQL bazom (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` i `DB_PASSWORD`) učitati iz `.env` fajla. Koristiti istu konfiguraciju baze u `index.php` i u REST API-ju.
- Koristiti PDO za rad sa bazom i pripremljene SQL upite za upite sa korisničkim parametrima.
- Kreirati tabele:
  - `jokes` (`id`, `type`, `joke`, `setup`, `delivery`, `created_at`)
  - `logs` (`id`, `url`, `date_time`)
- U tabeli `jokes`, `id` je lokalni primarni ključ sa automatskim povećavanjem. Za tip `single` popuniti `joke`, a za tip `twopart` popuniti `setup` i `delivery`. Polja koja se ne koriste postaviti na `NULL`.

## 2. Preuzimanje i prikaz šala

1. Pri otvaranju stranice `index.php` proveriti vreme poslednjeg zahteva u tabeli `logs`. Ako je tabela prazna ili je prošlo više od 5 minuta, poslati zahtev pomoću Guzzle-a na [JokeAPI – Programming](https://v2.jokeapi.dev/joke/Programming?amount=10).
2. Evidentirati URL i vreme svakog zahteva ka JokeAPI-ju, uključujući neuspele zahteve. Dekodirati JSON odgovor i upisati 10 dobijenih šala u tabelu `jokes` kada je odgovor uspešan. Ako zahtev ne uspe, prikazati poruku o grešci i zadržati prethodno sačuvane šale.
3. Prikazati do 10 poslednjih zapisa iz baze, od najnovijeg ka najstarijem prema lokalnom `id`. Ako je od poslednjeg zahteva prošlo 5 minuta ili manje, koristiti samo podatke iz baze.
4. Tokom testiranja interval može biti 1 minut. U verziji za predaju postaviti interval na 5 minuta.

[Dokumentacija za JokeAPI](https://v2.jokeapi.dev/)

## 3. Sopstveni REST API

Implementirati sledeće rute. Sve operacije koriste podatke iz MySQL baze preko PDO-a. Poziv servisu JokeAPI obavlja se pri otvaranju stranice `index.php` prema pravilima iz prethodnog odeljka.

| Zahtev | Operacija | Uspešan odgovor |
| --- | --- | --- |
| `GET /api/jokes` | Vraća sve sačuvane šale, od najnovije ka najstarijoj. | `200 OK` i JSON niz. Ako nema zapisa, vratiti `[]`. |
| `GET /api/jokes/{id}` | Vraća jednu šalu prema lokalnom ID-u. Primer je `GET /api/jokes/1`. | `200 OK` i JSON objekat šale. |
| `POST /api/jokes` | Dodaje novu šalu. Server dodeljuje `id` i `created_at`. | `201 Created`, zaglavlje `Location` sa URL-om nove šale i JSON sa poljima `message` i `data`. |
| `PUT /api/jokes/{id}` | Zamenjuje sadržaj postojeće šale. Poslati `type` i sva polja obavezna za taj tip. | `200 OK` i JSON sa poljima `message` i `data`. |
| `PATCH /api/jokes/{id}` | Menja samo poslata polja. Validirati ceo zapis nakon primene izmena i pre upisa u bazu. | `200 OK` i JSON sa poljima `message` i `data`. |
| `DELETE /api/jokes/{id}` | Briše postojeću šalu. | `200 OK` i JSON sa poljem `message`. |

U odgovorima na POST, PUT i PATCH, `data` sadrži sačuvani objekat šale, a `message` opis uspešne operacije.

### JSON zahtevi i validacija

- Za POST, PUT i PATCH poslati JSON objekat sa zaglavljem `Content-Type: application/json`. Dozvoljena polja su `type`, `joke`, `setup` i `delivery`. Pri izmenama sačuvati postojeće vrednosti `id` i `created_at`.
- Dozvoljeni tipovi su `single` i `twopart`. Za `single` obavezan je neprazan tekst u polju `joke`. Za `twopart` obavezni su neprazni tekstovi u poljima `setup` i `delivery`. Polja koja se ne koriste za izabrani tip u bazi postaviti na `NULL`, uključujući promenu tipa preko PUT ili PATCH.
- PATCH mora sadržati bar jedno dozvoljeno polje. Pri promeni tipa poslati i sva tekstualna polja koja su obavezna za novi tip.

### HTTP statusi i poruke

Svi odgovori REST API-ja imaju zaglavlje `Content-Type: application/json`. Status postaviti u HTTP odgovoru, a opis greške vratiti u JSON objektu, na primer `{"error":"Šala sa traženim ID-em ne postoji."}`.

| Status | Kada ga vratiti |
| --- | --- |
| `400 Bad Request` | ID nije pozitivan ceo broj, JSON je neispravan ili podaci ne prolaze validaciju. |
| `404 Not Found` | Traženi pozitivan ID ne postoji ili ruta ne postoji. |
| `405 Method Not Allowed` | Ruta postoji, ali HTTP metoda nije podržana. Dodati zaglavlje `Allow` sa podržanim metodama. |
| `415 Unsupported Media Type` | POST, PUT ili PATCH zahtev nema tip sadržaja `application/json`. |
| `500 Internal Server Error` | Neočekivana serverska greška. Vratiti opštu JSON poruku o grešci. |

**Opcionalno** – Dodati filter `type` na rutu za listu. Primer je `GET /api/jokes?type=single`. Dozvoljene vrednosti su `single` i `twopart`. Za ostale vrednosti vratiti `400 Bad Request` i JSON sa poljem `error`.

## 4. Postman kolekcija

Kreirati kolekciju **Task 5 – Jokes API**. Definisati promenljivu `baseUrl` sa osnovnom adresom aplikacije bez završne kose crte. Iz POST odgovora automatski sačuvati `data.id` u promenljivu `jokeId` i koristiti `{{jokeId}}` u zahtevima za izmenu i brisanje. Za svaki zahtev dodati automatske provere statusa i JSON odgovora.

| Redosled | Zahtev | Šta proveriti |
| --- | --- | --- |
| 1 | `GET /api/jokes` | `200` i JSON niz. |
| 2 | `POST /api/jokes` | `201`, poruka i kreirani zapis sa ID-em. |
| 3 | `GET /api/jokes/{{jokeId}}` | `200` i kreirani zapis. |
| 4 | `PUT /api/jokes/{{jokeId}}` | `200`, poruka i zamenjen sadržaj. |
| 5 | `PATCH /api/jokes/{{jokeId}}` | `200`, poruka i promena poslatog polja. Ostala polja pri testu izmene teksta zadržavaju prethodne vrednosti. |
| 6 | `DELETE /api/jokes/{{jokeId}}` | `200` i poruka o brisanju. |
| 7 | `GET /api/jokes/{{jokeId}}` | `404` i polje `error`. |
| 8 | `GET /api/jokes/0` i POST sa podacima koji ne prolaze validaciju | `400` i polje `error` za oba zahteva. |

Ako je dodat filter, testirati ga sa ispravnim i neispravnim `type` parametrom. Pokrenuti celu kolekciju u Postman-u i izvesti je kao `Task5_Jokes_API.postman_collection.json`.

## 5. Predaja preko GitHub-a i Moodle 2

Postaviti projekat u sopstveni GitHub repozitorijum i u odgovarajućem zadatku na platformi **Moodle 2** predati URL tog repozitorijuma. Ako je repozitorijum privatan, omogućiti nastavniku pristup pre predaje.

Repozitorijum treba da sadrži:

- PHP izvorni kod i SQL skriptu za kreiranje tabela.
- `composer.json` i `composer.lock`.
- `.env.example` sa primerima vrednosti za konfiguraciju baze.
- Izvezenu Postman kolekciju `Task5_Jokes_API.postman_collection.json`.
- `README.md` sa uputstvom za podešavanje baze, kopiranje `.env.example` u lokalni `.env`, instalaciju zavisnosti komandom `composer install`, pokretanje aplikacije i podešavanje promenljive `baseUrl` u Postman-u.

U `.gitignore` dodati `.env` i `vendor/`. Stvarne pristupne podatke čuvati u lokalnom `.env` fajlu.
