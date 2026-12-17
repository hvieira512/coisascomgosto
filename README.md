# CoisasComGosto

Laravel catalog application for CoisasComGosto (Viana do Castelo): a REST API, a
server-rendered storefront, and the owners' dashboard.

- Interactive API docs: **http://127.0.0.1:5000/api/docs**
- Raw OpenAPI schema: **http://127.0.0.1:5000/api/swagger.json**
- Both need a signed-in session: sign in at `/auth` first.

---

## Getting started

The application runs on PHP 8.4 (FrankenPHP) and MySQL 8, both containerised.
All settings live in one `.env` file:

```bash
cp .env.example .env
composer install                             # the container serves ./vendor
php artisan key:generate                     # fills APP_KEY in .env
docker compose up --build                    # MySQL + the app on :5000
```

Migrations run when the container starts, so a fresh database gets the schema
and an existing one catches up before the first request. Load the development
catalogue with:

```bash
docker compose exec web php artisan db:seed
```

Accounts are made only from the console — every account can rewrite the whole
catalogue, so none comes from the open web:

```bash
docker compose exec web php artisan app:create-user hugo
```

The storefront is then at http://127.0.0.1:5000 and MySQL is exposed on :3306,
so a GUI client like DataGrip can connect to the same database the application
uses.

### Nothing here drops the accounts

`migrate:fresh`, `migrate:refresh`, `migrate:reset` and `db:wipe` are refused
outside the test suite (`DB::prohibitDestructiveCommands` in
`app/Providers/AppServiceProvider.php`). They drop every table, accounts
included, and once that locked the owners out of their own dashboard. `db:seed`
empties the catalogue tables and leaves `users` alone.

### Changing the schema

A schema change is a new file in `database/migrations/`:

```bash
php artisan make:migration add_something_to_products
php artisan migrate                  # or restart the container
php artisan migrate:status
```

There is no `down` in practice: a migration that turns out wrong is corrected by
another one, which is the only undo that survives having already run somewhere.

The first migration also inserts the rows the schema cannot work without (the
size run and the shop's contact row, `database/seeders/LookupSeeder.php`), so a
fresh install and a deployed one get them the same way, once. Later data fixes
are migrations too. A new table also needs a place in `DatabaseSeeder`, in
`CATALOGUE_TABLES` if reseeding empties it or `KEPT_TABLES` if not; a test
fails until it has one.

### Photographs are never deleted by the application

Removing a photograph in the dashboard marks its row
(`product_images.deleted_at` or `event_photos.deleted_at`, Eloquent's soft
delete) and leaves the file where it is. Deleting a piece, a colour or an event
removes the rows — a marked photograph of a colour that no longer exists is a
state nothing could present — and still leaves the files. Replacing a
collection cover leaves the one it replaced.

The reason is that the owners' only copy of a photograph may be the one they
uploaded from a phone two years ago. A mis-tap must be recoverable; the
confirmations name the count, and a confirmation is not a backup.

One command collects the leftovers, and it is the only thing in the project that
deletes a file:

```bash
docker compose exec web php artisan app:sweep --dry-run   # list, change nothing
docker compose exec web php artisan app:sweep             # after 30 days
docker compose exec web php artisan app:sweep --days=7
```

It removes files no row points at — counting a marked photograph and every
collection cover as in use. A marked photograph's row is dropped 30 days after
it was marked by Laravel's `model:prune`, which also prunes storefront events
(below); run it first so the sweep sees those files as unused.
The window counts from the first sweep that found the file unused
(`unreferenced_files`), not from its upload: a cascade leaves no mark on the
rows it drops, so a photograph of a piece deleted today still has its 30 days.
A file used again loses its mark. Since the clock starts at a sweep, it has to
run regularly: in production a weekly cron runs it (see "Backups").

Each photograph's width and height are stored with it when it is saved, so the
photo viewer opens without downloading the set to measure it.

Storefront events older than 400 days (a year, plus the window the dashboard
compares against) are pruned by the same `model:prune`, safe to run from cron
(`--pretend` counts without deleting):

```bash
docker compose exec web php artisan model:prune
```

Putting a photograph back is `ProductImage::withTrashed()->find($id)->restore()`
(`EventPhoto::` for an event's).
There is no button for it yet: the row is kept so that recovery is possible at
all.

Uploads are decoded and re-encoded with GD (Intervention Image) before they are
stored. That is how a file proves it is an image, and it is what strips the EXIF
a phone writes into a photograph — including where it was taken.

### Configuration

`.env` is read by both docker compose and the application. `.env.example` is the
committed template; `.env` itself is gitignored. Real environment variables always
beat the file, which is how compose overrides `MYSQL_HOST` to `db`.

| Variable | Default | Purpose |
|---|---|---|
| `APP_DEBUG` | `true` | Full errors with stack traces. Never `true` in production |
| `APP_KEY` | — | Encrypts the session cookie. `php artisan key:generate` |
| `JWT_SECRET_KEY` | dev value | Signs the API's bearer tokens. **The app refuses to serve on the dev value, or none, with `APP_DEBUG` off** |
| `JWT_ACCESS_MINUTES` | `15` | Access-token lifetime |
| `JWT_REFRESH_DAYS` | `14` | Refresh-token lifetime |
| `SESSION_DRIVER` | `cookie` | The session is an encrypted cookie: no table, no files |
| `CACHE_STORE` | `file` | Holds the login and storefront-event rate limits |
| `MYSQL_HOST` | `127.0.0.1` | Compose overrides this to `db` |
| `MYSQL_PORT` | `3306` | |
| `MYSQL_USER` / `MYSQL_PASSWORD` | `coisascomgosto` | Application account |
| `MYSQL_DATABASE` | `coisascomgosto` | |
| `MYSQL_ROOT_PASSWORD` | `root` | Bootstraps the MySQL container |
| `WEB_PORT` | `5000` | Host port |
| `BACKUP_REMOTE` | — | Production: the rclone remote the nightly backup is copied to. Empty keeps it on the server |

The app reads the same `MYSQL_*` names the MySQL container bootstraps itself
from, so there is one set of credentials rather than a `DB_*` copy that can drift.

### Live reload

docker-compose.yml bind-mounts the project, and PHP reads the files on every
request, so a saved file is live on the next page load with no rebuild. A
rebuild is only needed when the Dockerfile or `docker/php.ini` changes:

```bash
docker compose up -d --build web
```

### Deploying

Production is one small Linux server running the same image as development,
through `compose.prod.yml`. Everything below is done once. After that, every
push to `main` that passes the checks goes live on its own, through the
`deploy` job in `.github/workflows/checks.yml`.

1. **A server.** Any Ubuntu 24.04 or Debian 13 machine with 2 GB of memory or
   more. The shop runs on a netcup VPS Lite 1 (Debian 13, 62.83.136.160), DNS
   at amen; `Host coisascomgosto` in `~/.ssh/config` makes it `ssh coisascomgosto`.
   netcup's own firewall blocks outgoing mail (SMTP) until its "netcup Mail
   Block" policy is deleted in the Server Control Panel. Create it with your SSH public key
   (`~/.ssh/id_ed25519.pub`), and have backups on: they cover the database and
   the photographs together. In its firewall allow inbound TCP 22, 80 and 443,
   and UDP 443.
2. **DNS.** At the registrar, an `A` record for each domain and one for its `www`,
   both pointing at the server's address.
3. **Set it up**, from your own machine, in the project folder:

   ```bash
   ssh root@ADDRESS sh -s coisascomgosto.pt coisascomgosto.com < deploy/setup-server.sh
   ```

   Every domain named answers, with and without `www`. On OVH, whose images
   log you in as `ubuntu`, it is
   `ssh ubuntu@ADDRESS sudo sh -s coisascomgosto.pt coisascomgosto.com < deploy/setup-server.sh`.
   The script installs Docker, makes a `deploy` user, clones `main` to
   `/srv/coisascomgosto`, writes a `.env` with freshly generated secrets, starts
   the stack and prints a key. It also turns on automatic security updates,
   sets the clock to Lisbon, and turns SSH passwords off once a key is in. The site answers over HTTPS within a minute of
   the DNS reaching the server.
4. **Let GitHub deploy.** In the repository's *Settings › Secrets and variables ›
   Actions*, add what the script printed: the variables `DEPLOY_HOST`,
   `DEPLOY_USER` and `DEPLOY_HOST_KEY`, and the secret `DEPLOY_SSH_KEY`.
   `DEPLOY_HOST_KEY` is the server's SSH host key as a `known_hosts` line —
   what `ssh-keyscan -t ed25519 ADDRESS` prints from any machine. Without it
   the deploy job trusts whatever answers at the address that day, and says so
   in a warning on every run; with it, a server that is not the one set up here
   is refused. The job sends `deploy SHA`, the commit its checks passed on, and
   that is all the key may do: its `authorized_keys` line forces
   `/usr/local/bin/coisascomgosto-deploy`, which checks the commit is on
   `main`, checks it out detached and runs `deploy/deploy.sh`. No shell, no
   forwarding; your own keys are untouched.
5. **Accounts** are made on the server, as in development:

   ```bash
   ssh deploy@ADDRESS
   cd /srv/coisascomgosto && docker compose -f compose.prod.yml exec web php artisan app:create-user NAME
   ```

What the production stack does differently, for whoever changes it:

- `APP_ENV=production` and `APP_DEBUG=false`. The entrypoint then runs
  `php artisan optimize`, so config, routes and views are compiled once.
- **Migrations run in the deploy, not on start.** `deploy/deploy.sh` builds the
  image, dumps the database to `~/backups/predeploy-SHA-TIME/`, migrates with the
  new image, and only then swaps the container, so a migration that fails
  leaves the old container serving, and one that rewrites data wrongly is
  undone with `deploy/restore.sh ~/backups/predeploy-SHA-TIME`. `up --wait` then
  holds for the healthcheck — the landing page, fetched over the container's
  own plain-HTTP port. If it never answers, the script starts the last release
  that did (the image tagged `coisascomgosto-web:previous`) and fails the job.
- **Every deploy pulls the base images** (`build --pull`, `pull db`), so the
  patch releases of PHP 8.4, FrankenPHP and MySQL 8.4 arrive with it; the tags
  stay on their minor line.
- PHP runs on its own `php.ini-production` in both stacks (`Dockerfile`), with
  `docker/php.ini` over it. Only production also stops opcache checking the
  scripts' mtime (`FRANKENPHP_CONFIG` in `compose.prod.yml`): the source is
  baked into the image there, and bind-mounted in development.
- **Headers.** `docker/headers.caddy` holds what both stacks send
  (`Cache-Control`: `no-cache` on `/static/`, a year and `immutable` on the
  uploaded photographs, whose names never repeat; and a Content-Security-Policy that allows only
  the site's own scripts, styles, fonts and images, everywhere but `/api/docs`,
  whose viewer comes from a CDN). The Dockerfile imports it, and
  `compose.prod.yml` imports it again, since its `CADDY_SERVER_EXTRA_DIRECTIVES`
  replaces the Dockerfile's, then adds HSTS and the other HTTPS headers. A
  header put anywhere else reaches one stack only.
- `APP_KEY` and a `JWT_SECRET_KEY` of its own, 32 bytes or more. The app refuses
  to serve on the placeholder.
- **Volumes on `public/static/img/products`, `public/static/img/collections` and
  `public/static/img/events`.**
  Uploaded photographs are written there; in a container without one they are
  gone at the next deploy. One more on `storage/framework/cache`, so the login
  and storefront-events rate limits survive a deploy.
- `SERVER_NAME` holds the domain, and FrankenPHP's Caddy serves it on 80 and
  443 with a certificate it fetches and renews itself. The session cookie is
  `Secure` outside debug, so plain HTTP would not keep anyone signed in. Nothing
  sits in front, so `TRUSTED_PROXIES` stays empty; put a proxy there and it
  needs that proxy's address, or every visitor shares one storefront-events
  rate limit.

### Rolling back

A push to `main` is what deploys, so the ordinary way back is `git revert` of
the commit and a push: the deploy job ships it like any other. When the site
is down and that is too slow, do it on the server:

```bash
ssh deploy@ADDRESS
cd /srv/coisascomgosto
docker compose -f compose.prod.yml logs --tail 50 web      # what went wrong
git log --oneline -5                                       # the sha to go back to
git checkout -q SHA && deploy/deploy.sh
```

The containers log to the server's journal, so the logs of containers earlier
deploys replaced are still there:
`journalctl CONTAINER_NAME=coisascomgosto-web-1 --since yesterday`. The
journal rotates itself; the nightly backup's ping fails when the disk is 90%
full.

The schema stays where the newest migration left it — there is no `down`, see
"Changing the schema" — so a migration must leave the release before it able to
run: add first, remove in a later release. The next deploy checks out its own
commit, so nothing needs putting back afterwards.

### Knowing it is down

The healthcheck tells Docker, and Docker restarts the container; it tells no
one when the server itself is gone or the domain stops resolving. For that,
point a free uptime monitor at `https://coisascomgosto.pt/` from outside.
UptimeRobot's free plan checks every five minutes and emails on the first
failure, and needs nothing beyond an account and the address; nothing is
installed on the server.

### Backups

`deploy/backup.sh` runs every night at 03:30 as `deploy` — a cron that
`deploy/setup-server.sh` installs — and writes `~/backups/DATE/` on the server:
a `mysqldump --single-transaction` of the database and a tar of the three
photograph volumes. Fourteen nights are kept there. Set `BACKUP_REMOTE` in
`.env` to an rclone remote (`b2crypt:`) and each night is also copied off the
server. Unset, the copy stays on the server and the log, `~/backups.log`, says
so every night.

After the backup, the same crontab prunes storefront events older than 400
days and photograph rows removed more than 30 days ago (`model:prune`, 03:45
nightly, `~/prune.log`) and runs `app:sweep`
(04:15 on Sundays, `~/sweep.log`), which deletes what has been unused for 30
days. Re-running `deploy/setup-server.sh` adds any of the three lines that is
missing, and prints the deploy key only on the run that makes it.

The copy off the server is encrypted: the dumps hold the accounts' password
hashes and the contacts. `b2crypt` is an rclone `crypt` remote wrapping the
`b2` remote (`b2:coisascomgosto-backups/encrypted`), both made with `rclone config`
as `deploy` on the server. Its password is chosen by hand when the remote is
made and kept in the password manager as well: rclone's config on the server
holds it only obscured, and with the server gone that copy is the only way to
read a backup. The bucket ages the copies out itself (lifecycle: hidden 90 days
after upload, deleted 30 days after hiding), and the B2 key on the server has
no delete capability, so whoever takes the server can hide the backups but not
erase them for another 30 days.

A night that fails leaves no folder behind, exits non-zero, and pings
`BACKUP_PING_URL` with `/fail`; a good night pings it plain. Point that at a
free [healthchecks.io](https://healthchecks.io) check with a one-day period: it
emails when a night fails or no ping arrives at all (the server is gone, cron
stopped). The same ping fails when the disk is 90% full.

To put a night back, database and photographs both:

```bash
ssh deploy@ADDRESS
cd /srv/coisascomgosto && deploy/restore.sh ~/backups/2026-11-27
```

A night that is only on the remote comes back first, decrypted on the way, with
`rclone copy b2crypt:2026-11-27 ~/backups/2026-11-27`. On a new server, make
the two remotes again first (`rclone config`: the `b2` remote with a B2 key,
then `b2crypt` of type `crypt` over `b2:coisascomgosto-backups/encrypted`, standard
filename encryption, the password from the password manager, no salt password
unless one was set). The site shows the maintenance page while it runs, and
the database as it was is dumped first to `~/backups/prerestore-TIME`, so a
wrong restore is undone by restoring that folder. The database is
dropped, recreated from the dump and migrated up to the running code, so a
table a later migration made does not linger to block the next deploy; the
photographs are extracted over the ones there. A photograph uploaded since the
backup stays on disk, but no piece uses it any more: the script lists them, and
`app:sweep` deletes them about 30 days later unless they are uploaded to a piece
again. A dump that is empty or cut off is refused before anything is touched.
The same script puts back a `predeploy-SHA-TIME` folder, which holds only the
database.

### Running outside Docker

Only MySQL needs the container:

```bash
docker compose up -d db
composer install
php artisan migrate
php artisan serve --port=5000
```

### Tests

The suite is [Pest](https://pestphp.com) against a real MySQL server rather than
a stand-in, so the SQL that ships is the SQL that is tested:

```bash
docker compose up -d db
npm ci && npx playwright install chromium     # once, for the browser tests
vendor/bin/pest                               # Feature and Browser
vendor/bin/pest tests/Feature                 # without a browser
```

The appearance baselines (`tests/Appearance/`, screenshots compared against
`tests/baselines/`) are a suite of their own that a plain run leaves out:
Chromium draws text differently on macOS and Linux, so CI cannot compare them.
Run them by hand after changing how a page looks:

```bash
vendor/bin/pest --testsuite=Appearance                          # compare
SCREENSHOTS=update vendor/bin/pest --testsuite=Appearance \
  --filter=store-home                                           # recapture one page
```

`phpunit.xml` points the suite at `coisascomgosto_test`, and `tests/TestCase.php`
refuses any database whose name does not end in `_test`, because the first test
runs `migrate:fresh`. Every test starts from the schema's own rows. Feature tests
roll back a transaction, which is fast but leaves AUTO_INCREMENT climbing, so no
test may assume an id. Browser tests truncate instead (`tests/BrowserTestCase.php`),
because their server answers from another process and only sees committed rows.
`docker/mysql/01-grant-test-schema.sql` gives the
application account rights over `*_test` schemas so the suite needs no root
credentials; it runs automatically when the MySQL volume is first created.

Set `MYSQL_DATABASE=something_test` in the shell to run two suites side by side.
The guard is also why `--parallel` does not work: Laravel names the extra
databases `…_test_1`, `…_test_2`. If another project already holds port 3306,
start MySQL with `MYSQL_PORT=3307 docker compose up -d db` and run the suite with
the same `MYSQL_PORT`.

#### The front end

The front end is tested in a browser rather than by reading its source. Tests
that grepped a JavaScript file passed whether the page worked or not, and failed
whenever a line moved. The dialogs, the catalogue, the gallery and the dashboard
are driven for real with Pest's browser plugin, which runs Chromium through
Playwright — the only reason the project has a `package.json`. The app itself has
no Node build: Bootstrap, PhotoSwipe and SweetAlert2 are vendored under
`public/static/`, and the icons are a Lucide sprite in `public/static/icons/`.

#### CI

`.github/workflows/checks.yml` runs on every push, to any branch, against a
real MySQL service, with Chromium installed so the browser tests run rather
than skip; a pull request shows the run of its head commit. A push to `main`
whose code already passed on `dev` reuses that run instead of repeating it. The
first shard also runs `composer audit`, `pint --test` and `shellcheck` over
`deploy/` and the container's entrypoint.

---

## Domain model

A product sits at the centre of several independent layers.

```
product type ──┐                        (required: what the object IS)
materials ─────┤                        (what it is made OF: none, one or several)
default size ──┴──► product ──► variant ──► colour set ──► colours
                        │                     │
                        └──► sizes            └──► collections
                                                   (a set is gathered by any
                                                    number of them, and that is
                                                    the only way a piece is in
                                                    one)
```

| Layer | Meaning | Example |
|---|---|---|
| **Product type** | What the object *is*. Required. | `Caixa`, `Moldura`, `Coração`, `Presépio Minhoto` |
| **Material** | What it is made *of*, and a piece may be made of several: Manel e Maria is a wooden base with figures of modelling paste. Maintained by the owners. | `Madeira`, `Pasta de modelar` |
| **Collection** | A themed grouping. It gathers colour sets rather than owning them, and reaches a piece only through the colour sets that piece is offered in — there is no collection on a piece. | `Barra da Saia` |
| **Colour** | A single named swatch, optionally with a hex code. | `Branco`, `Dourado` |
| **Colour set** | A named combination of **one or more** colours, shared: it may be gathered by several collections, or by none. | `Preto e Branco`, `Preto Floral` |
| **Variant** | One product offered in one colour set. | A `Caixa Redonda` in `Red and White` |
| **Size** | `Pequeno` / `Médio` / `Grande`, seeded by the schema. | — |

### Worked example

A **Caixa Redonda** in the **Barra da Saia** collection, sold in four colour
combinations, is *one* product with *four* variants:

```
Caixa Redonda
├── variants
│   ├── White and Green   (colours: White, Green)   — gathered by Barra da Saia
│   ├── Red and White     (colours: Red, White)
│   ├── Blue and White    (colours: Blue, White)
│   └── White and Gray    (colours: White, Gray)
├── default_size: Médio
└── sizes: Pequeno, Médio, Grande
```

### Storage model

Relationships are integer columns with an index on each, and **every one of them
carries a `FOREIGN KEY`**. The constraints are the cascades: the controllers
delete one row, and MySQL takes the rest with it.

| Deleting… | …does this | and the constraint |
|---|---|---|
| material | takes it off the pieces made of it; they survive, keeping any other material | `CASCADE` on the join |
| collection | unlinks its colour sets, which survive, possibly in other collections; that is also what takes its pieces out of it | `CASCADE` on the join |
| colour | removes it from every colour set | `CASCADE` |
| colour set | deletes the variants using it, and their photographs' rows | `CASCADE` |
| size | unlinks it from products, clears it as any default size | `CASCADE`, `SET NULL` |
| product type | refused while any piece uses it — `409` with the count | `RESTRICT` |
| product | deletes its photographs' rows, sizes, materials and variants; its storefront events stay, under the name it had | `CASCADE`, `SET NULL` |
| variant | deletes its photographs' rows | `CASCADE` |
| event | deletes its photographs' rows | `CASCADE` |

`RESTRICT` on `products.type_id` is the one that is not a cascade: `type_id` is
`NOT NULL`, so there is no unfiled-piece state to fall back on.

### Rules worth knowing

- A product needs a **product type** — the one fact every piece has. Materials
  and default size are optional.
- **Materials are a lookup the owners maintain** from the dashboard. A piece may
  be made of more than one, so `/api/products/` takes `material_ids` and the
  material facet counts can add up to more than the catalogue holds.
- **Types are flat.** The shape of a piece lives in its own name ("Caixa
  Redonda", "Caixa de Joias") rather than in a level above it.
- **A colour set name is unique across the catalogue.** One combination is named
  once and shared: `Preto e Branco` is the same two colours whether Filigrana or
  Bordados shows it, and both may gather it.
- A product with **no listed sizes** is sold only in its default size. Sizes are
  replaced wholesale by the product's `PUT` (`size_ids`), never appended.

---

## API reference

Every endpoint, field and status code is generated by
[Scramble](https://scramble.dedoc.co) from the routes, the validation rules and
the API resources, and served at **`/api/docs`**, with the raw OpenAPI document
at `/api/swagger.json`. This section covers only what a schema cannot tell you.

All routes are prefixed with `/api`. A trailing slash is accepted and ignored.

### Authentication

The API uses **JWT bearer tokens**.

```
POST /auth/login     { username, password }         -> { access_token, refresh_token, user }
POST /auth/refresh   (REFRESH token in header)      -> { access_token, refresh_token: null, user }
GET  /auth/me        (access token in header)       -> the caller's account
POST /auth/logout                                   -> ends the browser's session
```

```bash
ACCESS=$(curl -s -X POST localhost:5000/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"hugo","password":"..."}' | jq -r .access_token)

curl -H "Authorization: Bearer $ACCESS" localhost:5000/api/users/
```

| Token | Lifetime | Purpose |
|---|---|---|
| **access** | 15 min (`JWT_ACCESS_MINUTES`) | Sent with every request |
| **refresh** | 14 days (`JWT_REFRESH_DAYS`) | Exchanged for a new access token |

When the access token expires, the client POSTs to `/auth/refresh` with the
**refresh** token and retries — no password prompt. An access token sent there is
refused. Tokens are HS256 over `JWT_SECRET_KEY` (`app/Support/Jwt.php`). Signing
out bumps the account's `token_version`, which every token carries as `ver`, so
it revokes every token issued before.

Catalog **reads are public** — the storefront depends on that. Every **write**,
plus all of `/users`, `/contacts` and `/analytics`, is guarded by
`app/Http/Middleware/AuthenticateApi.php`, and answers `401` with JSON rather than
redirecting: its callers are API clients and `fetch()` requests.

**There is one kind of account.** Two people run this workshop, both sign in to
the same dashboard, and everything it does is something either of them may do —
so there are no roles. Passwords are stored as bcrypt (the `hashed` cast on
`User`), and hashes are never returned.

> **Why the guard also accepts the session.** The dashboard's pages are rendered
> server-side and gated by Laravel's session, because a page load cannot carry a
> token from localStorage. Login therefore signs the browser in alongside issuing
> the tokens, and the guard accepts either — which is what lets the dashboard's
> own scripts call plain `fetch()` with no token handling.
>
> **A session-authenticated write also needs `X-Requested-With`.** The browser
> attaches the cookie to any request to this origin, including one made by a page
> belonging to somebody else. A cross-site HTML form cannot set a header at all,
> and a cross-site `fetch()` that sets one asks for a preflight this API does not
> answer — so the header's presence is proof the request came from our own code.
> `core/api.js` sends it on every request. This stands in for Laravel's CSRF
> token on the API routes.
>
> **Why login answers 404 and 401 differently.** The login page asks for the
> username first and the password on a second screen, and decides which screen to
> draw from the status: 404 says there is no such account, 401 asks for the
> password. That tells anyone which names have accounts, which is the price of
> the two-step page. The first step sends no password, and is not counted as a
> failed attempt.
>
> **Wrong guesses are counted.** Five failures against one username from one
> address inside fifteen minutes and the next attempt answers `429`, right
> password included. A successful sign-in clears the record, and refusals are not
> counted, so someone who keeps knocking cannot hold the lockout open; counted
> per address, a stranger cannot lock the owners out either. Separately, one
> address gets thirty login requests a minute, which caps how fast it can ask
> which usernames exist. Laravel's `RateLimiter` keeps both counts in
> `CACHE_STORE`.

### Conventions

**Pagination** — every list endpoint accepts `page` (1-based, default 1) and
`limit` (default 10, max 100), and wraps its rows alongside:

```json
{ "pagination": { "total": 42, "page": 2, "pages": 5, "limit": 10 } }
```

Non-numeric or non-positive values return `400`. The dashboard's product list
pages with `page`; the other screens load whole lists through `list()` in
`core/api.js`, which walks every page at the cap, `Paginates::MAX_LIMIT`.
Counts those screens show (`pieces` on collections and colour sets, products
without photographs via `has_photos=0`) come from the server, not from the list.

**Search** — list endpoints accept `q` for a case-insensitive substring match on
name.

**Status codes**

| Code | Meaning |
|---|---|
| `200` / `201` / `204` | Success |
| `400` | Missing or wrongly typed body fields (`{"message", "errors"}`), bad pagination, or a refused upload |
| `401` | Wrong password, a username sent without one, or a missing/invalid/expired token and no session |
| `403` | A session-authenticated write with no `X-Requested-With` header |
| `404` | The resource, or something it references, does not exist |
| `409` | Name (or variant) already taken, or a type still in use |
| `429` | Too many failed logins for this username, or login requests or storefront events from this address |

Every error body has a `message`. An optional field sent as `null` is refused
like any other wrong type: omit it instead.

### Behaviour the schema does not show

- **`color_ids` is ordered.** The first colour is the primary one — it is what
  the storefront badge tints itself with. Duplicates are collapsed.
- **Variants and images are sub-resources**, not fields on the product body:
  `POST /products/<id>/variants` and `POST /products/<id>/images/upload`. Sizes
  are `size_ids` on the product body, left alone when not sent.
- **Every image belongs to a colour set**, through its required `variant_id`.
  `primary_image` is the first photograph of the first colour that has one.
- **`POST /products/<id>/images/upload`** takes `multipart/form-data` and stores
  the file under `public/static/img/products/`.
- **Contacts is a singleton**: one row, always id 1, edited in place. `PUT` is a
  full replacement, so an omitted field is cleared. The WhatsApp number *is* the
  phone number; `whatsapp_url` is derived from it by stripping every non-digit.
- **Events**: `starts_on`/`ends_on` are ISO dates and `ends_on` is omitted for a
  one-day event. The landing page's "Por onde andamos" groups the editions of
  one event by name, a leading Roman numeral ignored (`Event::series`), and
  features the series with the most editions.
- **Event photographs** are a sub-resource too: `POST /events/<id>/photos`
  (`multipart/form-data`, the same checks and re-encoding as a piece's, stored
  under `public/static/img/events/`) adds one after the others,
  `PUT /events/<id>/photos/order` with `{"ids": [...]}` naming every one of
  them reorders, and `DELETE /events/<id>/photos/<photo>` marks one removed.
  `GET /events/<id>` lists them in order. On the landing page a card shows the
  first four of its series, newest edition first, and the rest as "+N"; a tap
  opens them all in the lightbox. Their alt text is the event's name and year.
- **`/storefront-events`** is the one public write outside `/auth`. It answers
  `204` and nothing else, drops ids that do not exist rather than refusing them,
  and stores no identifier of the visitor. A search is counted, not kept: the
  words typed, the number of pieces found and an enquiry's size are ignored.

---

## Storefront

Server-rendered pages (Blade) that read the JSON API from the browser, so the
catalogue has a single source of truth.

| Page | Route | What it does |
|---|---|---|
| Landing | `/` | Hero, story, product families, upcoming and past events, and contacts |
| Catalog | `/products` | Filter sidebar + product grid |
| Product | `/products/<id>` | Image previewer + thumbnails + details |
| Terms, Privacy | `/terms`, `/privacy` | The legal pages |
| Not found | any unmatched path | Custom 404 keeping the site chrome |

**Styling is [Bootstrap](https://getbootstrap.com/) 5.3.8**, vendored at
`public/static/bootstrap/`. `public/static/css/theme.css` retints it through its
own `--bs-*` custom properties — no Sass build — and the store and dashboard
stylesheets add only what Bootstrap does not ship. Layout is Bootstrap's own grid,
and the navbar, offcanvas sidebar, dropdown, tabs, pagination and modal parts are
the framework's.

Error pages (`resources/views/errors/`) extend the storefront layout; anything
under `/api` gets a JSON body instead.

---

## Project layout

```
app/
  Console/Commands/     app:sweep and app:create-user
  Exceptions/           ApiExceptions — how every API error is answered
  Http/Controllers/Api/ The REST API: status codes, one per resource
  Http/Controllers/     The storefront's home and product pages;
                        Concerns/Paginates is the paging the API lists share
  Http/Requests/        The validation of every API write, one per body
  Http/Middleware/      AuthenticateApi — bearer token or session, on every write
  Http/Resources/       The JSON shape of each resource
  Models/               Eloquent models: relations and filters
  Rules/                PortugueseNif
  Support/              Jwt, Uploads, UploadError, TypeIcons, Format
bootstrap/app.php       Middleware, and where the API's errors are registered
config/                 Only what differs from Laravel's defaults
database/
  migrations/           The schema
  seeders/              The development catalogue, and the schema's own rows
docker/                 php.ini, the entrypoint, and MySQL's first-start grant
public/static/          CSS, JS, images and the photographs, served as-is
resources/views/        Blade templates
routes/                 web.php and api.php
tests/
  Feature/              HTTP-level tests
  Browser/              Chromium-driven tests of the pages and dialogs
```
