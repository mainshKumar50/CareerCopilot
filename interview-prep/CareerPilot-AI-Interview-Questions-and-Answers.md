# CareerPilot AI: Laravel Developer Interview Preparation

This guide is written against the current repository. It distinguishes actual behavior from unfinished integrations so you can explain the project without overstating it.

## One-minute introduction

> I built CareerPilot AI, a Laravel 12 application that helps job seekers manage their career workflow in one place. Users can maintain a profile and skills, upload resumes, create a structured resume, track job applications they enter, practice interviews, and analyze resume content. The UI is server-rendered with Blade and Vite, while the project also exposes a separate Sanctum-protected JSON API. Resume analysis sends extracted resume text directly from the Laravel backend to Google's Gemini API when configured; without a key it uses a labeled local analysis, and provider failures are surfaced rather than saved as successful results. Laravel handles authentication, validation, sessions, and data access; user records are tied to the authenticated account, and admin routes have a separate role middleware. I also made the site installable as a PWA with a protected dashboard start route and a non-sensitive offline fallback. The runtime currently defaults to MySQL, and the app is packaged for Railway with a Dockerfile.

## Three-minute explanation

> CareerPilot AI is a career-management web application for job seekers, students, and early-career professionals. It addresses a practical problem: resumes, job applications, skills, and interview preparation are often kept in separate tools. The project gives a user one account and dashboard for those activities.
>
> The backend is Laravel 12 on PHP 8.2 or newer. It follows Laravel's MVC approach: routes dispatch to module controllers, Form Requests or controller validation check inputs, Eloquent models persist data, and Blade renders the pages. The frontend is Blade with Bootstrap and project CSS, Alpine.js, and Vite. The web UI uses Laravel's session guard and CSRF middleware. There is also a JSON API whose protected endpoints use Sanctum tokens.
>
> A registered user receives the normal `user` role, profile, and settings. The dashboard reads that user's own records, including applications, resumes, analyses, and interviews. Job applications are manually entered tracking records; they are not scraped or fetched from an external job board. Admins have a separate protected dashboard for application-wide statistics and can toggle user active status.
>
> Resume files can be analyzed. The application extracts text from supported formats: PDF extraction uses Poppler, DOCX is read from its XML, and text files are read as text. When `GEMINI_API_KEY` is configured, the AI service sends up to 30,000 characters to the model configured with `GEMINI_MODEL` using Laravel's HTTP client. It validates the JSON response before saving a profile, score rationale, role recommendations, skill gaps, and a 30/60/90-day roadmap. If no key is configured, it can save a clearly labeled local analysis; API errors are shown and do not create a false successful result. Scanned PDFs are not OCR-processed. The resume builder is a separate structured-document workflow and can render a PDF using DomPDF. Interview practice stores sessions, questions, and submitted answers.
>
> For production, the current Railway config builds the root Dockerfile, which builds Vite assets and runs Laravel on PHP 8.3 Apache. The health endpoint is `/up`; the container entrypoint runs migrations and optimization before Apache starts. The runtime is configured for MySQL, database-backed sessions, file cache, and synchronous queues. On Railway I would keep secrets in variables, enable Secure cookies over HTTPS, and attach durable storage or use object storage for uploaded files. The PWA starts at `/dashboard`, so a valid Laravel session resumes the user's own dashboard; expired or logged-out sessions go through Laravel's login flow. The service worker does not cache private pages.

## Dashboard walkthrough for a live interview demo

After signing in, I would explain that the regular dashboard is for the authenticated `user` account and shows that user's own career records. The sidebar pages have these purposes:

| Page | Purpose | What I would show |
| --- | --- | --- |
| Dashboard | Personal career overview | Application, resume, interview, and progress summaries for the signed-in user. |
| My Profile | Maintain profile information | Show the user's profile details and profile image controls. |
| My Skills | Manage skills | Add/edit/remove skills and set proficiency on the profile-skill relationship. |
| My Resumes | Store resume files | Upload PDF, DOCX, or TXT; optionally enter a title; review file type/date/size; download or delete files; identify the primary resume. The screenshot's upload area shows a 5 MB limit. |
| Job Applications | Track applications entered by the user | Add a company and job title, choose a status, then update the record as the application progresses. This is a tracker, not a job board and not an application-submission service for employers. |
| Interview Practice | Practice interview answers | Start a session with a role, category, and difficulty; review saved questions and submit answers. |
| AI Analysis | Review resume feedback | Select/upload a resume, compare it with optional target-role details, and review the saved Gemini/local report, skills, recommendations, and 30/60/90-day roadmap. |
| Progress Reports | Review personal activity | Show progress based on the user's existing career records. |
| Notifications | Notification navigation item | The code has notification storage and an unread count, but no dedicated notification inbox route was found. Explain this as incomplete rather than claiming an inbox works. |
| Settings | Manage account settings | Show the account/security settings that are present in the authenticated UI. |

An admin is a different authorization case. The admin dashboard and user-status action require a signed-in account with the `admin` role and `AdminMiddleware`; normal registration assigns the `user` role. The admin view contains application-wide statistics and a basic active-state toggle, not a complete moderation console.

### A simple end-to-end demo

1. Sign in and point out that `/dashboard` is protected by Laravel authentication.
2. Open **My Profile** and **My Skills** to show the user's profile data and skill proficiency.
3. Open **My Resumes**. Upload a resume, show its stored metadata, then explain that analysis is a separate action.
4. Open **AI Analysis**, explain that the backend sends extracted resume text directly to Google Gemini when configured, and point out the score rationale, role matching, skill gaps, and roadmap. The local fallback is only used when no Gemini key is configured; provider failures are visible and are not saved as successful analyses.
5. Open **Job Applications** and add a sample tracker record. Explain that this records a job the user applied to elsewhere; it does not search for or submit to jobs.
6. If Resend has been configured, explain that saving the tracker entry sends separate emails to the admin inbox and the signed-in user. Mail failures do not remove the saved database record.
7. Open **Interview Practice**, create a practice session, and then show **Progress Reports**.
8. Point out the PWA install panel. The app launches at protected `/dashboard`; an expired or logged-out session must authenticate again.

### Explain the resume page in the supplied screenshot

The page heading is **My Resumes**. Its upload panel accepts a resume file, offers an optional resume title, and the screenshot displays PDF/DOCX/TXT support and a maximum size of 5 MB. After upload, the file appears in the user's list with file type, upload date, size, and a primary indicator when applicable. The action buttons provide file download and deletion. This page stores the file; **AI Analysis** is the separate feature that processes resume text. The visible install panel is a PWA shortcut, not part of resume processing.

## Why I developed it / real-world problem

- Job seekers often split resume versions, application tracking, skill gaps, and interview prep among several files and services.
- CareerPilot centralizes those tasks into one account and makes progress visible.
- It gives a structured place to record job applications and interview practice rather than claiming to be a job board.
- Resume analysis can turn extracted resume text into evidence-based role suggestions and a learning plan using Google Gemini; local fallback is available if no Gemini key is configured.
- The target audience is job seekers broadly. The code defines `user` and `admin` roles, not a distinct student role.

## Technologies and architecture

- PHP 8.2+; Railway image uses PHP 8.3.
- Laravel 12, Eloquent, Blade, Form Requests, and Laravel web/session middleware.
- Bootstrap, application CSS, Alpine.js, Vite, and JavaScript.
- MySQL is the runtime default; the PHPUnit suite uses in-memory SQLite.
- Laravel Sanctum for protected API requests; Socialite for optional Google sign-in.
- Google Gemini Developer API for resume analysis (`GEMINI_API_KEY`, `GEMINI_MODEL=gemini-3.5-flash-lite`); Poppler for PDF text extraction; DomPDF for generated resume PDFs.
- Dockerfile + Apache deployment selected by `railway.json`; `/up` is the configured health check.

See [the project audit and flowcharts](../docs/CAREERPILOT_PROJECT_AUDIT.md) for verified features, diagrams, PWA details, database map, and deployment caveats.

## Database relationship explanation

- A user has one profile and one settings record.
- A user has many uploaded resumes, resume-builder documents, job applications, AI analyses, and interview sessions.
- Profiles and skills use a many-to-many pivot; skill proficiency is stored on the pivot.
- An AI analysis belongs to a user and can refer to a resume.
- Interview sessions contain question/answer data.
- Laravel support tables include sessions, password-reset tokens, cache/locks, queues, and Sanctum personal access tokens.
- Migrations define the schema; tests use SQLite in memory, so production database compatibility should be verified against MySQL (or PostgreSQL only after adding its PHP PDO driver).

## Authentication, jobs, AI, API, mail, and deployment

- **Authentication:** registration hashes passwords and fixes the role to `user`; login uses Laravel's session guard, rate limiting, optional Remember Me, and session-ID regeneration. Logout invalidates the session and returns to login. Production defaults Secure cookies on; Railway should set `SESSION_SECURE_COOKIE=true` and HTTPS.
- **Job applications:** the user submits a form with company, title, status, location, job type, dates, URL, salary, and notes. Laravel stores the record for that user; the jobs page shows tracking. No external job-search provider is currently registered.
- **AI:** the user selects/uploads a resume and optional job context. The app extracts at most 30,000 characters, calls Gemini directly when configured, validates normalized JSON, and saves a user-owned `AiAnalysis`. If Gemini is not configured it can save a labeled local report; quota, auth, invalid-response, and network failures are shown and do not save fallback results. Scanned-image OCR is not implemented.
- **API integration:** `/api/login` and `/api/register` return JSON auth data; private API endpoints use `auth:sanctum`. The API is a separate surface; do not claim the Blade UI stores bearer tokens in localStorage.
- **Email:** a successful web job-tracker submission sends separate messages to the configured site-admin address and the signed-in user's account email. For real delivery, configure `MAIL_MAILER=resend`, `RESEND_API_KEY`, a Resend-verified `MAIL_FROM_ADDRESS`, and `JOB_APPLICATION_ADMIN_EMAIL`; `.env.example` keeps `MAIL_MAILER=log` for safe local defaults. Password reset routes exist, but verification routes are not enforced because `User` does not implement `MustVerifyEmail`. The JSON API job endpoint does not send the tracker emails.
- **Notifications and queues:** a `notifications` table/model exists and the dashboard layout counts unread records. There is no dedicated notifications web route in the route list. Queue tables exist, but `QUEUE_CONNECTION=sync` means queued work runs synchronously, and the production container command does not start a worker.
- **Railway:** `railway.json` selects the Dockerfile and `/up` health check. The Docker image builds Vite assets with Node 20, runs PHP 8.3 Apache, and uses `pdo_mysql`. The entrypoint runs migrations and Laravel optimization before `apache2-foreground`. MySQL is the current default. For PostgreSQL, add `libpq-dev` + `pdo_pgsql`, set `DB_CONNECTION=pgsql`, map Railway `PG*` variables into Laravel `DB_*`, and test migrations. Uploaded files need a Railway volume or object storage to survive container replacement.
- **Security:** Laravel sessions/cookies, password hashing, CSRF, login rate limiting, auth middleware, admin role checks, and Sanctum protect the relevant flows. Private pages are not cached by the PWA service worker.

## Challenges and honest answers

**Challenge: keeping user records private.**
I used user-owned Eloquent relations and protected routes, and the resume-builder feature test checks that one user cannot open another user's document. I would continue applying owner-scoped lookups to every ID-based API endpoint.

**Challenge: AI availability.**
The AI provider is optional, so the project has a local resume-analysis fallback and records the analysis source. I tested both the configured/failure and no-key paths. For production I would also monitor provider timeouts and cost.

**Challenge: durable deployment storage.**
Container filesystems can disappear when a service is replaced. The current app uses local Laravel storage for uploaded files, so Railway needs a persistent volume or object storage. I would verify upload/download behavior after a redeploy.

**Challenge: PWA security and offline behavior.**
I made the app launch into the authenticated route, retained Laravel session authentication, and limited the worker cache to static assets and a generic offline page. That avoids returning stale private dashboards after logout.

**Known test follow-up:** the full suite currently has one failure at `tests/Feature/ResumeIntelligenceTest.php:58`: it expects “Recommended Job Profiles” on `/dashboard` after an AI analysis. Mention this as an identified test gap, not as a verified working dashboard card, until the expectation or page integration is reconciled.

## 30 technical interview questions and answers

### Laravel routes and controllers

**1. How does a request reach a page in Laravel?**
The route maps an HTTP method and URL to a controller. For example, `GET /dashboard` maps to `DashboardController@index`; middleware runs before the controller, and the controller returns a Blade view.

**2. What is the difference between a route and a controller?**
A route declares where a request goes. A controller performs the request's application work. CareerPilot keeps public pages in `WebsiteController` and modules such as job tracking and resumes in their own controllers.

**3. Why use a Form Request?**
A Form Request groups validation and request authorization instead of putting every rule in a controller. CareerPilot uses requests such as `LoginRequest`, `JobApplicationRequest`, and `ResumeRequest`.

**4. What is middleware?**
Middleware checks or transforms a request before the controller. CareerPilot uses Laravel's `auth` middleware for private pages, Sanctum authentication for private API routes, and its own `admin` alias for admin routes.

### Authentication and authorization

**5. How does browser login work?**
`LoginRequest` validates email/password and rate-limits attempts. It calls `Auth::attempt` with the Remember Me checkbox, and `AuthenticatedSessionController` regenerates the session ID before redirecting to the intended URL or dashboard.

**6. What happens when someone logs out?**
The web guard logs out, the session is invalidated, the CSRF token is regenerated, and the user is redirected to `/login`. A later request to `/dashboard` is unauthenticated and is redirected to login.

**7. What does Remember Me do?**
The login form sends a boolean to Laravel's session guard. When selected, Laravel can use its remember token/cookie to restore authentication beyond the regular session lifetime. The application does not put passwords or browser session tokens in localStorage.

**8. How is a dashboard protected?**
`/dashboard` is behind Laravel's authentication middleware. The PWA's start URL is `/dashboard`, so an unauthenticated first launch is sent to login rather than exposing the dashboard.

**9. How are admin permissions different from user authentication?**
Authentication proves who the user is. `AdminMiddleware` then checks `User::isAdmin()` and returns 403 otherwise. The role is set to `user` by normal registration, so a public registration request cannot choose `admin`.

**10. How is CSRF handled?**
Browser forms include `@csrf` and use Laravel's web middleware, which validates the CSRF token for state-changing requests. API clients use their API auth mechanism instead of the browser form flow.

### Eloquent, data, and validation

**11. Give examples of Eloquent relationships in this project.**
`User` has one profile and settings, and has many resumes, job applications, resume-builder documents, AI analyses, and interview sessions. A profile is connected to multiple skills through a pivot table.

**12. Why use a pivot table for profile skills?**
A profile can have many skills and each skill can belong to many profiles. The `profile_skill` table stores that link plus user-specific proficiency data such as `proficiency_level`.

**13. What do migrations do?**
Migrations are version-controlled PHP descriptions of schema changes. CareerPilot has migrations for users/sessions, resumes, job applications, AI analyses, interview data, profile skills, notifications, and builder documents. Deployment runs `php artisan migrate --force`.

**14. How do you validate a job application?**
The web flow uses the job application request/controller path. It validates fields such as company, title, status, and date before creating or updating a record associated with the authenticated user.

**15. How do you avoid leaking another user's record?**
Use an owner-scoped query/relation rather than a global `Model::find($id)`, then return 404/deny if the record isn't owned. The resume-builder feature test checks that another user's document ID returns 404; I would apply the same check to every private web/API endpoint.

### Jobs, resumes, and AI

**16. Is CareerPilot a job board?**
No. The verified job module stores and tracks applications a user enters. The route list does not show an external job-search provider or listing import integration.

**17. How are uploaded resumes processed?**
The resume is validated and stored with metadata. PDF text extraction uses Poppler's `pdftotext`; DOCX text is read from its XML; plain text is read directly. Scanned-image OCR is not implemented.

**18. How does the AI analysis flow work?**
The authenticated user selects an owned resume and optional target role/job description. Laravel extracts the actual file's text, sends it server-to-server to the configured Google Gemini model, validates the JSON, and saves a user-owned `AiAnalysis` with score rationale, profile, five evidence-based role suggestions, skill gaps, and 30/60/90-day roadmap. If no API key is configured, a labeled local report is available. Gemini API failures are displayed and do not save a false fallback result.

**19. What does `GEMINI_API_KEY` control?**
It authenticates Laravel's server-side request to the Google Gemini Developer API. `GEMINI_MODEL` selects the model; the default `gemini-3.5-flash-lite` is a currently listed stable free-tier model, though Google project access and quotas still apply. Neither value is exposed to browser JavaScript.

**20. How does the JSON API authenticate?**
The API registration/login endpoints return JSON auth data, and protected routes use `auth:sanctum`. Tests create a Sanctum token and send it as a bearer token. The Blade web app remains session-authenticated.

**21. How do you create or download a formatted resume?**
The resume builder stores a structured `ResumeBuilderDocument` separate from uploaded `Resume` records. The project can preview/download it as PDF using DomPDF; tests cover create/update, ownership, and PDF response.

**22. How does interview practice work?**
An authenticated user submits a role, category, and difficulty. The application creates an active `InterviewSession` and persists interview questions; feature tests check three question records are created and answers can be submitted. Do not claim that these questions come from an external LLM unless a configured provider is verified.

### Mail, queues, and PWA

**23. Does the app send real email by default?**
No. The sample environment uses `MAIL_MAILER=log`, which logs the message instead of delivering it. The job tracker has separate admin/applicant emails; configure Resend, a verified sender, and the admin address in Railway for actual delivery.

**24. What is the current notification/queue setup?**
There is a notifications table/model and an unread count in the dashboard layout. Queue tables exist, but `QUEUE_CONNECTION=sync` means queued work runs synchronously, and the production container command does not start a worker.

**25. What makes this a PWA?**
It has a linked manifest with app name/icons/standalone mode, a registered service worker, an install affordance, and HTTPS-compatible app metadata. It launches at `/dashboard`.

**26. What is cached by the service worker?**
Only the offline fallback and public static assets such as built CSS/JS and icons. Navigation requests are network-first and use a generic offline page if the request fails. It never caches authenticated page responses or API data.

**27. How do you install it on iPhone?**
Open the HTTPS site in Safari, tap Share, and choose Add to Home Screen. iOS Safari does not provide Chrome's `beforeinstallprompt` event, so the app provides manual instructions instead.

### Deployment, security, and testing

**28. How is the application deployed on Railway?**
`railway.json` selects the Dockerfile and `/up` health check. The Docker build compiles Vite with Node 20, installs PHP 8.3/Composer dependencies and `pdo_mysql`, then Apache serves Laravel. The entrypoint runs migrations/optimization before `apache2-foreground`.

**29. Can the existing image connect to Railway PostgreSQL?**
Not as currently built. The Laravel config has a `pgsql` connection, but the Dockerfile installs `pdo_mysql` only. PostgreSQL requires `libpq-dev`, `pdo_pgsql`, `DB_CONNECTION=pgsql`, matching `DB_*` variables, and database-engine migration tests. The current runtime default is MySQL.

**30. What automated testing and security checks are in place?**
Feature tests cover registration/login/password reset, API lifecycle, modules, resume intelligence, and builder ownership/PDF output. Auth uses hashed passwords, rate limiting, regenerated sessions, HttpOnly/SameSite cookies, and CSRF; the PWA does not persist auth in localStorage. The full suite currently has one AI dashboard text assertion failure at `tests/Feature/ResumeIntelligenceTest.php:58`, which I would resolve before a release.

## Desktop and mobile verification checklist

- Test public home, login, registration, and dashboard at 320, 390, 768, and desktop widths; check horizontal scrolling and controls obscured by the install affordance.
- On Android Chrome over HTTPS, confirm Chrome exposes Install app and the installed app launches `/dashboard`.
- On iPhone, install through Safari Share → Add to Home Screen; close/reopen before session expiry, then test logout and expiry.
- On Desktop Chrome, install from the native prompt/menu and verify standalone launch.
- Use DevTools Application → Manifest and Service Workers to inspect the manifest, icons, scope, active worker, and cache list.
- With the network disabled, confirm a navigation shows the generic offline page and private pages/API payloads are absent from Cache Storage.
- Verify cookies have `Secure`, `HttpOnly`, and `SameSite=Lax` in production HTTPS; check remember-me and ordinary-session expiry separately.
- Test unauthorized web/API requests, cross-user IDs, admin access as a normal user, CSRF rejection, and logout followed by a protected request.
- Redeploy Railway and verify database migrations, `/up`, login, profile images, resume upload/download, and file persistence.
