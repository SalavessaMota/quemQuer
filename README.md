<p align="center">
  <img src="public/images/logo-mark.png" alt="" width="120">
</p>

# Quem Quer?

**Não desperdices, doa!** A platform for giving away things you no longer use to people nearby who need them. The interface is in European Portuguese.

Donors publish an item with photos; anyone interested sends a request; contact details are only shared between the two once the donor accepts. Everything is free, and the person who receives the item collects it.

![Home page](docs/screenshots/home.jpg)

## Features

- **Browse donations** with search and filters by category, condition and district.
- **Publish a donation** with one to five photos. Photos are re-encoded on upload, so EXIF data such as GPS coordinates is never published.
- **Interest requests.** Someone who wants an item sends a request, and the donor accepts or declines it. A request that has not been answered can be withdrawn.
- **Conversations.** Once a request is accepted, the two people arrange the handover in a conversation on the site. Emails are never shown, and a phone number only if its owner shares it. Messages about money or codes carry a safety warning, and a reported conversation can be read by a moderator, with every reading logged.
- **Manage your donations:** edit, mark as reserved or donated, delete.
- **Accounts** with email verification and password reset, in Portuguese.
- **Rules and legal pages:** donation rules, terms and privacy policy. Registration asks for the age of 18 and acceptance of the terms; publishing asks for acceptance of the rules.
- **Your data:** download everything the platform holds about you, or delete the account, at any time.
- **Moderation:**
    - The first donations of an account, and any that contain a blocked term, are reviewed before they go public.
    - Users can report a donation or the other person of a request.
    - Moderators approve or remove donations, close reports and suspend accounts, and every action is logged.
- **Trust between users:** block someone, say how each handover went, and see how many people report a good handover or a no-show before accepting a request. A limit on open requests keeps resellers away.
- **Email notices** for a new request, an accepted request, unread messages and a removed donation, in an Outlook-safe layout and sent from the queue.
- **Link previews and sitemap:** each donation has its own title, text and photo when shared, and `/sitemap.xml` lists the public pages.
- **Abuse protection:** rate limiting and Cloudflare Turnstile on login, registration and password reset, plus daily limits on donations and requests.

| Donations                                                      | Donation                                                                |
| -------------------------------------------------------------- | ----------------------------------------------------------------------- |
| ![Donations list with filters](docs/screenshots/donations.jpg) | ![Donation detail with the request form](docs/screenshots/donation.jpg) |

| Donate an item                                             | Requests                                                                |
| ---------------------------------------------------------- | ----------------------------------------------------------------------- |
| ![Form to publish a donation](docs/screenshots/donate.jpg) | ![Interest requests received by a donor](docs/screenshots/requests.jpg) |

![Moderation panel with a donation held for review and an open report](docs/screenshots/moderation.jpg)

## Stack

- Laravel 13 with Fortify, on PHP 8.4
- Inertia 3 with Vue 3 and TypeScript
- Tailwind CSS 4
- SQLite by default
- Pest, PHPStan (Larastan) and Pint

## Getting started

Requirements: PHP 8.4 or later with the `gd` and `exif` extensions, Composer, and Node 22 or later.

```sh
git clone https://github.com/SalavessaMota/quemQuer.git
cd quemQuer
composer setup
php artisan migrate:fresh --seed
composer dev
```

`composer setup` installs the dependencies, creates `.env`, generates the app key, runs the migrations, links the storage folder and builds the frontend. `composer dev` starts the app and the Vite dev server.

The seeder creates six sample donations and three accounts, all with the password `password`: `maria@example.com` and `joao@example.com` as donors, and `admin@example.com` as a moderator. It refuses to run in production.

To make an existing account a moderator:

```sh
php artisan app:make-admin someone@example.com
```

### Configuration

- **Turnstile.** Set `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in `.env`. With either one empty the check is off. `.env.example` lists Cloudflare's test keys for local use.
- **Legal pages.** Set `LEGAL_OPERATOR_NAME`, `LEGAL_OPERATOR_TAX_ID`, `LEGAL_OPERATOR_ADDRESS` and `LEGAL_CONTACT_EMAIL` with who runs the platform. The texts are drafts and show a notice until `LEGAL_DRAFT=false`.
- **Moderation.** `config/moderation.php` holds the blocked terms, the daily limits and the review rules; each number can be changed from `.env`.
- **Mail.** The default mailer writes emails to `storage/logs/laravel.log`, which is where the email verification link appears locally. Notices about requests and removals are queued: `composer dev` runs a queue worker, otherwise start one with `php artisan queue:work`.
- **Uploads.** A donation can carry five photos of 5 MB each, so PHP needs `upload_max_filesize` of at least `5M` and `post_max_size` of at least `25M`. Processing a large photo uses up to about 200 MB of memory; the app raises `memory_limit` to `384M` for that step when it is lower.

## Going to production

The app runs on any host with PHP 8.4. These settings change in `.env`:

- **App.** `APP_ENV=production`, `APP_DEBUG=false`, a fresh `APP_KEY` (`php artisan key:generate`) and `APP_URL` with the public `https://` address. In production the app asks for strong passwords, sends the `Strict-Transport-Security` header and only answers requests for the host in `APP_URL` and its subdomains, so point health checks at that host.
- **Database.** Set `DB_CONNECTION` to `mysql` or `pgsql` with its credentials. SQLite is meant for development.
- **Proxy.** Behind a load balancer or CDN, set `TRUSTED_PROXIES` to its addresses separated by commas, or `*` when the server can only be reached through it. Without it every visitor shares the proxy's address in rate limits and in Turnstile. With a CDN in front of a load balancer, list the addresses instead of using `*`.
- **Mail.** Set `MAIL_MAILER`, the provider's credentials and `MAIL_FROM_ADDRESS` on your own domain, with SPF, DKIM and DMARC records for it.
- **Queue.** Keep a worker running (`php artisan queue:work --tries=3`) under a process manager such as Supervisor.
- **Scheduler.** Run `php artisan schedule:run` every minute from cron; it erases kept copies of reported conversations 30 days after their report is closed.
- **Sessions.** Set `SESSION_SECURE_COOKIE=true`.
- **Turnstile.** Use real keys; with one missing the check is silently off.
- **Photos.** They are stored on the server's disk under `storage/app`. Run `php artisan storage:link` once and include that folder in the backups, together with the database.

- **Web server.** `robots.txt` and `sitemap.xml` are generated by the app. With the nginx configuration from the Laravel documentation, change the `robots.txt` block to `location = /robots.txt { try_files $uri /index.php?$query_string; access_log off; log_not_found off; }`.

On each deploy:

```sh
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

## Tests

```sh
composer test
```

This runs Pint, PHPStan and the Pest suite. The tests use an in-memory SQLite database and do not need a frontend build. `npm run check` and `npm run types:check` lint and type-check the frontend.

## History

Quem Quer? started as letsDonate, a CS50 final project written in Python with Flask ([original demo video](https://www.youtube.com/watch?v=o347l4wsz5U)). It was rebuilt on Laravel with the same idea and a new name; the Flask version remains in the repository history.

## Contact

Nuno Salavessa Mota - [LinkedIn](https://www.linkedin.com/in/nuno-salavessa-mota-160021254/) - nunosalavessa@hotmail.com

Project link: [https://github.com/SalavessaMota/quemQuer](https://github.com/SalavessaMota/quemQuer)
