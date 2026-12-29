# CareerPilot AI: Project Audit and Architecture

## What this report covers

This report is based on the repository as inspected, including Laravel routes, controllers, models, migrations, Blade views, configuration, tests, and the Railway Docker deployment files. It separates implemented behavior from incomplete integrations; it does not treat marketing copy as proof that a feature exists.

## Executive summary

CareerPilot AI is a Laravel 12 career-management application for job seekers. It combines resume storage and analysis, a resume builder, user-entered job-application tracking, skills, interview practice, profile/settings, and reports. The UI is server-rendered with Blade, with a separate Sanctum-protected JSON API. Gemini-based resume analysis and Google OAuth are optional integrations.

The project has working role-aware admin routes, user-scoped dashboard features, persistent Laravel sessions, password reset routes, and tests for many core flows. The regular job module tracks applications users enter; it is not an external job-board search engine. The default database is MySQL. SQLite is used by the PHPUnit suite, not by the runtime configuration.

The PWA had an existing manifest and icons, but its service worker did not populate a cache or show a useful offline page, and the install UI was limited to the authenticated dashboard. Those gaps are addressed in this change. PWA launch now targets `/dashboard`, which is protected by Laravel authentication: an existing session opens the user's dashboard, while a guest is redirected to login.

## Actual features and status

| Area | Verified behavior | Status / limits |
| --- | --- | --- |
| Public website | Home, features, about, how-it-works, developer, contact, terms, privacy, and sitemap routes are present. | Implemented. |
| Registration and login | Registration validates inputs, hashes the password, assigns the `user` role, creates a profile and settings record, and redirects to login. Login has rate limiting, optional Remember Me, session regeneration, and intended-dashboard redirect. | Implemented. |
| Email verification | Verification routes and tests exist. The `User` model does not implement Laravel's `MustVerifyEmail` contract, so verification is not actually enforced by the `verified` middleware for this model. | Routes/UI exist; enforcement is incomplete. |
| User dashboard | Shows authenticated-user identity and career metrics, including applications, resume/profile progress, interviews, and reports. | Implemented; see the full-suite failure noted below about one expected AI recommendation card. |
| Job applications | Users add and track their own company, title, status, location, job type, applied date, URL, salary range, and notes; web and API CRUD routes exist. | Implemented as a tracker. No external job-board search API is registered. |
| Uploaded resumes | Resume records support user-owned uploads and actions such as viewing/downloading/marking primary. | Implemented. Local filesystem storage is ephemeral on Railway unless a volume or object store is configured. |
| Resume builder | Builder documents can be created, updated, previewed, downloaded as PDF, and have a photo uploaded. Builder documents are separate from uploaded resume records. | Implemented; ownership is checked (the feature test expects another user's document to return 404). |
| Resume intelligence | Authenticated users can select or upload their own resume, extract PDF/DOCX/TXT text, and send up to 30,000 characters to Google Gemini. Normalized results include a score explanation, resume profile, up to five evidence-supported job roles, skill gaps, and a 30/60/90-day roadmap. | Gemini is configured with `GEMINI_API_KEY` and `GEMINI_MODEL` (default `gemini-3.5-flash-lite`, currently listed as stable/free-tier). A labeled local result is available only when no API key is set; Gemini failures are shown and are not saved as successful analyses. Scanned-image PDF OCR is not implemented. |
| Interview practice | A user starts an interview session with role/category/difficulty and receives persisted question records; answers are submitted against the session. | Implemented. Tests verify a new session stores three questions. Do not describe this as an external LLM integration without confirming a configured provider. |
| Skills | Skills are attached to a user's profile; proficiency is stored on the profile-skill pivot and can be created, updated, and removed. | Implemented. |
| Admin | Admin dashboard displays application-wide statistics; an admin can toggle a user's active state. | Implemented, protected by `AdminMiddleware`; this is not a full moderation/CRM console. |
| JSON API | `/api` provides registration/login, dashboard, profile, jobs, resumes, interviews, AI analyses, reports, settings, and skills. Protected endpoints use Sanctum authentication. | Implemented as a separate API surface. Tests verify token-based requests. |
| Notifications and email | A notifications table/model exists and the dashboard layout counts unread notifications. Password reset routes are present. The web job-tracker submission sends separate emails to `JOB_APPLICATION_ADMIN_EMAIL` and the authenticated user's email when configured. Resend transport failures log provider status/type and a redacted error message; the example mailer remains `log`. There is no dedicated `/notifications` web route, and the JSON API job endpoint does not send these emails. | Configure Resend and a verified sender for real delivery. Missing admin email or transport errors produce a visible warning; the tracker entry remains saved. |
| Queues | Queue tables/migration exist. Runtime deployment defaults `QUEUE_CONNECTION=sync`. | Jobs run synchronously unless a real queue backend and worker are added. |
| PWA | Manifest, 192/512 PNG icons, maskable icon, service worker, offline fallback, install UI, and start URL are present after this change. | Installable only on HTTPS (or localhost while developing). The offline page is a connection fallback, not an offline copy of private pages. |

### User types

The database role model shown in the code is `user` and `admin`; registration hard-codes new accounts to `user`. There is no separate `student` role. Students can use the normal user features, but student-specific workflows or permissions are not implemented.

## Architecture

### Backend and frontend

- **Runtime:** PHP `^8.2`; the deployment Dockerfile uses PHP 8.3 with Apache.
- **Framework:** Laravel 12, conventional web middleware/session flow, Eloquent models, migrations, Form Requests, and Blade templates.
- **Browser UI:** Blade pages with Bootstrap, project CSS, Alpine.js, and Vite-built assets.
- **API:** JSON controllers under `/api`, with Sanctum authentication on protected routes.
- **Database:** MySQL is the configured runtime default (`.env.example` and `config/database.php`). The PHPUnit configuration uses an in-memory SQLite database.
- **AI and files:** Gemini is optional; Poppler's `pdftotext` handles PDF text extraction in the Docker image; DOCX content is read from document XML; DomPDF renders resume PDFs.
- **Deployment:** `railway.json` selects the root Dockerfile and checks `/up`. The image builds frontend assets with Node 20 and runs Laravel under Apache/PHP 8.3. The container entrypoint prepares storage, runs migrations and Laravel optimization, then starts Apache.

```mermaid
flowchart LR
    Browser["Browser / installed PWA<br/>Blade pages + Vite assets"] -->|HTTPS web requests + session cookie| Proxy["Railway public networking"]
    Browser -->|JSON + Sanctum bearer token| Api["/api routes"]
    Proxy --> Apache["Docker container<br/>Apache + PHP 8.3"]
    Apache --> Laravel["Laravel 12 bootstrap and router"]
    Laravel --> WebMW["Web middleware<br/>CSRF, session, auth, verified"]
    Laravel --> ApiMW["API middleware<br/>auth:sanctum for protected routes"]
    WebMW --> WebController["Web controllers + Form Requests"]
    ApiMW --> ApiController["API controllers + API resources"]
    WebController --> Models["Eloquent models"]
    ApiController --> Models
    Models --> MySQL[("MySQL<br/>configured runtime default")]
    WebController --> Ai["AI services"]
    ApiController --> Ai
    Ai --> Gemini["Google Gemini API<br/>GEMINI_API_KEY + GEMINI_MODEL"]
    WebController --> Files["Laravel filesystem<br/>resume/profile files"]
    Files --> Storage["Container storage<br/>persist with Railway volume/object storage"]
    Apache --> Static["public/ static assets<br/>manifest, icons, service worker"]
```

### Route and access-control outline

- Web dashboard and user modules use the `web` middleware group and authentication; the route list also includes `EnsureEmailIsVerified`.
- Admin dashboard and user-status toggle routes additionally use `App\Http\Middleware\AdminMiddleware`.
- API routes that return private data use `auth:sanctum`; API register/login are intentionally public.
- Login and registration forms use Laravel's web CSRF protection (`@csrf`).
- The `User` model hides `password` and `remember_token`, casts passwords as hashed, and exposes user relations such as profile/settings, resumes, job applications, builder documents, AI analyses, and interview sessions.
- A resume-builder feature test verifies cross-user access is rejected with 404. Keep applying the same owner-scoped lookup pattern to every private record endpoint.

| Route group | Registered endpoints / controller | What it does |
| --- | --- | --- |
| Public pages | `/`, `/about`, `/features`, `/how-it-works`, `/developer`, `/contact`, terms/privacy, `/sitemap.xml` → `WebsiteController` | Public site, informational pages, contact form, sitemap. |
| Auth | `/login`, `/logout`, `/register`, password reset/confirmation/verification routes → `Auth` controllers | Session login/logout, account creation, reset and related account flows. |
| Google sign-in | `/auth/google`, `/auth/google/callback` → `GoogleController` | Socialite redirect and callback. |
| Dashboard | `GET /dashboard` → `DashboardController@index` | Authenticated user's dashboard. |
| Admin | `/admin/dashboard`, `/admin/users/{id}/toggle` → `AdminController` | Application-wide admin stats and active-state toggle; admin middleware required. |
| Job tracking | `/jobs` GET/POST, `/jobs/{id}` PUT/DELETE → `JobApplicationController` | Add/list/update/delete application records. |
| Uploaded resumes | `/resumes` and `/resumes/{id}` plus download/primary actions → `ResumeController` | Upload/manage private resume records. |
| Resume builder | `/resume-builder` and document create/edit/preview/download/photo/AI routes → `ResumeBuilderController` | Separate structured resume documents and generated output. |
| Resume analysis | `/ai-analysis` GET/POST → `AiResumeAnalysisController` | Web analysis list and submission. |
| Practice | `/interviews` and answer/session routes → `InterviewController` | Interview practice session and answers. |
| Skills/profile/reports | `/skills` → `SkillController`; `/profile` → `ProfileController`; `/reports/overview` → `ReportController` | User profile, skills, settings/profile, progress report. |
| JSON API | `/api/jobs`, `/api/resumes`, `/api/interviews`, `/api/ai/...`, `/api/dashboard`, `/api/profile`, `/api/settings`, `/api/skills`, `/api/reports/overview` → matching `Api*Controller` classes | JSON operations; protected endpoints use Sanctum. |

### Database entities and relationships

The main persisted entities are:

| Entity/table | Purpose / relationship |
| --- | --- |
| `users` | Account, role, password, Google ID, active state, remember token. New registration assigns `role=user`. |
| `profiles` | One profile per user; has the profile's many-to-many skills relationship. |
| `user_settings` | One settings record per new registered user. |
| `resumes` | Uploaded resume metadata and storage path; owned by a user. |
| `resume_builder_documents` | Structured resume-builder documents; owned separately from uploaded resumes. |
| `job_applications` | User-owned application records and tracking fields/status. |
| `ai_analyses` | User-owned analysis results; analysis may refer to a resume. Structured profile, role recommendations, skill gaps, roadmap, and source are stored. |
| `interview_sessions` | User-owned interview practice session and selected role/category/difficulty/status. |
| `interview_questions` / `interview_answers` | Questions and submitted answers associated with practice. |
| `skills` / `profile_skill` | Skills linked to profiles; proficiency is stored on the pivot. |
| `categories` | Shared category data. |
| `notifications` | Stored notifications; the dashboard layout reads unread counts. |
| `contact_messages` | Contact form messages. |
| `activity_logs` | Recorded activity data. |
| `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens` | Laravel session/auth/cache/queue/Sanctum support tables. |

The direct Eloquent relationships confirmed in `app/Models/User.php` include `profile(): HasOne`, `settings(): HasOne`, and `HasMany` relations for resumes, resume-builder documents, job applications, AI analyses, and interview sessions. Tests confirm `Profile::skills()` uses the pivot and reads `proficiency_level`.

```mermaid
erDiagram
    USERS ||--|| PROFILES : has_one
    USERS ||--|| USER_SETTINGS : has_one
    USERS ||--o{ RESUMES : owns
    USERS ||--o{ RESUME_BUILDER_DOCUMENTS : owns
    USERS ||--o{ JOB_APPLICATIONS : tracks
    USERS ||--o{ AI_ANALYSES : owns
    RESUMES o|--o{ AI_ANALYSES : analyzed_by
    USERS ||--o{ INTERVIEW_SESSIONS : practices
    INTERVIEW_SESSIONS ||--o{ INTERVIEW_QUESTIONS : includes
    INTERVIEW_QUESTIONS ||--o{ INTERVIEW_ANSWERS : answered_by
    PROFILES }o--o{ SKILLS : profile_skill
    USERS ||--o{ SESSIONS : session_user
```

## Authentication and session audit

1. Guest requests to `/dashboard` or a protected module are redirected to login by Laravel's authentication middleware.
2. Registration validates the form, hashes the password, creates a `user` account plus profile/settings, dispatches `Registered`, and redirects to login; it does not auto-login the new account.
3. `LoginRequest` validates email/password and rate-limits attempts (five attempts per throttle key). `Auth::attempt` receives the form's Remember Me boolean.
4. On successful login, `AuthenticatedSessionController` regenerates the session ID and redirects to the intended destination, falling back to `/dashboard`.
5. Session data is not stored in `localStorage`; web auth uses Laravel's session guard/cookie. Logout logs out the guard, invalidates the session, regenerates the CSRF token, and (updated here) returns to `/login`.
6. Session lifetime defaults to 120 minutes and `expire_on_close` defaults false. Reopening the installed app can reuse an unexpired cookie/session. Checking Remember Me lets Laravel use its remember token to restore login beyond the ordinary session; without it, an expired session returns the user to login.
7. Session cookies are HttpOnly and SameSite=Lax by default. This change defaults the Secure flag to true when `APP_ENV=production`; set `SESSION_SECURE_COOKIE=true` explicitly on Railway. HTTPS is required for secure cookies and service workers.
8. The PWA's `/dashboard` start URL is protected. A user who logs out or has no valid session is never granted dashboard access.
9. Admin routes require authentication and the `admin` alias; `AdminMiddleware` checks `User::isAdmin()`. Normal registration cannot select the admin role.
10. The web middleware group protects form POSTs with CSRF. API endpoints use Sanctum rather than the browser session flow.

**Verification caveat:** routes include Laravel's `verified` middleware, but the inspected `User` class does not implement `MustVerifyEmail`; do not claim email verification is enforced without making that model change and validating email-delivery configuration.

## PWA audit and installation

### Installability checklist

| Requirement | Result |
| --- | --- |
| Manifest | `public/site.webmanifest`, linked in the public, guest, app, and dashboard layouts. |
| App name | `CareerPilot AI`; short name `CareerPilot`. |
| Icons | Existing 192×192 and 512×512 PNGs; 512px is also declared maskable. The artwork has a solid background suitable for masking. |
| Theme/background | Theme `#0f172a`, background `#f5efe9`; layout theme metadata is aligned to the manifest. |
| Display | `standalone`, with a display override and portrait preference. |
| Start URL/scope | `/dashboard` / `/`. `/dashboard` is protected, so a first-time launch gets the login flow. |
| Service worker | Registered from `/sw.js` on secure contexts. It caches the offline page and public static assets only. |
| Offline | Failed navigations display `public/offline.html`. Private HTML, authenticated API responses, and uploaded files are deliberately not cached. |
| Install UI | Shared installer is available in public, guest, app, and dashboard layouts. Chromium's `beforeinstallprompt` is exposed through a user-click button; iOS gets Safari instructions. |
| HTTPS | Required outside localhost. Use Railway's HTTPS domain/custom domain. |
| Responsive UI | Existing breakpoints were smoke-tested at 320, 390, 768, and 1365 CSS pixels; the login page had no horizontal overflow. Test the dashboard on physical devices before release. |

### Install instructions

- **Android Chrome:** Open the HTTPS CareerPilot URL. Tap the in-page **Install CareerPilot** affordance and then **Install app** if Chrome exposes its native prompt. Alternatively, use Chrome's menu → **Install app** / **Add to Home screen**.
- **iPhone Safari:** Open the HTTPS URL in Safari, tap **Share**, then **Add to Home Screen**. iOS does not use Chrome's `beforeinstallprompt` event.
- **Desktop Chrome:** Open the HTTPS URL. Use the in-page install affordance if the native prompt is available, or Chrome's install icon/menu → **Install CareerPilot**.

After installation, launch goes to `/dashboard`. If the Laravel session is valid, the user sees their dashboard. Otherwise Laravel redirects to login. Logout and session expiry remain server-controlled; the service worker does not persist authentication.

### PWA files changed

- `public/site.webmanifest`: app labels and `/dashboard` start URL.
- `public/sw.js`: precaches the offline page/icons, updates public static asset cache network-first, deletes old CareerPilot static caches, and gives navigations a non-sensitive offline fallback.
- `public/offline.html`: static retry/help page.
- `resources/js/app.js`: shared service-worker registration and install-prompt behavior.
- `resources/views/partials/pwa-install.blade.php`: shared install instructions/button.
- `resources/css/pages/pwa-install.css`: responsive installer styling.
- `resources/views/layouts/{public,guest,app,dashboard}.blade.php`: manifest/meta/installer integration.
- `resources/css/pages/{public,auth,app,dashboard}.css`: shared stylesheet import.

## Railway deployment notes

The committed `railway.json` selects the root `Dockerfile` and configures `/up` as its health check. The Dockerfile's own entrypoint performs runtime setup/migrations/optimization; the Docker command starts `apache2-foreground`. Do not replace this with `php artisan serve` in production.

The current image builds Vite assets with Node 20, installs PHP 8.3 Apache extensions including `pdo_mysql`, installs Composer production dependencies, installs Poppler, and runs Laravel from Apache. The application defaults to MySQL. The runtime environment should include at least:

```text
APP_NAME=CareerPilot AI
APP_ENV=production
APP_DEBUG=false
APP_KEY=<stable secret generated once with php artisan key:generate --show>
APP_URL=https://<your-railway-domain>
DB_CONNECTION=mysql
DB_HOST=<private MySQL host>
DB_PORT=3306
DB_DATABASE=<database>
DB_USERNAME=<user>
DB_PASSWORD=<secret>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
```

Use Railway variable references to map the database service's private host and credentials into Laravel's `DB_*` names. Keep app and DB in the same Railway project/region. The entrypoint runs `php artisan migrate --force --no-interaction`, so migrations run during container startup. Resume/profile files use local Laravel storage; attach a persistent volume at the storage path or move uploads to object storage before treating this as durable production storage. A Railway volume has a cost and constrains replicas.

For job-application emails, set `MAIL_MAILER=resend`, `RESEND_API_KEY` (as a Railway secret), `MAIL_FROM_ADDRESS` to an address on a domain verified with Resend, and `JOB_APPLICATION_ADMIN_EMAIL` to your inbox. `MAIL_FROM_NAME` can remain `CareerPilot AI`. The Resend PHP client is included as a Composer dependency. Never put the API key in Git or a committed environment file.

### GitHub-to-Railway setup for the current MySQL image

1. Push the project to GitHub. In Railway, create a project from that GitHub repository and authorize deployments from the branch you use. The checked-in `railway.json` selects the repository-root `Dockerfile`; do not replace the Docker build/start command with `php artisan serve`.
2. Add a MySQL service that Railway can reach (for example, a compatible Railway database template or an external MySQL service). Keep it in the same project/region where possible. This is the least-change path because the current image has `pdo_mysql` and the app defaults to MySQL.
3. Add the environment variables above to the Laravel service. Generate `APP_KEY` once, keep it stable between deploys, and use Railway's private database host/credentials as variable references rather than copying secrets into Git. Set `APP_URL` to the final HTTPS domain and `SESSION_SECURE_COOKIE=true`.
4. Configure durable uploads before real users upload files: mount a Railway volume at `/var/www/html/storage` or configure object storage. The Docker image creates the storage directories and public storage symlink, but the container's writable layer alone is not durable.
5. Deploy and wait for the `/up` health check. The image's actual start command is `apache2-foreground`; its entrypoint validates required settings, creates storage paths, runs `php artisan storage:link`, applies migrations, optimizes Laravel, then starts Apache on Railway's `PORT`.
6. Smoke-test registration/login/logout, a protected dashboard request, resume upload/download after a redeploy, and database connectivity. Review deployment logs for migration or missing-environment-variable errors.

The Docker image installs PHP extensions `bcmath`, `exif`, `gd`, `intl`, `mbstring`, `opcache`, `pdo_mysql`, and `zip`; it also includes Poppler's `pdftotext`. Composer installs the locked production dependencies with `--no-dev` and optimized autoloading. No separate queue worker is started.

**PostgreSQL compatibility warning:** `config/database.php` contains Laravel's `pgsql` connection, but the current Dockerfile installs `pdo_mysql`, not `pdo_pgsql`, and the example app configuration is MySQL. For a Railway PostgreSQL service, add `libpq-dev` and the `pdo_pgsql` PHP extension to the Docker build, set `DB_CONNECTION=pgsql`, and map Railway `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, and `PGPASSWORD` into Laravel's `DB_*` variables. Then run migrations and tests against PostgreSQL before deploying. The ER flowchart above shows the currently configured MySQL runtime, not a claim that PostgreSQL is already wired up.

Railway's pricing changes. At the time this audit was prepared, its pricing page described a Free plan with a monthly usage credit and sleeping services, while managed databases start on Hobby. Hobby was listed at $5/month with $5 of included usage, before any usage beyond that. Check [Railway pricing](https://railway.com/pricing) before choosing a plan; a database plus a persistent upload volume can exceed the included credit.

## Workflow diagrams

### 1. Overall application architecture

See the architecture and ER diagrams above. This request/response view summarizes how Laravel components meet:

```mermaid
flowchart TD
    User["Job seeker / admin"] --> Browser["Mobile or desktop browser"]
    Browser --> Web["Blade web routes"]
    Browser --> Api["JSON API routes"]
    Web --> Auth["Web session, CSRF, auth middleware"]
    Api --> Sanctum["Sanctum token middleware"]
    Auth --> Controllers["Web controllers + validation"]
    Sanctum --> ApiControllers["API controllers"]
    Controllers --> Eloquent["Eloquent models"]
    ApiControllers --> Eloquent
    Eloquent --> DB[("MySQL default")]
    Controllers --> AI["Resume/interview services"]
    AI --> Gemini["Gemini, if configured"]
    Controllers --> Local["Local resume/profile storage"]
    Browser --> PWA["Manifest + service worker + offline fallback"]
```

### 2. Registration and login

```mermaid
flowchart TD
    Form["Register form with CSRF token"] --> Validate["Validate name, unique email, password, confirmation, terms"]
    Validate --> User["Create user with hashed password and role=user"]
    User --> Defaults["Create profile and settings"]
    Defaults --> LoginPage["Redirect to login"]
    LoginForm["Login form + optional Remember Me"] --> LoginRequest["LoginRequest validation + rate limiter"]
    LoginRequest --> Attempt{"Auth::attempt succeeds?"}
    Attempt -->|No| Error["Return validation error"]
    Attempt -->|Yes| Regenerate["Regenerate Laravel session ID"]
    Regenerate --> Intended["Redirect to intended URL or /dashboard"]
```

New registration does not automatically authenticate the account. Google OAuth is a separate Socialite callback path.

### 3. Authentication and dashboard redirection

```mermaid
flowchart TD
    Start["Installed PWA starts at /dashboard"] --> Session{"Valid Laravel session/remember cookie?"}
    Session -->|Yes| Dashboard["Authenticated user's dashboard"]
    Session -->|No| Login["Auth middleware redirects to login"]
    Login --> PostLogin["Successful login regenerates session"]
    PostLogin --> Dashboard
    Dashboard --> Close["Close/reopen app before session expires"]
    Close --> Session
    Dashboard --> Logout["POST /logout with CSRF"]
    Logout --> Invalidate["Logout guard, invalidate session, rotate CSRF token"]
    Invalidate --> LoginPage["Redirect to /login"]
```

No password, session ID, or API token is saved in browser localStorage by the web UI.

### 4. Student/user dashboard workflow

```mermaid
flowchart TD
    Login["Authenticated user"] --> Home["GET /dashboard"]
    Home --> Identity["Load current user's profile and settings"]
    Home --> Metrics["Aggregate current user's resumes, applications, interviews, analyses"]
    Home --> Nav["Open module"]
    Nav --> Jobs["Job application tracker"]
    Nav --> Resume["Uploaded resumes / resume builder"]
    Nav --> AI["Resume analysis"]
    Nav --> Skills["Profile skills"]
    Nav --> Interview["Interview practice"]
    Nav --> Reports["Progress report"]
```

The product has a normal `user` role rather than a separate student role.

### 5. Job application workflow

```mermaid
flowchart TD
    User["User fills Add Job Application form"] --> Request["POST /jobs"]
    Request --> Validate["Validate application fields"]
    Validate --> Owner["Associate record with authenticated user"]
    Owner --> Save["Persist job_applications row"]
    Save --> List["GET /jobs displays recent tracking"]
    List --> Change["PUT /jobs/{id} updates tracked record"]
    List --> Delete["DELETE /jobs/{id} removes tracked record"]
```

This is manual application tracking; there is no external job-board search API in the registered route list.

### 6. AI features and request processing

```mermaid
flowchart TD
    User["Upload/select resume and optional target role"] --> Web["POST /ai-analysis or POST /api/ai/resume-analysis"]
    Web --> Validate["Validate user-owned resume/input"]
    Validate --> Extract["Extract TXT/DOCX/PDF text"]
    Extract --> Key{"Gemini API key configured?"}
    Key -->|Yes| Gemini["Send extracted text to Google Gemini"]
    Key -->|No| Local["Use labeled local resume-based analysis"]
    Gemini -->|Valid JSON| Shape["Validate and normalize profile, scores, roles, skills, roadmap"]
    Gemini -->|Quota, network, or invalid response| Error["Show a clear error; do not save a failed analysis"]
    Local --> Shape
    Shape --> Save["Persist ai_analyses for the user"]
    Save --> Result["Render analysis / return JSON"]
```

PDF text extraction depends on Poppler; DOCX text is read from document XML. Scanned PDF OCR is not implemented.

### 7. Admin dashboard workflow

```mermaid
flowchart TD
    Request["GET /admin/dashboard or POST /admin/users/{id}/toggle"] --> Auth["Authenticate user"]
    Auth --> AdminCheck{"User::isAdmin()?"}
    AdminCheck -->|No| Deny["403 Access denied"]
    AdminCheck -->|Yes| Admin["AdminMiddleware allows request"]
    Admin --> Stats["AdminController aggregates application-wide stats"]
    Admin --> Toggle["AdminController toggles target user's active state"]
    Stats --> View["Render admin dashboard"]
```

Admin routes also sit behind the normal authenticated web stack. Only the admin role sees these routes.

### 8. Database interaction

```mermaid
sequenceDiagram
    participant B as Browser/API client
    participant R as Laravel route + middleware
    participant C as Controller/Form Request
    participant M as Eloquent model/relation
    participant D as MySQL default
    B->>R: HTTP request (CSRF session or Sanctum token)
    R->>R: Authenticate and authorize
    R->>C: Dispatch validated request
    C->>M: Query through current user's relation
    M->>D: SQL read/write
    D-->>M: Rows
    M-->>C: Models/collections
    C-->>B: Blade response or JSON
```

Migrations define the schema; `php artisan migrate --force` runs in the current container entrypoint. Tests use SQLite in memory, so a production MySQL (or proposed PostgreSQL) deploy should also be smoke-tested against its actual engine.

### 9. Email and notification workflow

```mermaid
flowchart TD
    PasswordReset["User requests password reset"] --> LaravelAuth["Laravel password broker"]
    LaravelAuth --> Mail["Laravel mail transport"]
    Mail --> Default["Current example: MAIL_MAILER=log"]
    Mail --> Provider["Configured SMTP/provider in production"]
    Contact["POST /contact"] --> ContactHandler["Contact form controller"]
    ContactHandler --> Messages[("contact_messages")]
    JobForm["Authenticated user saves job tracker entry"] --> JobMail["Send separate admin and applicant emails"]
    JobMail --> AdminTo["JOB_APPLICATION_ADMIN_EMAIL"]
    JobMail --> ApplicantTo["Authenticated user's email"]
    AdminTo --> Resend["Resend mail transport, when configured"]
    ApplicantTo --> Resend
    NotificationRows[("notifications rows")] --> Unread["Dashboard layout counts unread rows"]
    Queue["Queue connection: sync"] -. "no separate worker by default" .-> Mail
```

The example configuration logs mail instead of delivering it. Configure and test SMTP/provider secrets before claiming that production email is delivered. A queue worker is not started by the Docker command.

### 10. PWA installation and reopening

```mermaid
flowchart TD
    Visit["Visit HTTPS CareerPilot"] --> Manifest["Browser reads manifest and 192/512 icons"]
    Visit --> Worker["Register /sw.js"]
    Worker --> StaticCache["Cache offline page and public static files"]
    Install["Install from browser prompt/menu"] --> AppIcon["Home-screen/app-list icon"]
    AppIcon --> Start["Launch /dashboard"]
    Start --> Session{"Laravel session still valid?"}
    Session -->|Yes| OwnDashboard["Own authenticated dashboard"]
    Session -->|No| Login["Laravel sends user to /login"]
    Logout["Logout"] --> Login
    Offline["Network unavailable"] --> Fallback["Static offline page; no private data served"]
```

## Incomplete items and recommendations

1. **Email verification:** implement `MustVerifyEmail` only if verification is a product requirement; configure mail first and test the actual link flow.
2. **Job discovery:** current jobs are saved application records, not imported/searchable listings from an external API.
3. **Durable file uploads on Railway:** local `storage` is not durable without a mounted volume/object storage. Test resume/profile-file restore after redeploy.
4. **PostgreSQL:** not ready in the current Docker image; enable `pdo_pgsql` and test migrations before selecting Railway Postgres. Current diagram/default is MySQL.
5. **Queues and email:** default queue is synchronous and mail defaults to log. Add a worker/provider only if asynchronous jobs or real mail are needed.
6. **Offline behavior:** only the static fallback and public assets are offline. Private dashboards and APIs intentionally require the network.
7. **AI dashboard assertion:** full suite currently fails `tests/Feature/ResumeIntelligenceTest.php:58`, which expects `Recommended Job Profiles` on `/dashboard` after a saved analysis. This is separate from the PWA/auth edits; investigate whether the expectation or dashboard integration is stale before claiming that particular card works.
8. **Test environment warnings:** this checkout has no `.env` (ignored by Git), so Laravel test runs emit warnings while trying to read it. The focused assertions still execute with a temporary `APP_KEY`; never commit a real key.

## Files changed for this task

### PWA

- `public/site.webmanifest`
- `public/sw.js`
- `public/offline.html` (new)
- `resources/js/app.js`
- `resources/views/partials/pwa-install.blade.php` (new)
- `resources/css/pages/pwa-install.css` (new)
- `resources/views/layouts/public.blade.php`
- `resources/views/layouts/guest.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/dashboard.blade.php`
- `resources/css/pages/public.css`
- `resources/css/pages/auth.css`
- `resources/css/pages/app.css`
- `resources/css/pages/dashboard.css`

### Authentication

- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — logout now redirects to login after session invalidation.
- `config/session.php` — Secure cookie defaults on in production.
- `tests/Feature/Auth/AuthenticationTest.php` — verifies protected dashboard, session continuity across requests, Remember Me input, and logout access removal.

### Email notifications

- `app/Http/Controllers/JobApplicationController.php`, `app/Mail/JobApplicationSubmitted.php`, `resources/views/emails/job-application-submitted.blade.php`, `config/mail.php`, and `.env.example` — send admin/applicant mail on the web job form and document the Resend settings.
- `composer.json` / `composer.lock` — add the Resend PHP client required by Laravel's Resend transport.
- `tests/Feature/UserModulesTest.php` — verifies both recipients, email rendering, and the missing-admin warning.

### Documentation

- `docs/CAREERPILOT_PROJECT_AUDIT.md` — verified application audit, route/data maps, diagrams, PWA/auth/deployment findings, and test caveats.
- `interview-prep/CareerPilot-AI-Interview-Questions-and-Answers.md` — interview pitches and 30 source-based Q&As.
- `README.md` — links to the audit and interview guide.

## Verification performed

- `php artisan test --filter=AuthenticationTest`: assertions passed (the test runner reports warnings because this checkout has no `.env` file).
- `APP_KEY=<temporary test key> php artisan test --filter=UserModulesTest`: all 24 tests completed with 125 assertions and no failures; warnings are caused by this checkout having no `.env` file.
- `APP_KEY=<temporary test key> php artisan test --filter='job_application_submission|resend_failure'`: all 3 email-notification tests passed (20 assertions), covering both recipients, admin configuration gaps, saved records after provider failure, provider status/error logging, and secret redaction.
- `vendor/bin/pint --test` on the changed PHP files and `composer validate --no-check-publish`: passed.
- Full `php artisan test`: 1 failure, 74 warnings, 383 assertions; the failure is the existing AI dashboard text expectation described above.
- Vite production build: passed with Node 20.19 (the host's default Node 10 is below the project's declared Node requirement).
- JavaScript syntax and manifest JSON: passed.
- `APP_ENV=production php artisan config:show session.secure`: `true`.
- Browser smoke test on login at 320, 390, 768, and 1365 CSS pixels: no horizontal overflow; install UI was visible.
- Browser test confirmed `/sw.js` registered on a secure localhost context, static precache contained only offline/icon files, and offline navigation displayed “You're offline”.
- Static responses: manifest 200 (`application/manifest+json`), service worker 200 (`application/javascript`), offline page 200 (`text/html`).
