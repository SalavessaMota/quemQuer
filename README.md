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
- **Interest requests.** A donor's email and phone stay hidden until they accept a request, and the requester's stay hidden from the donor until then too. A request that has not been answered can be withdrawn.
- **Manage your donations:** edit, mark as reserved or donated, delete.
- **Accounts** with email verification and password reset, in Portuguese.
- **Rules and legal pages:** donation rules, terms and privacy policy. Registration asks for the age of 18 and acceptance of the terms; publishing asks for acceptance of the rules.
- **Your data:** download everything the platform holds about you, or delete the account, at any time.
- **Moderation:**
    - The first donations of an account, and any that contain a blocked term, are reviewed before they go public.
    - Users can report a donation or the other person of a request.
    - Moderators approve or remove donations, close reports and suspend accounts, and every action is logged.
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
git clone https://github.com/SalavessaMota/quemquer.git
cd quemquer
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
- **Mail.** The default mailer writes emails to `storage/logs/laravel.log`, which is where the email verification link appears locally.
- **Uploads.** A donation can carry five photos of 5 MB each, so PHP needs `upload_max_filesize` of at least `5M` and `post_max_size` of at least `25M`. Processing a large photo uses up to about 200 MB of memory; the app raises `memory_limit` to `384M` for that step when it is lower.

## Tests

```sh
composer test
```

This runs Pint, PHPStan and the Pest suite. The tests use an in-memory SQLite database and do not need a frontend build. `npm run check` and `npm run types:check` lint and type-check the frontend.

## History

Quem Quer? started as letsDonate, a CS50 final project written in Python with Flask ([original demo video](https://www.youtube.com/watch?v=o347l4wsz5U)). It was rebuilt on Laravel with the same idea and a new name; the Flask version remains in the repository history.

## Contact

Nuno Salavessa Mota - [LinkedIn](https://www.linkedin.com/in/nuno-salavessa-mota-160021254/) - nunosalavessa@hotmail.com

Project link: [https://github.com/SalavessaMota/quemquer](https://github.com/SalavessaMota/quemquer)
