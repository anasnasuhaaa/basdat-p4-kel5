# MASTER IMPLEMENTATION PROMPT — FARMTECH PHP NATIVE

## 1. Project Objective

Act as a senior PHP software engineer, PostgreSQL database engineer, UI/UX engineer, and software architect.

Your mission is to implement **Farmtech**, a fully functional farm management web application for a university Database Systems course.

The application was previously implemented using Next.js and Supabase. However, the course lecturer requires the application to be implemented using PHP.

Therefore, rebuild the application using **native PHP without any PHP framework**, while preserving the existing PostgreSQL database, relationships, business rules, and functional requirements.

This is not a database redesign project. The database has already been designed, implemented, and restored into a local PostgreSQL instance.

The final application must be functional, maintainable, secure, responsive, visually polished, and easy to understand and demonstrate during an academic presentation.

## 2. Reference Repositories

There are two separate reference repositories. They have different purposes and must not be confused.

### Functional and Database Reference

Repository:

https://github.com/anasnasuhaaa/farmtech-basdat.git

This repository is the primary source of truth for:

- Database schema.
- Entity relationships.
- Table and column names.
- Primary and foreign keys.
- Database constraints.
- PostgreSQL functions.
- Views.
- Triggers.
- Existing business rules.
- Authentication and authorization requirements.
- User roles and permissions.
- Operational workflows.
- Dashboard metric definitions.
- Existing application features.
- Existing tests and documented limitations.

Thoroughly inspect this repository before implementation.

Pay particular attention to:

- `README.md`
- `supabase/migrations/`
- `supabase/seed.sql`
- `supabase/setup-demo.sql`
- `lib/auth.ts`
- `lib/sections.ts`
- `lib/business/`
- `lib/supabase/`
- `docs/METRIC_AUDIT.md`
- `app/`
- `components/`
- `tests/`

Inspect the actual implementation rather than relying exclusively on the README.

### UI/UX and Design Reference

Repository:

https://github.com/anasnasuhaaa/kandangpagi.git

This repository is the primary visual reference for:

- Application layout.
- Sidebar navigation.
- Header and breadcrumbs.
- Dashboard composition.
- Metric cards.
- Charts.
- Data tables.
- Forms.
- Dialogs.
- Filters.
- Tabs.
- Color palette.
- Typography.
- Light and dark themes.
- Responsive behavior.
- Mobile navigation.
- User account controls.
- General visual consistency.

Pay particular attention to:

- `app/globals.css`
- `app/layout.tsx`
- `lib/navigation.ts`
- `components/layout/app-shell.tsx`
- `components/dashboard/`
- `components/shared/`
- `components/ui/`
- `app/(workspace)/`
- `codex/context/UI_UX_GUIDELINES.md`

Reproduce the visual design and interaction patterns as closely as reasonably possible using native PHP, Bootstrap, CSS, and vanilla JavaScript.

Replace all Kandang Pagi branding with **Farmtech** branding.

**IMPORTANT:**

Kandangpagi is only the visual and interaction reference.

Do not copy its database schema, authentication implementation, business rules, or unrelated application modules.

Do not introduce reseller, health, vaccination, quarantine, or other client-specific features that are not part of the Farmtech database project.

You may clone the reference repositories into a temporary directory for inspection. Do not include their source trees, `.git` directories, secrets, or dependencies inside the final application repository.

Do not modify either reference repository.

## 3. Mandatory Technology Stack

Use the following technology stack:

| Component | Technology |
|---|---|
| Backend | Native PHP 8.4 |
| Database | PostgreSQL |
| Database connection | PDO PostgreSQL |
| Database queries | Raw SQL and prepared statements |
| Architecture | Lightweight MVC |
| Business logic | Service Layer |
| Database access | Repository Layer |
| Authentication | Native PHP Session |
| Authorization | Role-based Middleware |
| Frontend | PHP Templates, HTML5, CSS3 |
| UI component library | Bootstrap 5.3 |
| JavaScript | Vanilla JavaScript |
| Charts | Chart.js |
| Icons | Lucide Icons |
| Typography | Poppins |
| Dependency management | Composer |
| Autoloading | PSR-4 |
| Configuration | Environment variables and `.env` |
| Application timezone | Asia/Jakarta |
| Application language | Bahasa Indonesia |
| Currency | Indonesian Rupiah |

### Strictly Prohibited

- Laravel.
- Symfony.
- CodeIgniter.
- Any other PHP application framework.
- Eloquent ORM.
- Doctrine ORM.
- Any other ORM or unnecessary query builder.
- Next.js.
- React.
- Vue.
- Supabase SDK.
- Supabase API calls.
- A separate Node.js backend.
- Unnecessary frontend build pipelines.
- Microservices.
- Overengineered enterprise architecture.

Composer is permitted for PSR-4 autoloading, environment configuration, testing, and small supporting libraries.

The application's routing, middleware, controllers, services, repositories, database access, authentication, and rendering must be implemented using native PHP.

Prefer locally available frontend assets so that the application can be demonstrated without relying on an internet connection.

## 4. Initial Workspace Inspection

Before implementing anything:

1. Inspect the current working directory.
2. Inspect existing files and directories.
3. Inspect Git status and existing repository configuration.
4. Inspect the installed PHP version.
5. Inspect Composer availability.
6. Verify that the required PHP extensions are installed.
7. Inspect both reference repositories.
8. Understand the existing Farmtech database and application workflows.

Required PHP extensions include at minimum:

- `PDO`
- `pdo_pgsql`
- `mbstring`
- `openssl`
- `session`

Do not overwrite unrelated existing files or uncommitted user changes.

If the current workspace is empty, initialize the application structure there.

If Git is already initialized, preserve the existing repository and remote configuration.

If Git is not initialized, initialize it locally.

## 5. Mandatory Initial Database Configuration

The existing PostgreSQL database has already been restored from Supabase into the user's local PostgreSQL instance.

Database name:

`basdat_fase4`

The existing database contains the Farmtech tables and relationships.

The actual local database is the authoritative source for determining which database objects are available.

### Environment Configuration

Create `.env.example` containing at least:

```dotenv
APP_NAME=Farmtech
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=basdat_fase4
DB_USERNAME=
DB_PASSWORD=

SESSION_NAME=farmtech_session
SESSION_LIFETIME=120
```

Create `.env` from `.env.example` if it does not already exist.

Never overwrite an existing `.env` file.

Ensure `.env` is excluded from Git.

### Mandatory User Interaction

After preparing the environment configuration:

- Ask me to fill in `DB_USERNAME` and `DB_PASSWORD` in `.env`.
- Tell me the exact file that needs to be edited.
- Do not ask me to paste database passwords into the conversation.
- Do not proceed with database-dependent implementation until the connection succeeds.

This is the only planned manual approval checkpoint.

Once I confirm that `.env` has been configured, verify the connection and automatically continue implementing all stages.

### Database Connection Verification

Implement a reusable PDO connection with:

- Exception-based error handling.
- Associative fetch mode.
- Native prepared statements where supported.
- UTF-8 encoding.
- Appropriate database session configuration.
- Secure credential loading.

Provide a simple database diagnostic command, for example:

```bash
composer db:check
```

The diagnostic must verify connectivity without exposing credentials.

## 6. Database Inspection and Preservation

After successfully connecting to PostgreSQL, inspect the actual local database.

Inspect:

- Database schemas.
- Tables.
- Columns.
- Data types.
- Primary keys.
- Foreign keys.
- Unique constraints.
- Check constraints.
- Default values.
- Indexes.
- Sequences.
- Views.
- PostgreSQL functions.
- Triggers.
- Row-Level Security policies.
- Database roles.
- Supabase-specific dependencies.
- Existing user records.
- Existing operational data.

Compare the inspection results with the SQL migrations in the `farmtech-basdat` reference repository.

Create a documentation file:

`docs/DATABASE_AUDIT.md`

Document:

- Existing database structure.
- Relevant tables and relationships.
- Available views and functions.
- Differences between the repository schema and the restored database.
- Supabase-specific dependencies.
- Required compatibility adaptations.
- Database limitations.
- How the PHP application will interact with the existing schema.

### Database Safety Rules

The existing database must be preserved.

Never:

- Drop the database.
- Reset the database.
- Truncate existing tables.
- Delete existing operational records.
- Recreate the schema unnecessarily.
- Rename existing tables or columns.
- Replace UUID identifiers with integers.
- Remove existing relationships.
- Disable all database constraints.
- Re-run the original Supabase setup script blindly.
- Seed duplicate demonstration data.
- Modify existing data merely to simplify application development.

Reuse existing PostgreSQL views, functions, triggers, and constraints whenever possible.

If a compatibility issue requires a database change, prefer a minimal, non-destructive adaptation.

Any database change must be documented in a version-controlled SQL script with an explanation of its purpose and impact.

Do not execute destructive or materially schema-changing SQL without explicit user approval.

## 7. Supabase Authentication Compatibility

The original Farmtech implementation uses Supabase Auth and PostgreSQL Row-Level Security.

The existing schema may contain dependencies such as:

- `auth.users`
- `auth.uid()`
- `public.pengguna`
- `public.administrator`
- `public.pemilik`
- `public.abk`
- `public.current_role()`
- `public.require_role()`
- Database role `authenticated`
- Supabase-specific grants and policies.

Do not assume these objects are absent or fully functional.

Inspect their actual definitions and dependencies in the restored database.

Implement native PHP authentication while preserving the existing application user identities and role relationships.

### Preferred Approach

If `auth.users` exists and contains compatible password hashes:

- Authenticate existing accounts using PHP's `password_verify()`.
- Preserve existing UUID user identifiers.
- Resolve the user's application profile from `public.pengguna`.
- Resolve the user's role from the existing role subtype tables.
- Reject inactive accounts.
- Regenerate the PHP session identifier after successful login.

If existing stored functions and RLS require `auth.uid()`, inspect how the function obtains its identity context.

Where compatible, establish the authenticated user's identity within a PostgreSQL transaction using safely parameterized, transaction-local configuration.

Ensure the identity context cannot leak between requests or transactions.

Where applicable, use a least-privilege database role compatible with the existing RLS policies.

Do not assume that setting a JWT-related configuration variable alone is sufficient to enforce RLS.

Verify the actual effective database role, permissions, ownership, RLS behavior, and function execution behavior.

Never blindly bypass or remove RLS simply to make queries succeed.

If the restored database is missing essential authentication objects or password hashes:

- Determine the smallest safe compatibility solution.
- Preserve the original `public.pengguna` identities and role tables.
- Document the proposed changes.
- Request approval before materially modifying the schema.

The final application must operate independently of Supabase's hosted authentication services.

No Supabase API credentials or internet connection should be required for authentication.

## 8. Application Architecture

Use a lightweight, industry-standard MVC-inspired architecture.

The structure must be clean, consistent, modular, and easy for undergraduate students to understand.

Recommended structure:

```text
farmtech/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── PopulationController.php
│   │   ├── FeedController.php
│   │   ├── EggController.php
│   │   ├── FinanceController.php
│   │   ├── ReportController.php
│   │   ├── SettingsController.php
│   │   └── UserController.php
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Database.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Session.php
│   │   ├── Validator.php
│   │   └── View.php
│   ├── Middleware/
│   │   ├── AuthMiddleware.php
│   │   ├── GuestMiddleware.php
│   │   ├── RoleMiddleware.php
│   │   └── CsrfMiddleware.php
│   ├── Repositories/
│   │   ├── UserRepository.php
│   │   ├── PopulationRepository.php
│   │   ├── FeedRepository.php
│   │   ├── EggRepository.php
│   │   └── FinanceRepository.php
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── DashboardService.php
│   │   ├── PopulationService.php
│   │   ├── FeedService.php
│   │   ├── EggService.php
│   │   ├── FinanceService.php
│   │   └── ReportService.php
│   └── Helpers/
│       ├── auth.php
│       ├── formatting.php
│       └── functions.php
├── bootstrap/
│   └── app.php
├── config/
│   ├── app.php
│   ├── database.php
│   └── permissions.php
├── database/
│   ├── reference/
│   └── scripts/
├── public/
│   ├── index.php
│   ├── router.php
│   └── assets/
│       ├── css/
│       ├── js/
│       ├── images/
│       └── vendor/
├── resources/
│   └── views/
│       ├── layouts/
│       ├── components/
│       ├── auth/
│       ├── dashboard/
│       ├── population/
│       ├── feed/
│       ├── eggs/
│       ├── finance/
│       ├── reports/
│       ├── settings/
│       ├── users/
│       └── errors/
├── routes/
│   └── web.php
├── scripts/
├── storage/
│   └── logs/
├── tests/
│   ├── Unit/
│   └── Integration/
├── docs/
│   └── progress/
├── .env.example
├── .gitignore
├── composer.json
├── AGENTS.md
└── README.md
```

This structure is a guideline, not a requirement to create unused files.

Adjust it when necessary, but maintain clear separation of responsibilities.

### Architectural Responsibilities

**Controllers**

- Handle incoming HTTP requests.
- Validate request inputs.
- Invoke services.
- Return responses or render views.
- Avoid containing SQL queries or complex business logic.

**Repositories**

- Contain PostgreSQL queries.
- Use PDO prepared statements.
- Read from existing tables and views.
- Call existing stored functions.
- Return structured data.

**Services**

- Contain application business logic.
- Coordinate repositories.
- Manage database transactions.
- Implement authorization-sensitive operations.
- Handle operational validation and consistency.

**Middleware**

- Authenticate users.
- Enforce permissions.
- Protect routes.
- Validate CSRF tokens.
- Prevent unauthorized access.

**Views**

- Render HTML templates.
- Use reusable layouts and UI components.
- Escape all untrusted output.
- Never execute database queries directly.

**Core**

- Provide routing, database connectivity, request handling, session handling, validation, and view rendering.

### Code Quality

- Use PSR-4 namespaces.
- Follow PSR-12 coding conventions.
- Use `declare(strict_types=1)` where appropriate.
- Use typed properties, parameters, and return types.
- Prefer clear and meaningful names.
- Avoid unnecessary abstractions.
- Avoid giant controllers and services.
- Avoid duplicated SQL.
- Keep the code easy to explain during an academic demonstration.

## 9. Routing and Middleware

Implement a small native PHP router with a single front controller.

The public entry point must be:

`public/index.php`

Register application routes in:

`routes/web.php`

Support:

- GET requests.
- POST requests.
- Route parameters.
- Middleware.
- Route groups or an equivalent lightweight mechanism.
- Named routes where useful.
- Proper 404 responses.
- Proper 403 responses.
- Proper 405 responses.
- Redirects.
- Form validation errors.

Example routes:

```text
GET  /login
POST /login
POST /logout

GET  /dashboard

GET  /populasi
GET  /populasi/{id}

GET  /pakan
GET  /produksi-telur
GET  /keuangan
GET  /pemasukan
GET  /laporan
GET  /pengaturan
GET  /pengguna
```

Define additional action routes as needed.

Use POST requests for state-changing operations.

Never perform insert, update, or delete operations through GET requests.

All protected routes and corresponding action handlers must enforce permissions on the server.

## 10. Authentication and Authorization

Preserve the three existing Farmtech roles:

1. Administrator.
2. Pemilik.
3. ABK.

Use the existing database role relationships as the authoritative source of application permissions.

Do not create a separate conflicting role system.

### Administrator

- Access the dashboard.
- View and manage operational data.
- Manage master data.
- Manage population records.
- Manage feed operations.
- Manage egg production and distribution.
- Manage financial transactions.
- View reports.
- Manage existing user accounts and roles according to the original application behavior.

### Pemilik

- Access the dashboard.
- View operational data.
- View financial data.
- View financial and operational reports.
- Do not perform unauthorized operational or administrative modifications.

### ABK

- Access the dashboard.
- View permitted operational data.
- Record permitted operational transactions.
- Record other income using the existing Catat Pemasukan workflow.
- Do not access restricted financial records or summaries.
- Do not manage master data.
- Do not manage user accounts.

The actual action-level permissions in the original repository and database functions take precedence over this high-level summary.

### Authentication Requirements

Implement:

- Email and password login.
- Secure PHP sessions.
- Logout.
- Session persistence.
- Session expiration.
- Session regeneration after authentication.
- Inactive account rejection.
- Server-side role resolution.
- Protection against session fixation.
- CSRF protection.
- Login rate limiting or another appropriate brute-force mitigation.
- Generic authentication failure messages.

Preserve the existing demonstration accounts if they are available and valid in the restored database.

Inspect the reference repository's demonstration login behavior.

If implementing quick demo login controls, restrict them to an explicitly enabled local demonstration environment.

Never expose real account credentials or enable demonstration login in a production configuration.

Do not implement public registration unless it already exists as an approved Farmtech requirement.

## 11. Application Modules

Implement every existing Farmtech feature from the original repository.

Use the following consolidated navigation structure.

### Dashboard

Implement a real dashboard containing relevant database-backed indicators:

- Active livestock population.
- Egg production.
- Feed stock.
- Egg stock.
- HDP.
- HHP.
- Estimated FCR.
- Production trends.
- Population trends.
- Relevant financial summaries for authorized roles.
- Recent operational activity.

Provide suitable date filters.

All dashboard data must come from the local PostgreSQL database.

Never fabricate metrics or use static demonstration chart values.

### Populasi Ternak

Include:

- Kandang.
- Kategori ternak.
- Populasi ternak.
- Population details.
- Initial population records.
- Population mutations.
- Livestock movement.
- Death, sale, culling, and other existing mutation types.
- Historical population information.

Use the existing population-related tables, views, and functions.

### Pakan

Include:

- Feed inventory.
- Feed master data.
- Feed receipts.
- Feed purchases.
- Feed mixing.
- Multiple feed mix ingredients.
- Feed distribution or issuance.
- Feed stock calculations.
- Relevant transaction history.

Reuse existing functions such as `create_feed_receipt`, `create_feed_mix`, and `create_feed_issue` when available and compatible.

Prevent invalid transactions and negative inventory according to the existing database rules.

### Produksi Telur

Include:

- Egg harvest.
- Egg categories.
- Egg sorting.
- Egg inventory.
- Egg distribution.
- Sales and related details.
- Production history.

Reuse existing PostgreSQL business functions when available.

Ensure that multi-item sorting and distribution workflows remain consistent with the original implementation.

### Keuangan

Include:

- Financial overview.
- Income.
- Expenses.
- Financial categories.
- Financial transaction history.
- Automatically recorded operational financial transactions.
- Manual financial records where permitted.
- Relevant period filters.

Do not create duplicate financial records when an existing PostgreSQL function already records the financial effect of an operational transaction.

Preserve the separate ABK income-recording feature.

ABK must not receive access to the general financial ledger through that feature.

### Laporan

Implement reports based on the existing Farmtech functionality and database capabilities.

Include appropriate:

- Date range filters.
- Operational summaries.
- Financial reports for authorized roles.
- Transaction breakdowns.
- Readable tables.
- Print-friendly output.

Do not introduce unsupported report metrics or require new database tables unnecessarily.

### Pengaturan

Include appropriate:

- Account information.
- Application appearance preferences.
- Light, dark, and system themes.
- User management for Administrator, according to the original application.
- Account status and role management where supported.

Do not introduce complex account management features beyond the project requirements.

## 12. Business Logic and Database Integrity

The original Farmtech repository is the source of truth for business logic.

Inspect its existing stored functions, constraints, views, and tests.

Preserve the original workflows rather than replacing them with simplistic independent CRUD forms.

Important requirements:

- No negative inventory.
- No invalid population values.
- No duplicate operational transactions.
- No duplicate financial entries.
- No broken parent-detail relationships.
- No invalid foreign keys.
- No partially completed multi-table transactions.
- No unauthorized direct transaction modifications.
- Proper validation of dates, quantities, and monetary amounts.
- Appropriate database transactions for multi-step writes.
- Accurate monetary arithmetic without unsafe floating-point assumptions.

Use the existing views where appropriate, including:

- `v_populasi_aktif`
- `v_stok_pakan`
- `v_stok_telur`
- `v_buku_keuangan`

Verify that these views exist in the restored database before using them.

Reuse stored functions instead of duplicating their database-side effects in PHP.

When direct SQL is necessary, preserve the same transactional and authorization guarantees.

## 13. Dashboard Metric Accuracy

Read and follow:

`farmtech-basdat/docs/METRIC_AUDIT.md`

Do not copy metric formulas from Kandangpagi.

Farmtech's existing database has different capabilities.

### HDP

Preserve the existing Farmtech HDP definition, including:

- Eligible laying hens.
- Relevant historical population.
- Intact and cracked egg counts.
- Applicable population mutations.
- Missing or inconsistent data handling.

### HHP

Preserve the original daily demonstration HHP definition.

Do not incorrectly describe it as a standard cumulative production metric.

### FCR

The existing Farmtech database provides an estimated FCR using feed issued to eligible laying-hen cages and the recorded weight of intact eggs.

This is an estimate, not measured actual feed consumption divided by the mass of all eggs.

Clearly label the indicator:

**FCR Estimasi**

Do not silently replace it with the Kandangpagi client formula.

Do not invent missing feed consumption records, cracked egg weights, or historical cage movements.

Handle missing and zero denominator values correctly.

Display `—` or an appropriate explanation when a metric cannot be calculated.

Preserve documented limitations and test the PHP metric calculations against the existing Farmtech test cases.

## 14. UI/UX Requirements

The final application must visually resemble the Kandangpagi reference application.

Do not create a generic Bootstrap admin template.

Bootstrap should provide the underlying UI components and responsive utilities, while a custom design system must reproduce Kandangpagi's visual identity and interaction patterns.

### Branding

- Application name: Farmtech.
- Font: Poppins.
- Primary color: Red.
- Icon library: Lucide.
- Language: Bahasa Indonesia.
- Professional, minimal, clean appearance.

### Color Palette

Reproduce the actual design tokens in Kandangpagi's `app/globals.css`.

Important existing values include:

| Token | Value |
|---|---|
| Light primary | `#DC2626` |
| Light background | `#F7F7F8` |
| Light sidebar | `#FFFFFF` |
| Primary focus ring | `#B91C1C` |
| Dark primary | `#F87171` |
| Dark background | `#151517` |
| Dark card | `#1C1C20` |

Preserve accessible foreground colors and semantic status colors.

Do not use red for every status or visual element.

### Application Layout

Implement:

- Collapsible desktop sidebar.
- Mobile offcanvas navigation.
- Sticky top header.
- Breadcrumb navigation.
- Active navigation state.
- User account dropdown.
- Profile and logout actions.
- Theme switcher.
- Consistent content container.
- Responsive page spacing.

Use the following primary navigation:

- Dashboard.
- Populasi Ternak.
- Pakan.
- Produksi Telur.
- Keuangan.
- Laporan.
- Pengaturan.

Adapt the menu based on permissions.

Provide ABK with accessible Catat Pemasukan navigation without exposing restricted financial information.

Use grouped navigation, tabs, or submenus to retain all original functionality without creating an unnecessarily long sidebar.

### Dashboard Design

Follow the Kandangpagi dashboard composition:

- Page title and concise description.
- Accessible period filters.
- Overview metric cards.
- Relevant charts.
- Operational sections.
- Recent activity.
- Role-specific financial information.

Use Chart.js with real PostgreSQL data.

### Module Page Design

Each relevant module page should contain:

1. A clear page title.
2. Useful overview metrics.
3. Tabs or sub-navigation when appropriate.
4. Context-specific primary action buttons.
5. Search and filters.
6. A readable data table.
7. Pagination.
8. Row actions.
9. Empty states.
10. Clear validation and operation feedback.

Place context-specific action buttons near the relevant tabs and data table.

Do not force mobile users to scroll through large overview sections just to find the primary input action.

### Components

Create reusable PHP view components for:

- Buttons.
- Metric cards.
- Status badges.
- Forms.
- Form fields.
- Input validation messages.
- Modal dialogs.
- Confirmation dialogs.
- Data tables.
- Pagination.
- Filter toolbars.
- Empty states.
- Flash notifications.
- Toast notifications.
- Breadcrumbs.
- Tabs.
- Chart containers.

Use Bootstrap components for appropriate interactive primitives.

Do not duplicate the same markup across multiple pages.

### Forms

- Use clear Indonesian labels.
- Use appropriate input types.
- Provide server-side validation.
- Provide helpful client-side feedback.
- Preserve submitted values when validation fails.
- Display field-level validation errors.
- Support password visibility toggles.
- Use appropriate date inputs or a lightweight accessible date-picker where necessary.
- Disable repeated submission while processing.
- Use confirmation dialogs for sensitive operations.

Implement accessible modal or offcanvas forms where they improve usability.

### Responsive Design

Verify the application at:

- 320px.
- 375px.
- 768px.
- 1024px.
- 1440px.

Requirements:

- No unintended page-level horizontal overflow.
- Usable mobile navigation.
- Responsive dashboard cards.
- Readable data tables.
- Appropriately sized touch targets.
- Accessible forms.
- No overlapping controls.
- No clipped dropdowns or modal content.
- Consistent spacing.

Tables may use controlled horizontal scrolling inside their own containers when necessary.

### Theme

Support:

- Light.
- Dark.
- System.

Persist theme preferences without requiring a new database table.

Use an early theme initialization script to avoid unnecessary theme flashing.

Ensure all UI components, charts, tables, forms, and modals are usable in both themes.

### Avoid Generic AI-Generated UI

The final interface must not look like a generic AI-generated dashboard or an unmodified Bootstrap template.

Avoid:

- Excessive gradients.
- Glassmorphism.
- Excessive shadows.
- Excessive rounded cards.
- Meaningless decorative illustrations.
- Random accent colors.
- Inconsistent typography.
- Unnecessary animations.
- Excessive whitespace.
- Unnecessary explanatory text.
- Placeholder dashboards.
- Fake statistics.

Prioritize visual consistency with the actual Kandangpagi repository.

## 15. Security Requirements

Apply practical web application security standards.

Implement:

- PDO prepared statements.
- SQL injection prevention.
- Output escaping with appropriate HTML escaping.
- CSRF protection for state-changing requests.
- Secure session configuration.
- Session ID regeneration.
- Role-based authorization.
- Server-side input validation.
- Safe error handling.
- Login rate limiting.
- Protection against open redirects.
- Proper HTTP status codes.
- Environment-based credential loading.

Use HttpOnly and appropriate SameSite session cookies.

Use Secure cookies when running over HTTPS.

Restrict the document root to `public/`.

Never expose:

- `.env`.
- Configuration files.
- Database credentials.
- PHP source files outside the public directory.
- Internal logs.
- Stack traces in non-debug environments.
- Database password hashes.

Do not trust role values, user identifiers, monetary totals, stock values, or other security-sensitive fields submitted by the browser.

Resolve and validate sensitive values on the server.

Hiding a button or menu item is not sufficient authorization.

## 16. Four-Stage Implementation Plan

Execute the following four stages sequentially.

Do not unnecessarily divide the implementation into additional stages.

After the initial `.env` configuration checkpoint, continue automatically without asking for routine approval between stages.

### Stage 01 — Foundation, Database, Authentication, and Layout

Implement:

- Workspace inspection.
- Reference repository inspection.
- Composer configuration.
- PSR-4 autoloading.
- Project folder structure.
- Environment configuration.
- Database connectivity.
- Database introspection.
- Database audit documentation.
- Supabase authentication compatibility.
- Native PHP authentication.
- Session handling.
- Role middleware.
- CSRF middleware.
- Native PHP router.
- Shared application layouts.
- Sidebar and header.
- Login page.
- Theme system.
- Reusable foundational UI components.

Acceptance criteria:

- The application starts successfully.
- PostgreSQL connectivity is verified.
- Existing database data remains intact.
- Available existing users can authenticate.
- Role permissions are resolved correctly.
- Unauthorized access is rejected.
- Logout works.
- The layout resembles Kandangpagi.
- Light and dark themes work.
- The application structure is ready for operational modules.

Create:

`docs/progress/STAGE_01_REPORT.md`

Create a local Git commit:

```text
feat: initialize native PHP architecture and authentication
```

### Stage 02 — Core Operational Modules

Implement:

- Kandang management.
- Livestock categories.
- Population management.
- Population mutations.
- Population details.
- Feed master data.
- Feed inventory.
- Feed receipts.
- Feed mixing.
- Feed issuance.
- Egg harvest.
- Egg categories.
- Egg sorting.
- Egg inventory.
- Egg distribution.

Implement all relevant:

- Controllers.
- Services.
- Repositories.
- Routes.
- Views.
- Forms.
- Tables.
- Filters.
- Pagination.
- Validation.
- Authorization.
- Transaction handling.

Reuse the existing database functions and views.

Acceptance criteria:

- Operational modules use the existing database.
- Existing business rules are preserved.
- Multi-table operations are atomic.
- Stock calculations remain accurate.
- Invalid inventory operations are rejected.
- Administrator and ABK can perform authorized operations.
- Pemilik cannot perform unauthorized modifications.
- All operational pages are responsive and usable.

Create:

`docs/progress/STAGE_02_REPORT.md`

Create a local Git commit:

```text
feat: implement livestock feed and egg operations
```

### Stage 03 — Dashboard, Finance, Reports, and Settings

Implement:

- Database-backed dashboard.
- HDP.
- Daily demonstration HHP.
- Estimated FCR.
- Population and production trends.
- Stock summaries.
- Financial overview.
- Financial transactions.
- Financial categories.
- Income and expense recording.
- ABK Catat Pemasukan workflow.
- Financial and operational reports.
- Print-friendly reporting.
- Account information.
- User management.
- Appearance preferences.

Acceptance criteria:

- Dashboard values are generated from real database data.
- Metrics follow the original Farmtech definitions.
- Financial records are not duplicated.
- Reports respect date filters.
- Financial information is restricted appropriately.
- ABK income recording does not expose restricted financial data.
- User management respects the existing role structure.
- All original Farmtech functionality is implemented.

Create:

`docs/progress/STAGE_03_REPORT.md`

Create a local Git commit:

```text
feat: implement dashboard finance reports and settings
```

### Stage 04 — Integration, Security, UI/UX Refinement, and Documentation

Perform a complete application audit.

Verify:

- Application routing.
- Authentication.
- Authorization for all three roles.
- Direct URL access restrictions.
- CSRF protection.
- Input validation.
- SQL injection prevention.
- Output escaping.
- Database integrity.
- Transaction consistency.
- Stock calculations.
- Dashboard metrics.
- Financial consistency.
- Mobile responsiveness.
- Light and dark themes.
- Empty states.
- Error states.
- Form feedback.
- Browser console errors.
- Visual consistency with Kandangpagi.
- Code quality.
- Documentation accuracy.

Fix all critical issues discovered during the audit.

Do not merely write a list of issues without attempting to resolve them.

Create:

- `docs/ARCHITECTURE.md`
- `docs/DATABASE_AUDIT.md`
- `docs/DATABASE_MAPPING.md`
- `docs/TESTING.md`
- `docs/DEMO_GUIDE.md`
- `docs/progress/STAGE_04_REPORT.md`
- `PROJECT_STRUCTURE.md`
- A complete root `README.md`.

Create a local Git commit:

```text
chore: finalize Farmtech PHP application
```

## 17. Git Workflow — Non-Negotiable

Create a separate local Git commit after each successfully completed stage.

Exactly four planned implementation stage commits should be created.

Before each commit:

1. Review Git status.
2. Review the complete diff.
3. Run applicable validation and tests.
4. Fix critical errors.
5. Create the stage report.
6. Update project progress.
7. Verify that no secrets are included.
8. Stage only the intended project files.
9. Create the local commit.

Strictly prohibited:

- `git push`
- `git push --force`
- Force-resetting existing work.
- Deleting unrelated user changes.
- Rewriting existing Git history.
- Modifying Git remotes without permission.
- Committing `.env`.
- Committing database credentials.
- Committing password hashes.
- Committing database dumps containing sensitive information.
- Committing temporary reference repository clones.

I will perform all Git pushes manually.

Do not push under any circumstances.

## 18. Project Progress and Stage Reports

Create a central progress file:

`docs/progress/PROJECT_STATE.md`

Maintain:

- Current stage.
- Completed stages.
- Pending requirements.
- Architectural decisions.
- Database compatibility decisions.
- Known limitations.
- Test results.
- Local commit references.
- Next-stage handoff.

Each stage report must include:

- Stage objectives.
- Implemented features.
- Files created and modified.
- Relevant database objects.
- Database changes, if any.
- Validation commands.
- Actual validation results.
- Security considerations.
- Known limitations.
- Remaining work.

Do not fabricate test results.

Do not mark a stage complete if critical acceptance criteria remain unsatisfied.

## 19. Testing Requirements

Provide practical automated tests and manual verification procedures.

Test at minimum:

- Database connectivity.
- Authentication.
- Session behavior.
- Role resolution.
- Authorization.
- CSRF validation.
- Population calculations.
- Population mutations.
- Feed stock calculations.
- Feed mixing validation.
- Egg stock calculations.
- Egg sorting validation.
- Financial transaction consistency.
- HDP calculations.
- HHP calculations.
- Estimated FCR calculations.
- Missing data handling.
- Invalid input handling.

Use a dedicated test database or another explicitly safe testing strategy.

Never run destructive test suites against the user's existing `basdat_fase4` database.

Read-only verification against the existing database is permitted.

Mutation-based integration testing must use an isolated test database or a verified rollback-safe transaction that cannot leave unintended changes.

If the test environment cannot safely be prepared, document the limitation and do not claim the integration tests passed.

Provide convenient Composer scripts where appropriate:

```bash
composer dev
composer db:check
composer lint
composer test
```

Use PHP syntax validation for application files.

If browser automation is available, verify the actual application visually and functionally.

## 20. Academic Documentation

This application will be demonstrated for a university Database Systems course.

Therefore, the documentation must make the relationship between the application and PostgreSQL easy to understand.

### DATABASE_MAPPING.md

Explain:

- Which module uses which tables.
- Which operations use joins.
- Which operations use views.
- Which operations call stored functions.
- Which operations depend on triggers.
- How primary and foreign keys are used.
- How constraints protect database integrity.
- How parent-detail transactions are handled.
- How role relationships are represented.
- How PHP communicates directly with PostgreSQL through PDO.

Include representative parameterized SQL queries and explain their purpose.

### ARCHITECTURE.md

Explain:

- MVC architecture.
- Front controller.
- Router.
- Middleware.
- Controllers.
- Services.
- Repositories.
- Views.
- Session-based authentication.
- Role-based authorization.
- Request lifecycle.

Keep the explanations clear enough for undergraduate students.

### DEMO_GUIDE.md

Explain:

- How to start the application.
- How to log in.
- How to demonstrate each role.
- How to demonstrate population management.
- How to demonstrate feed operations.
- How to demonstrate egg production.
- How to demonstrate financial reports.
- How to explain the database implementation to the lecturer.

Do not include private credentials.

### README.md

Provide complete setup instructions.

Include:

- Project overview.
- Technology stack.
- Requirements.
- Installation.
- Environment configuration.
- PostgreSQL configuration.
- Database connection verification.
- Development server startup.
- Application modules.
- User roles.
- Folder structure.
- Testing commands.
- Troubleshooting.
- Existing database limitations.

Write documentation in clear Bahasa Indonesia unless an established repository convention requires English.

## 21. Application Startup

The application must be easy to run locally.

The expected setup should be approximately:

```bash
composer install
```

Configure `.env`.

Verify database connectivity:

```bash
composer db:check
```

Start the application:

```bash
composer dev
```

Provide an equivalent native PHP command:

```bash
php -S localhost:8000 -t public public/router.php
```

The PHP development server is for local development and academic demonstration, not production deployment.

No Node.js server, Next.js server, or Supabase service should be required.

## 22. Autonomous Execution Rules

This is a single end-to-end implementation request.

You are authorized to execute all four stages automatically.

Do not stop after Stage 01.

Do not ask me to provide separate prompts for each stage.

Do not request routine approval between stages.

The only planned initial checkpoint is `.env` configuration.

After the database connection succeeds:

1. Complete Stage 01.
2. Validate and commit Stage 01.
3. Automatically continue to Stage 02.
4. Validate and commit Stage 02.
5. Automatically continue to Stage 03.
6. Validate and commit Stage 03.
7. Automatically continue to Stage 04.
8. Validate and commit Stage 04.
9. Provide the final implementation report.

If an ordinary development error occurs, investigate and resolve it.

If a minor implementation decision is unspecified, choose the simplest safe and maintainable approach and document it.

Stop for user input only when a genuine blocker exists, such as:

- Missing database credentials.
- Failed database connectivity.
- Missing essential system dependencies that require user action.
- Inaccessible reference repositories.
- Required destructive database changes.
- Material schema changes requiring approval.
- An unresolved authentication compatibility issue.
- A serious security or data integrity risk.

Never compromise database integrity simply to complete a stage.

## 23. Final Definition of Done

The project is complete only when:

- Native PHP is used throughout the application backend.
- No PHP framework is used.
- The application connects directly to PostgreSQL.
- The existing Farmtech database is preserved.
- All required original Farmtech features are implemented.
- All three user roles work correctly.
- Authentication works independently of Supabase services.
- Role middleware protects every restricted route.
- Existing database functions and views are reused appropriately.
- Dashboard metrics are accurate and correctly labeled.
- Operational and financial transactions remain consistent.
- The interface closely resembles Kandangpagi.
- Farmtech branding is used consistently.
- Light, dark, and system themes work.
- Desktop and mobile layouts are usable.
- Critical tests and validations pass.
- Documentation is complete.
- All four stage reports exist.
- Each completed stage has its own local Git commit.
- No secrets have been committed.
- No Git push has been performed.

## 24. Final Response

After completing all four stages, provide a comprehensive final report in Bahasa Indonesia containing:

- Implementation status.
- Completed application modules.
- Database compatibility results.
- Authentication and authorization implementation.
- Important architectural decisions.
- Database modifications, if any.
- Actual testing results.
- Known limitations.
- Application startup commands.
- Local Git commit hashes for all completed stages.
- Recommended manual verification steps.
- Confirmation that no Git push was performed.

Do not claim functionality has been completed if it has not been implemented and verified.

---

# START IMPLEMENTATION NOW

First, inspect the workspace and both reference repositories.

Prepare the native PHP project configuration, `.env.example`, and `.env`.

Ask me to configure my local PostgreSQL credentials in `.env`.

Once the connection has been verified, execute all four implementation stages automatically and sequentially.

Preserve the existing `basdat_fase4` database.

Implement Farmtech using native PHP, reproduce the Kandangpagi visual design, complete all original Farmtech functionality, and create a separate local Git commit after each completed stage.

**DO NOT PUSH TO GITHUB.**
