<p align="center">
  <img src="public/images/logo-mark.png" alt="" width="120">
</p>

# Quem Quer?

**Não desperdices, doa!** A platform for giving away things you no longer use to people nearby who need them. The interface is in European Portuguese.

Donors publish an item with photos; anyone interested sends a request; contact details are only shared between the two once the donor accepts.

![Home page](docs/screenshots/home.jpg)

## Features

- **Browse donations** with search and filters by category, condition and district.
- **Publish a donation** with one to five photos. Photos are re-encoded on upload, so EXIF data such as GPS coordinates is never published.
- **Interest requests.** A donor's email and phone stay hidden until they accept a request, and the requester's stay hidden from the donor until then too.
- **Manage your donations:** edit, mark as reserved or donated, delete.
- **Accounts** with email verification and password reset, in Portuguese.
- **Abuse protection:** rate limiting and Cloudflare Turnstile on login, registration and password reset.

| Donations                                                      | Donation                                          |
| -------------------------------------------------------------- | ------------------------------------------------- |
| ![Donations list with filters](docs/screenshots/donations.jpg) | ![Donation detail](docs/screenshots/donation.jpg) |

| Donate an item                                             | Requests                                                                |
| ---------------------------------------------------------- | ----------------------------------------------------------------------- |
| ![Form to publish a donation](docs/screenshots/donate.jpg) | ![Interest requests received by a donor](docs/screenshots/requests.jpg) |

## Stack

- Laravel 13 with Fortify, on PHP 8.4
- Inertia 3 with Vue 3 and TypeScript
- Tailwind CSS 4
- SQLite by default
- Pest, PHPStan (Larastan) and Pint

## Getting started

Requirements: PHP 8.4 or later with the `gd` and `exif` extensions, Composer, and Node 22 or later.

```sh
git clone https://github.com/SalavessaMota/letsDonate.git
cd letsDonate
composer setup
php artisan migrate:fresh --seed
composer dev
```

`composer setup` installs the dependencies, creates `.env`, generates the app key, runs the migrations, links the storage folder and builds the frontend. `composer dev` starts the app and the Vite dev server.

The seeder creates six sample donations and two accounts, `maria@example.com` and `joao@example.com`, both with the password `password`.

### Configuration

- **Turnstile.** Set `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in `.env`. With either one empty the check is off. `.env.example` lists Cloudflare's test keys for local use.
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

Project link: [https://github.com/SalavessaMota/letsDonate](https://github.com/SalavessaMota/letsDonate)
