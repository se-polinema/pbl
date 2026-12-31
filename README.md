<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Demo data

`php artisan migrate:fresh --seed` creates roles and default settings everywhere. In `local` and `testing` it also builds the demo scenario (finished, running and new PBL blocks) with accounts under `@demo.test`: `admin`, `kajur`, `kaprodi`, `coordinator`, `lecturer1` to `lecturer5` and `student1` to `student62`. They share the password in `DEMO_PASSWORD`; when it is empty the seeder generates one and prints it. To try the SIAKAD login as a demo student (NIM `9900000001` for `student1`), set `SIAKAD_DRIVER=demo`. Demo staff have no Google account: set `DEMO_STAFF_LOGIN=true` and sign in at `/login/partner` (the demo admin can use that form without it). To try the Google button offline, set `DEMO_GOOGLE_LOGIN=true`: it opens a local account chooser instead of Google. All three switches are ignored outside `local` and `testing`. Run `php artisan storage:link` to see the seeded files and covers.

## Accounts

There is no self-registration.

- Students sign in through SIAKAD only. Their accounts come from the student import of a PBL block.
- Staff sign in with Google only. An admin creates them first under **Staff accounts** (`/admin/staff`); Google sign-in links to that row and never creates one.
- The password form at `/login/partner` is for invited industry partners and one break-glass admin. Create that admin, or reset its password, with `php artisan admin:create you@example.org`.

## Deployment

Start from `.env.production.example`. The application refuses to boot with `APP_ENV=production` and `APP_DEBUG=true`.

- **Trusted proxies.** `TRUSTED_PROXIES` is empty by default, so forwarded headers are ignored. With cloudflared on the same host set `TRUSTED_PROXIES=127.0.0.1,::1`; with a proxy elsewhere, its address. Without it the application sees plain HTTP and one client address, so URLs and rate limits are wrong. Keep the origin reachable only through the proxy.
- **Queue worker.** Run `php artisan queue:work --tries=3` under a process supervisor (systemd, Supervisor) and run `php artisan queue:restart` after each release. Commit evidence of logbooks stays unverified without it.
- **Scheduler.** Add the cron entry `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`. No task is scheduled yet; reminders will depend on it.
- **Files.** `storage/app/deliverables` holds student submissions: back it up and never serve it from the web server. Run `php artisan storage:link` for public files.
- **Build.** `npm ci && npm run build`. Never run the Vite dev server on a production host.
- **Mail.** A real mailer is needed for partner accounts (invitation and password reset).

`composer audit:deps` checks both lock files for known vulnerabilities.

For development, the Vite dev server listens on `127.0.0.1` only. To use it through a tunnel set `VITE_TUNNEL_HOST` to the tunnel host name and `APP_URL` to the public address of the application. `docker compose` reads `DB_PASSWORD` from `.env`; a database volume created earlier keeps its old password.
