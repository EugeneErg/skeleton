# eugene-erg/skeleton

A new application on [eugene-erg/framework](https://github.com/EugeneErg/framework): a site, a console, and one small module with everything a module may have.

```bash
composer create-project eugene-erg/skeleton shop
cd shop
docker compose up -d --wait     # PostgreSQL and Centrifugo; or name your own in .env
php console migrate
composer serve                  # http://127.0.0.1:8000/health answers {"status":"ok"}
```

PHP 8.3+ with `gd` and `pdo_pgsql`, or `pdo_mysql` for MySQL 8.0: the code is the same for both.

## What is where

| | |
|---|---|
| `app.php` | the list of the modules, the only place where the application is put together |
| `src/Site` | what is of the whole site: how the input is checked |
| `src/Live` | how those who look at the data learn that it has changed, see [below](#changes-at-once) |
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
| `Http/` | the photo of a task, an address of its own |
| `Migrations/` | its table, and a column that was added later |
| `ForgetTasks.php` | a command of the console, `php console tasks:forget --days=7` |
| `ForgetOldTasks.php` | the same in the background, every night. `php console jobs:work` does the jobs |
| `OldTasks.php` | what both of them do, and how the open pages hear of it |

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
| `src/photos.ts` | shows a photo that only its owner may see, and one that is not sent yet |
| `src/entrance.ts` | who has signed in on this device |
| `src/main.ts` | puts them together, and signs out |
| `src/server.ts` | what the server has, made of `sync.schema.json` by `npm run server`; do it after `php console sync:schema` |

`npm run build` makes `dist`, plain files. The simplest is to give them, `/sync/`, `/files`, `/photos`, `/sign-in` and `/sign-out` by one site; for two of them name the first in `CORS_ORIGINS`, and the second as `url` in `src/client.ts`. The back knows nothing of this folder: put another front there, or none.

## Changes at once

Open the page in two windows: what is done in one is seen in the other at once. A command names what it has changed, and the rest is done for you. Code that is not a command, such as a job, says it itself:

```php
$this->signals->changed(TasksTopic::of($owner));   // EugeneErg\Sync\Signals
```

It says only what has changed. Whoever has read that reads it again, by his own rights; the data is not in the signal. Say it after the transaction, not inside: inside one nobody is told, and the log explains why.

By what the signal goes is known in two places only: `src/Live` here, and `channel` in `front/src/client.ts`. Now it is [Centrifugo](https://centrifugal.dev), by [eugene-erg/sync-centrifugo](https://github.com/EugeneErg/sync-centrifugo). For one more way, such as pushes to a phone, write a `SignalSender` and name it in `LiveModule`: each signal goes by all of them.

When Centrifugo is down, nothing breaks: the log says so, and the pages ask by themselves every minute. To do without it, leave `CENTRIFUGO_URL` empty and remove `channel` from `client.ts`.

## Files

A task may have a photo. The front gives the command with it at once, without a connection too: the photo is on the screen, goes by pieces, and after a break goes on from where it was.

```php
#[File] public ?string $photo                                              // of the command: the id of a file that has come

$this->copies->canBeOf($new->photo);                                       // whether it is a photo, by its content
$this->uploads->keep($photo);                                              // it stays, if the transaction does
$this->uploads->drop($photo);                                              // goes with the task
return $this->files->give($request, $this->copies->of($photo, 400));       // to show it: a copy that fits into 400×400
```

A copy is made when it is asked for first. The file itself is given to nobody: a phone may write into it where the photo was taken.

`UploadsModule` in `app.php` takes them at `/files` into `UPLOADS_FOLDER`; how large they may be is said there: `new UploadsModule(new Limits(size: 10 * 1024 * 1024))`. What nobody has kept in a week `php console uploads:forget` removes.

## Signing in

A code is sent to an address, and whoever enters it is let in; a new address is a new user. There is no password, and no table of users: only who owns which address, kept by the framework. It is `SignInByCodeModule` in `app.php`. When you need names, make a table of yours and tell the module of it by a class of `Users`: [how](https://eugeneerg.github.io/docs/framework/sign-in#users-of-your-own).

| | |
|---|---|
| `POST /sign-in/code` | sends a code to the `address`, answers by its `id` |
| `POST /sign-in` | takes the `id` and the `code`, answers by the `user` and his `token` |
| `POST /sign-out` | ends the session of the token |

The front sends the token as `Authorization: Bearer …`. A token in `localStorage` is read by any script of the page, so let no strange ones in; [a cookie](https://eugeneerg.github.io/docs/framework/sign-in#a-header-or-a-cookie) is not. The other ways to sign in, by Google or a password, end in the same place: [Signing in](https://eugeneerg.github.io/docs/framework/sign-in).

## Before it is a real site

**`CODES_BY=log` writes the codes to the log**, so that you need no mail while you make the site. On a real one say `CODES_BY=mail`: that is `mail()` of PHP. For a service of letters write a `CodeSenderInterface`, and bind and share it in a module of yours.

On the server:

- `composer install --no-dev --optimize-autoloader`, then `php console check --settings` and `php console migrate`;
- the web server gives `public/` and sends the rest to `public/index.php`;
- Centrifugo runs with `centrifugo.json`, where `allowed_origins` names your site, and with the same key as `CENTRIFUGO_SECRET`. The web server passes `/connection/websocket` to it, and nothing else;
- `php console jobs:work` runs all the time under systemd or supervisor, or `php console jobs:work --once --seconds=50` every minute by cron;
- `UPLOADS_FOLDER` is outside of what the web server gives out, is not deleted by a new version of the site, and is in your backups;
- `php console sync:forget`, `php console sign-in:forget` and `php console uploads:forget` every day.

## The checks

```bash
composer check   # the wiring, the schema for the front, the style, PHPStan, the tests
```

The tests take the whole application with a real database, `app_test`, and empty it. `compose.yaml` makes it; another one is named by `DATABASE_DSN`, and its name must end with `_test`.
