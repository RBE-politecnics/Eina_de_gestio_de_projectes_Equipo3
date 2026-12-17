# Kantum

Eina de gestió de projectes tipus Kanban feta amb Laravel. Permet crear projectes, afegir-hi membres amb rol (Administrador o Col·laborador) i gestionar tasques en un tauler amb tres estats: **Per fer**, **En progrés** i **Feta**.

Projecte intermodular 1 (DAW2, Politècnics Barcelona) · Equip 3.

## Funcionalitats

- Registre i inici de sessió.
- Dashboard amb els projectes de l'usuari i creació de projectes nous.
- Equip: afegir membres per correu, canviar-los el rol i treure'ls del projecte.
- Tauler Kanban amb drag & drop; una tasca en estat «Feta» queda bloquejada.
- Tipus de tasca, responsable, data de finalització i progrés.
- Calendari i analítiques del projecte.
- API (`/api`) que fa servir el JavaScript amb `fetch`.

## Tecnologies

Laravel 13 · PHP 8.5 · Blade · Bootstrap 5 · JavaScript (`fetch`) · SQL Server (SQLite per als tests) · Pest · Vite.

## Instal·lació

Cal tenir PHP, Composer i Node instal·lats.

```bash
git clone https://github.com/RBE-politecnics/Eina_de_gestio_de_projectes_Equipo3.git
cd Eina_de_gestio_de_projectes_Equipo3
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configureu la base de dades a `.env` (vegeu l'apartat següent) i després:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

L'aplicació queda a `http://127.0.0.1:8000`.

> **Important:** cal executar els seeders (`--seed`). Els rols (`Administrador`, `Col·laborador`) i els estats del tauler es creen allà; sense ells no es poden crear projectes.

## Base de dades

L'aplicació funciona amb **SQL Server**. A `.env`:

```
DB_CONNECTION=sqlsrv
DB_HOST=<servidor>
DB_PORT=1433
DB_DATABASE=<nom de la base de dades>
DB_USERNAME=<usuari>
DB_PASSWORD=<contrasenya>
```

Alternativa sense SQL Server (per provar en local): `DB_CONNECTION=sqlite` amb el fitxer `database/database.sqlite`.

### Script SQL

El fitxer [`database/kantum.sql`](database/kantum.sql) crea totes les taules i hi insereix les dades de prova amb `INSERT`. Es pot executar directament sobre una base de dades buida de SQL Server (per exemple amb Management Studio) en lloc d'usar `php artisan migrate --seed`.

### Model relacional

| Taula | Camps principals |
|---|---|
| `users` | id, email, password |
| `projects` | id, nom, color, descripcion |
| `rols` | id, nom |
| `estats` | id, nom, bloqueja |
| `tipus_tasca` | id, nom, color |
| `projecte__usuaris` | id, projecte_id → projects, users_id → users, rols_id → rols |
| `tasques` | id, projecte_id → projects, users_id → users, estats_id → estats, tipus_id → tipus_tasca, nom, data_finalitzacio, comentaris, progres, color |

Un usuari pot estar a molts projectes (taula `projecte__usuaris`, amb un rol per projecte). Un projecte té moltes tasques; cada tasca té un estat, un tipus i un responsable.

## Usuaris de prova

| Correu | Contrasenya | Rol |
|---|---|---|
| `superadmin@gmail.com` | `SuperAdmin` | Administrador dels projectes `melapela` i `nomelapela` |
| `Usuari de prova 1` | `password` | Sense projectes (només dades de prova) |
| `Usuari de prova 2` | `password` | Sense projectes (només dades de prova) |

Per provar com a col·laborador, registreu un compte nou i afegiu-lo a un projecte des de la pàgina **Equip**.

## Tests

```bash
php artisan test
```

Els tests fan servir SQLite en memòria, així que no toquen la base de dades real.

## Estructura

| Carpeta | Contingut |
|---|---|
| `app/Models` | Models Eloquent (`User`, `Projects`, `Tasques`, `Rols`, `Estats`…). Els permisos (`esMembre`, `esAdmin`) són a `User`. |
| `app/Http/Controllers` | Controladors de les pàgines i `Api/` per a l'API. |
| `resources/views` | Vistes Blade. |
| `public/js` | JavaScript del navegador (`fetch`, drag & drop). |
| `routes/web.php`, `routes/api.php` | Rutes de les pàgines i de l'API. |
| `database` | Migracions, seeders i `kantum.sql`. |
| `tests/Feature` | Tests amb Pest. |
