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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# CareerPilot

## Project audit and interview preparation

- [Verified architecture, feature audit, PWA, deployment notes, and flowcharts](docs/CAREERPILOT_PROJECT_AUDIT.md)
- [Code-based Laravel interview introduction and 30 questions](interview-prep/CareerPilot-AI-Interview-Questions-and-Answers.md)
- [Download the Word interview guide](interview-prep/CareerPilot-AI-Interview-Guide.docx)

## Resume Intelligence

Authenticated users can select a saved resume or upload PDF, DOCX, or TXT on the AI Analysis page, then run an analysis with optional target job details. With `GEMINI_API_KEY` configured, the Laravel backend sends up to 30,000 characters of extracted resume text to Google Gemini using the model in `GEMINI_MODEL`. The default model, `gemini-3.5-flash-lite`, is listed by Google as stable and available on its free tier; quota and project availability still depend on the Google AI Studio project. Without an API key, the app saves a clearly labeled local analysis. If Gemini is configured but its request fails, the app shows the provider error and does not save a fallback result.

PDF text extraction requires Poppler's `pdftotext` executable. The project Docker image installs it through `poppler-utils`. DOCX files are read from their document XML; scanned/image-only PDFs are not OCR-processed and must contain selectable text.

The analysis request is sent from Laravel to Google; the API key is never sent to browser code. The AI Analysis page warns users that resume text is sent to Google and that free-tier submissions may be used to improve Google's products. Analysis history, score explanations, extracted profile details, role recommendations, skill gaps, and 30/60/90-day learning roadmaps are stored on each user's existing AI analysis records. Existing database tables are reused.

Set these variables in local `.env` and the Railway service's **Variables** settings. Create the key in Google AI Studio and keep it secret:

```dotenv
GEMINI_API_KEY=your_google_ai_studio_api_key
GEMINI_MODEL=gemini-3.5-flash-lite
```

## Job application email notifications

When an authenticated user saves a job-application tracker entry, CareerPilot sends separate notification emails to the configured site administrator and that user's account email. Set `MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS` (a sender address verified in Resend), and `JOB_APPLICATION_ADMIN_EMAIL` in Railway. Keep the API key in Railway secrets, never in Git. If email delivery fails or the admin address is missing, the entry is still saved and the user sees a warning. The JSON API job endpoint does not send these emails.

## Wasmer deployment

The root `Anybuild` file keeps Wasmer's detected Laravel build and `public/` server. Its post-deploy command clears stale Laravel configuration before running production migrations with `php artisan migrate --force --no-interaction`. Configure `APP_KEY`, `DB_CONNECTION=mysql`, and the Laravel `DB_*` connection variables as Wasmer environment variables; the MySQL connection accepts Wasmer's `DB_NAME` when `DB_DATABASE` is unset. Never commit production secrets.

## Render deployment

The root `Dockerfile` builds the Vite assets with Node 20 and runs Laravel 12 on PHP 8.3 with Apache. Apache serves `public/` and listens on Render's `PORT`. The container entrypoint requires `APP_KEY` and MySQL connection settings, creates the public storage link, applies production migrations, caches the Laravel configuration/routes/views, and then starts Apache. The health check endpoint is `/up`.

Create a Render **Web Service** from this repository and select the Docker runtime. Keep the Dockerfile path as `./Dockerfile`, leave the build/start commands at their Docker defaults, set the health-check path to `/up`, and attach a persistent disk at `/var/www/html/storage` (at least 1 GB to start). Render's filesystem is otherwise ephemeral, and this application stores resumes and profile photos on local Laravel disks. Persistent disks require a paid web service and limit the service to one instance.

The application currently defaults to MySQL. Render provides managed PostgreSQL, not managed MySQL; keep the existing database behavior by deploying Render's MySQL private-service template with its required disk, or use another reachable MySQL service. Use the MySQL service's internal host and credentials below. Migrating to Render Postgres would be a separate database migration. Set these environment variables in the web service:

| Variable | Value |
| --- | --- |
| `APP_NAME` | `CareerPilot AI` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Generate once with `php artisan key:generate --show`; add the full output as a secret and keep it stable across deploys. |
| `APP_URL` | Your public Render service URL, including `https://`. |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | MySQL host |
| `DB_PORT` | MySQL port, usually `3306` |
| `DB_DATABASE` | MySQL database name |
| `DB_USERNAME` | MySQL user |
| `DB_PASSWORD` | MySQL password (secret) |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `FILESYSTEM_DISK` | `local` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `info` |
| `SESSION_SECURE_COOKIE` | `true` |

`GEMINI_API_KEY`, `GEMINI_MODEL`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, and mail settings are optional and should only be set if those integrations are enabled. Store all credentials in Render environment settings, not in Git. For Google sign-in, set the callback URL to `https://<your-render-host>/auth/google/callback`.
