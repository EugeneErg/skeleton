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
| `src/Site` | what is of the whole site: who asks, how the input is checked, `/health` |
| `src/Tasks` | the example, see below |
| `public/index.php`, `console` | the two entries; there is nothing to change in them |
| `.env` | the settings of this computer. On a server give real variables: they win |
| `sync.schema.json` | what the front may ask for; `php console sync:schema` writes it |

## The example

`src/Tasks` is a list of things to do. It shows what a module may give:

| | |
|---|---|
| `TasksModule.php` | what the module consists of |
| `Sync/` | data and commands for the front, by [sync](https://github.com/EugeneErg/sync) |
| `Tasks.php`, `TasksInDatabase.php` | a contract, and the class that stands for it |
| `Migrations/` | its table |
| `ForgetTasks.php` | a command of the console, `php console tasks:forget --days=7` |
| `ForgetOldTasks.php` | the same in the background, every night. `php console jobs:work` does the jobs |

The front takes the data by [`@eugene-erg/sync`](https://github.com/EugeneErg/sync-js):

```ts
const tasks = sync.read('tasks', {}, { title: true, isDone: true });
sync.run('addTask', { id: sync.newId('task'), title: 'Write a module' });
```

**To remove it**:

1. delete `src/Tasks`, `tests/Tasks`, its two lines in `app.php`, and `DELETE FROM tasks` in `tests/ApplicationCase.php`;
2. run `php console sync:schema --accept`.

## Before it is a real site

**Anybody may do anything here**: `src/Site/Everybody.php` makes one user of all who come. For real users put `SignInModule` into `app.php`, remove that class with its two lines in `SiteModule`, and [write how they sign in](https://github.com/EugeneErg/framework#signing-in).

On the server:

- `composer install --no-dev --optimize-autoloader`, then `php console check --settings` and `php console migrate`;
- the web server gives `public/` and sends the rest to `public/index.php`;
- `php console jobs:work` runs all the time under systemd or supervisor, or `php console jobs:work --once --seconds=50` every minute by cron;
- `php console sync:forget` every day.

## The checks

```bash
composer check   # the wiring, the schema for the front, the style, PHPStan, the tests
```

The tests take the whole application with a real database, `app_test`, and empty it. `compose.yaml` makes it; another one is named by `DATABASE_DSN`, and its name must end with `_test`.
