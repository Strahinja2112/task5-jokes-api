# Task 5 – Jokes API

PHP aplikacija preuzima 10 šala o programiranju sa JokeAPI-ja najviše jednom u 5 minuta, čuva ih u MySQL bazi i prikazuje poslednjih 10. REST API omogućava pregled, unos, izmenu i brisanje sačuvanih šala.

## Podešavanje u XAMPP-u i phpMyAdmin-u

1. Pokrenite Apache i MySQL u XAMPP-u.
2. U phpMyAdmin-u otvorite **Import**, izaberite `database.sql` i pokrenite uvoz. Skripta kreira bazu `task5_jokes` i tabele `jokes` i `logs`.
3. U direktorijumu projekta pokrenite `composer install`.
4. Kopirajte `.env.example` u `.env` i podesite `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` i `DB_PASSWORD` prema svom MySQL nalogu. Za lokalni XAMPP bez lozinke primer koristi `root` i praznu lozinku. `.env` se ne šalje na GitHub.
5. Otvorite `http://localhost/test/index.php`. Projekat treba da bude u `htdocs/test`; ako je putanja drugačija, prilagodite URL. Apache mora imati uključen `mod_rewrite` i dozvoljen `.htaccess` (`AllowOverride All`) za rute `/api/jokes`.

Prva poseta stranici šalje zahtev JokeAPI-ju. Svaki pokušaj se beleži u `logs`, uključujući neuspešne. Pri neuspehu ostaju prethodno sačuvane šale. REST API radi samo sa lokalnom bazom.

## REST API

| Metoda | Ruta | Namena |
| --- | --- | --- |
| GET | `/api/jokes` | Sve šale, najnovije prve |
| GET | `/api/jokes/{id}` | Jedna šala |
| POST | `/api/jokes` | Nova šala |
| PUT | `/api/jokes/{id}` | Zamena šale |
| PATCH | `/api/jokes/{id}` | Izmena poslatih polja |
| DELETE | `/api/jokes/{id}` | Brisanje šale |

POST, PUT i PATCH primaju JSON objekat uz `Content-Type: application/json`. Primer za `single`: `{"type":"single","joke":"Programer broji od nule."}`. Primer za `twopart`: `{"type":"twopart","setup":"Pitanje?","delivery":"Odgovor."}`. Neupotrebljena tekstualna polja čuvaju se kao `NULL`. Pri PATCH promeni tipa pošaljite i sva obavezna tekstualna polja novog tipa.

## Postman

Uvezite `Task5_Jokes_API.postman_collection.json`. Postavite kolekcijsku promenljivu `baseUrl` na osnovnu adresu bez završne kose crte, na primer `http://localhost/test`. Pokrenite celu kolekciju redom kroz **Collection Runner**. POST test automatski upisuje `data.id` u `jokeId`; sledeći zahtevi koriste `{{jokeId}}`. Kolekcija proverava statuse i JSON odgovore.

Lokalna provera validacije: `php tests/validation.php`.
