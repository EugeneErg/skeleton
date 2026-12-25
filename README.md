# eugene-erg/skeleton

A new application on [eugene-erg/framework](https://github.com/EugeneErg/framework): a site, a console, and one small module with everything a module may have.

```bash
composer create-project eugene-erg/skeleton shop
cd shop
docker compose up -d --wait     # PostgreSQL; or name your own database in .env
php console migrate
composer serve                  # http://127.0.0.1:8000/health answers 204
```

PHP 8.3+ with `pdo_pgsql`, or `pdo_mysql` for MySQL 8.0: the code is the same for both.

## What is where

| | |
|---|---|
| `app.php` | the list of the modules, the only place where the application is put together |
| `src/Site` | what is of the whole site: how the input is checked, `/health` |
| `src/SignIn` | signing in by a code, see [below](#signing-in) |
| `src/Tasks` | the example, see below |
| `public/index.php`, `console` | the two entries; there is nothing to change in them |
| `front` | a page that uses all this, see [below](#the-front) |
| `.env` | the settings of this computer. On a server give real variables: they win |
| `sync.schema.json` | what the front may ask for; `php console sync:schema` writes it |

## The example

`src/Tasks` is a list of things to do, everyone has his own. It shows what a module may give:

| | |
|---|---|
| `TasksModule.php` | what the module consists of |
| `Sync/` | data and commands for the front, by [sync](https://github.com/EugeneErg/sync) |
| `Tasks.php`, `TasksInDatabase.php` | a contract, and the class that stands for it |
| `Migrations/` | its table |
| `ForgetTasks.php` | a command of the console, `php console tasks:forget --days=7` |
| `ForgetOldTasks.php` | the same in the background, every night. `php console jobs:work` does the jobs |

**To remove it**:

1. delete `front`, `src/Tasks`, `tests/Tasks`, its two lines in `app.php`, `DELETE FROM tasks` in `tests/ApplicationCase.php`, and the job `front` in `.github/workflows/ci.yml`;
2. run `php console sync:schema --accept`.

## The front

`front` is a list of the tasks in one page: TypeScript, no framework, the data by [`@eugene-erg/sync`](https://github.com/EugeneErg/sync-js). With `composer serve` running:

```bash
cd front
npm install
npm run dev         # http://localhost:5173
```

Sign in with any address: the code is in the terminal of `composer serve`. Then stop the server, add a task and reload the page: the list is here, and the task waits in it. Start the server again, and it is sent.

| | |
|---|---|
| `src/client.ts` | the connection to the server, and what is shown before it has answered |
| `src/tasks.ts`, `src/sign-in.ts` | the list, and the two forms |
| `src/entrance.ts` | who has signed in on this device |
| `src/main.ts` | puts them together, and signs out |
| `src/server.ts` | what the server has, made of `sync.schema.json` by `npm run server`; do it after `php console sync:schema` |

`npm run build` makes `dist`, plain files. The simplest is to give them, `/sync/`, `/sign-in` and `/sign-out` by one site; for two of them name the first in `CORS_ORIGINS`, and the second as `url` in `src/client.ts`. The back knows nothing of this folder: put another front there, or none.

## Signing in

A code is sent to an address, and whoever enters it is let in; a new address is a new user. There is no password, and no table of users: only who owns which address, kept by the framework. When you need names, make a table of yours, and a row in `src/SignIn/LetIn.php`.

| | |
|---|---|
| `POST /sign-in/code` | sends a code to `email`, answers by its `id` |
| `POST /sign-in` | takes the `id` and the `code`, answers by the `user` and his `token` |
| `POST /sign-out` | ends the session of the token |

The front sends the token as `Authorization: Bearer …`. A token in `localStorage` is read by any script of the page, so let no strange ones in; [a cookie](https://eugeneerg.github.io/docs/framework/sign-in#a-header-or-a-cookie) is not. The other ways to sign in, by Google or a password, end in the same place: [Signing in](https://eugeneerg.github.io/docs/framework/sign-in).

## Before it is a real site

**`CODES_BY=log` writes the codes to the log**, so that you need no mail while you make the site. On a real one say `CODES_BY=mail`: that is `mail()` of PHP, in `src/SignIn/CodesByMail.php`. Put a service of letters there, when you have one.

On the server:

- `composer install --no-dev --optimize-autoloader`, then `php console check --settings` and `php console migrate`;
- the web server gives `public/` and sends the rest to `public/index.php`;
- `php console jobs:work` runs all the time under systemd or supervisor, or `php console jobs:work --once --seconds=50` every minute by cron;
- `php console sync:forget` and `php console sign-in:forget` every day.

## The checks

```bash
composer check   # the wiring, the schema for the front, the style, PHPStan, the tests
```

The tests take the whole application with a real database, `app_test`, and empty it. `compose.yaml` makes it; another one is named by `DATABASE_DSN`, and its name must end with `_test`.
