# Leave Management System

Apply in a few clicks. Decide in one. Print a certificate with your own letterhead on it. No spreadsheets, no email chains.

Plain PHP 8.5, MySQL or MariaDB and a little JavaScript. No framework to learn, nothing to compile.

<img width="100%" alt="A tour of the app, dark first: the dashboard drawing its charts, a switch to light, the menu, applied leaves, a certificate, settings, applying for leave and sign in" src="public/images/demo.gif">

<table><tr><td align="center" valign="middle" width="20%"><a href="public/images/dashboard_dark.webp"><img src="public/images/dashboard_dark.webp" alt="Dark" width="100%"></a><br><sub>Dark</sub></td><td align="center" valign="middle" width="20%"><a href="public/images/dashboard.webp"><img src="public/images/dashboard.webp" alt="Light" width="100%"></a><br><sub>Light</sub></td><td align="center" valign="middle" width="20%"><a href="public/images/applied_admin.webp"><img src="public/images/applied_admin.webp" alt="Lists" width="100%"></a><br><sub>Lists</sub></td><td align="center" valign="middle" width="20%"><a href="public/images/leave_document.webp"><img src="public/images/leave_document.webp" alt="Certificate" width="100%"></a><br><sub>Certificate</sub></td><td align="center" valign="middle" width="20%"><a href="public/images/login.webp"><img src="public/images/login.webp" alt="Sign in" width="100%"></a><br><sub>Sign in</sub></td></tr></table>

- **Employees** apply for leave, follow each request and print the certificate once it is approved.
- **Administrators** review requests, approve or reject them, and manage employees, departments, leave types and the letterhead.
- **Everyone** gets search on every list, a light and a dark theme, Remember Me and an automatic idle sign-out.

## Installation

You need PHP 8.5 or newer, MySQL or MariaDB, and Composer. Email is optional. The full list is under **Setup** below.

1. **Get the code and install dependencies**

   ```bash
   git clone https://github.com/ronald-kimeli/leave-management-php.git
   cd leave-management-php
   composer install
   ```

2. **Point it at your database.** Copy the sample and edit it. Use a database of its own for this app.

   ```bash
   cp src/database_sample.php src/database.php
   ```

   ```php
   'servername' => 'localhost',
   'database'   => 'leave_management',
   'username'   => 'your_db_user',
   'password'   => 'your_db_password',
   ```

3. **Set up email** (registration and password reset):

   ```bash
   cp src/smtp_sample.php src/smtp.php
   ```

   Fill in `host`, `from`, `username` and `password` for your SMTP provider.

4. **Create the tables, then add demo data.**

   ```bash
   php bin/migrate.php          # all tables, or: php bin/migrate.php users
   php bin/seed.php             # 20 fake records per table plus the demo accounts
   ```

   > `bin/migrate.php` records what has run in a `migrations` table, so re-running only applies new entries: run it again after pulling a change that adds one. `php bin/migrate.php --fresh` drops every table in the database; never point it at a database that holds other data.

5. **Run it** from the project root.

   ```bash
   php -S localhost:8088 -t public public/index.php
   ```

   Open <http://localhost:8088>. For a real server, see **Setup** below.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@gmail.com` | `password123` |
| Employee | `employee@gmail.com` | `password123` |

Change or delete these before the app is reachable by anyone else.

<details>
<summary><b>How it works</b> <sub>the flow, and how the code is laid out</sub></summary>

```mermaid
flowchart LR
    A[Employee applies] --> B{Pending}
    B -->|Admin approves| C[Approved]
    B -->|Admin rejects| D[Rejected]
    C --> E[Certificate to print]
```

1. **Apply.** The employee picks a leave type and dates and gives a reason.
2. **Review.** The request reaches the administrator's bell and dashboard as *pending*; opening it takes it off the bell.
3. **Decide.** The administrator approves or rejects it. An approval records who approved it and when; the employee's bell tells them it was decided, until they open their list.
4. **Print.** An approved leave has a certificate, opened inside the dashboard, with the letterhead, reference number, approval stamp and signature blocks you set once under **Settings**. **Print** gives one A4 page with only the sheet on it. Nothing on it can be edited: every date and name comes from the saved record. A leave that was not accepted has no certificate.

<details>
<summary><b>Under the hood</b></summary>

- **One entry point.** Every request passes through `public/index.php`, the only PHP file inside the web root. It loads `bootstrap/app.php` (the autoloader, loaded here and nowhere else), then `routes/web.php`, which only declares routes (`Route::get`, `post`, `put`, `delete`), and finally calls `Route::dispatch()`, which runs the matching route or answers 404 by itself. `Route::middleware(SessionAuthMiddleware::class, fn)` guards the signed-in area; `GuestMiddleware` keeps signed-in users off the login pages.
- **MVC.** Controllers in `app/controllers` return `View::render('admin.employees.index', ...)`. Models in `app/models` extend a small query builder, `BaseModel`, over PDO. A controller can also return `View::json([...])` or an array, and any page answers `Accept: application/json` with JSON.
- **Layouts and partials.** `views/layouts/` holds the page shells: `dashboard` (both panels), `auth` (sign-in, register, reset) and `landing` (the public home). Their fragments live in `views/partials/`. `Controller::shell()` supplies the menu (`config/menu.php`), bell counts and user name, so views never query the database.
- **Lists.** Every list page is one config array handed to `views/partials/datatable.php`, which renders the search box, page-size picker, table and delete dialog. The rows come from the vendored ShimmerDataTable script and a JSON endpoint.
- **Services.** `LeaveInsights` computes the dashboard figures, `LeaveDocument` reads the certificate in one query, and `Settings` holds the letterhead. The certificate is an ordinary dashboard page: `views/partials/certificate.php` and `public/assets/css/certificate.css`, shared by both panels.
- **Database tooling.** `bin/migrate.php` builds tables from blueprints in `app/database`; `bin/seed.php` fills them with demo data.

</details>

</details>

<details>
<summary><b>Features</b> <sub>for the public site, employees and administrators</sub></summary>

**Public site**
- The site opens on the sign-in page; the landing page (about section and the leave policy highlights) stays at `/welcome` for anyone who goes there.
- Registration with email verification, login, and password reset by email.
- **Remember Me** keeps a device signed in for 30 days, even after the browser is closed and past the 15-minute idle sign-out. Signing out, or changing the password, ends it.

**Employees**
- Apply for leave: choose a leave type and dates, add a reason.
- Follow each request as pending, approved or rejected in a searchable list, and print the certificate of an approved one from it.
- Dashboard with their requests, days taken this year, who is on leave today and a calendar.
- Bell notification counting the decisions they have not looked at yet; opening **My leaves** clears it.
- See their department and every leave type with its description.
- Edit their profile.

**Administrators**
- Create, edit and delete employees, departments and leave types.
- Review each request and approve or reject it, with remaining days recorded.
- Dashboard with organisation totals, requests by status, approved days by month and how many are out today.
- Bell notification counting the new requests they have not opened yet; opening one takes it off, and changing a request's status tells the employee again.
- **Settings**: organisation name, address, contact details, logo, reference prefix and number length, certificate title and footer. Set once, used on every certificate.

**For everyone**
- Search, page size and paging on every list, without reloading the page.
- A light and a dark theme. The choice is remembered per browser under `bsTheme` and applied before the first paint, so there is no flash. The palette and text colours live in `public/assets/css/theme.css`, which every layout loads last; text meets WCAG AA contrast in both themes.
- Automatic sign-out after 15 minutes of inactivity, with a warning first (`Auth::IDLE_TIMEOUT`).
- One design for both roles. The sidebar is built from the signed-in role, and each panel is closed to the other role: a signed-in user who opens the other role's URL gets a 403 page with a way back to their own dashboard.

</details>

<details>
<summary><b>Look and feel</b> <sub>themes, lists, the certificate, a phone</sub></summary>

One calm palette, small type (Inter, bundled), and a light and a dark theme that follow a switch in the top bar. The top bar and the sidebar both follow the theme, light in light mode and dark in dark mode, and a menu group opens into indented rows on a guide line. People appear as their initials, so there are no profile pictures to store.

| Dark | Light |
|---|---|
| <img alt="Dashboard, dark" src="public/images/dashboard_dark.webp"> | <img alt="Dashboard, light" src="public/images/dashboard.webp"> |

#### Lists that search as you type
<img width="100%" alt="Applied leaves" src="public/images/applied_admin.webp">

#### The leave certificate and the settings behind it
| Certificate | Settings |
|---|---|
| <img alt="Leave certificate" src="public/images/leave_document.webp"> | <img alt="Settings" src="public/images/settings.webp"> |

#### Applying for leave
<img width="100%" alt="Apply for leave" src="public/images/employee_apply_leave.webp">

#### Home, sign in and a phone
<table><tr>
<td width="40%" valign="top" align="center"><img alt="Home" src="public/images/home.webp" width="100%"><br><sub>Home</sub></td>
<td width="40%" valign="top" align="center"><img alt="Sign in" src="public/images/login.webp" width="100%"><br><sub>Sign in</sub></td>
<td width="20%" valign="top" align="center"><img alt="On a phone" src="public/images/mobile_responsive.webp" width="100%"><br><sub>On a phone</sub></td>
</tr></table>

</details>

<details>
<summary><b>Setup</b> <sub>requirements, a web server, troubleshooting</sub></summary>

<details>
<summary><b>Requirements</b></summary>

You need all of the following before installing.

| Requirement | Version | Why |
|---|---|---|
| **PHP** | **8.5 or newer** | Runtime for the app and the CLI scripts. |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl` | Database access, string handling, TLS for outgoing email. |
| **MySQL / MariaDB** | MySQL 8+ or MariaDB 10.6+ | Data store. The migration creates the database if your user may. |
| **Composer** | 2.x | Installs PHPMailer and Faker. |
| **Web server** | nginx + PHP-FPM, Apache (mod_rewrite), or PHP's built-in server for development | Must serve the `public/` folder. |
| SMTP account | any provider | Needed for registration emails and password reset. The rest of the app works without it. |
| Browser | any current Chrome, Firefox, Safari or Edge | Bootstrap, its icons, Font Awesome, DOMPurify and the page's other JavaScript libraries load from public CDNs, so the browser needs internet access. The Inter font is bundled. |

Check your setup:

```bash
php -v                                    # must report 8.5 or newer
php -m | grep -Ei "pdo_mysql|mbstring|openssl"
composer --version
mysql --version                           # or: mariadb --version
```

Composer libraries (installed for you): `phpmailer/phpmailer` ^6.6 and `fakerphp/faker` ^1.23. Faker is only used to generate demo data.

</details>

<details>
<summary><b>Web server setup</b></summary>

**nginx + PHP-FPM**

```nginx
server {
    listen 80;
    server_name leave.test;
    root /path/to/leave-management-php/public;
    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location = /index.php {
        include fastcgi_params;
        fastcgi_pass unix:/run/php-fpm/www.sock;   # your PHP 8.5 FPM socket
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ \.php$ { return 404; }   # only index.php may run
    location ~ /\.    { deny all; }     # hide dotfiles
}
```

**Apache**: set `DocumentRoot` to `public/` and enable `mod_rewrite`. The bundled `public/.htaccess` sends every non-file request to `index.php`, redirects HTTP to HTTPS, and sets the Nairobi time zone.

**Anything else**: keep `app/`, `bootstrap/`, `config/`, `routes/`, `src/`, `views/`, `vendor/`, `logs/` and `bin/` outside the web root or unreachable. Only `public/` should be exposed, and `public/index.php` is the only PHP file that runs.

</details>

<details>
<summary><b>Troubleshooting</b></summary>

| Symptom | Fix |
|---|---|
| "Database connection failure" page | Check `src/database.php`; confirm the user can connect and create the database. Details are in `logs/database_error.log`. |
| `Failed opening required .../vendor/autoload.php` | Run `composer install`. |
| Blank or 404 on every route | Run `php -S localhost:8088 -t public public/index.php` from the project root; on nginx or Apache the document root must be `public/` with a fallback to `index.php`. |
| Page loads without styles | Assets are served from `/assets/`; make sure the server does not rewrite static files to PHP. |
| No verification or reset email | Fill in `src/smtp.php` and check that your host allows outbound SMTP. |
| Wrong dates or times | Set `date.timezone` in your PHP config (the Apache `.htaccess` uses `Africa/Nairobi`). |

</details>

</details>

<details>
<summary><b>For developers</b> <sub>database, project layout, adding a column, security</sub></summary>

<details>
<summary><b>Database design</b></summary>

```mermaid
erDiagram
    roles ||--o{ users : "has"
    departments ||--o{ users : "has"
    users ||--o{ appliedleaves : "applies"
    users |o--o{ appliedleaves : "approves"
    users ||--o{ remember_tokens : "stays signed in on"
    leavetypes ||--o{ appliedleaves : "is of"
    users {
        int id PK
        string first_name
        string last_name
        string email
        string verify_status
        int department_id FK
        int role_id FK
    }
    appliedleaves {
        int id PK
        int applied_by FK
        int leavetype_id FK
        date from_date
        date to_date
        string status
        int approved_by FK
        datetime approved_at
        datetime seen_at
    }
    leavetypes {
        int id PK
        string name
        int minimum_period
    }
    departments {
        int id PK
        string name
    }
    roles {
        int id PK
        string name
    }
    remember_tokens {
        int id PK
        int user_id FK
        string selector
        string token_hash
        datetime expires_at
    }
    settings {
        int id PK
        string org_name
        string logo
        string ref_prefix
        string doc_title
    }
```

`appliedleaves.seen_at` is when the person the leave's current state is for last saw it: an administrator for a pending request, the employee for a decision. It is what the bell counts. `settings` holds a single row: the letterhead and reference format used on every certificate. `remember_tokens` has one row per device that ticked **Remember Me**: only a hash of the cookie's secret is stored, and the rows go when the user is deleted.

</details>

<details>
<summary><b>Project layout</b></summary>

```
public/              The only web-facing folder: index.php (the one entry point), .htaccess, assets/ (css, js, fonts), images/, uploads/ (the logo)
bootstrap/           app.php: loads the autoloader, for the web and for bin/
routes/              web.php: the main router (all routes)
config/              menu.php: the sidebar entries and the roles that see them
app/
  Auth/              Sign-in state, the signed-in role and the idle timeout
  Middleware/        SessionAuthMiddleware (signed in, right panel, not idle) and GuestMiddleware
  controllers/       Controller base, FrontEnd, Session, admin/ and employee/ controllers
  models/            User, Role, Department, LeaveType, AppliedLeave
  Services/          LeaveInsights (dashboard figures), LeaveDocument (the certificate), Settings (the letterhead)
  support/           Route and BaseModel (router and query builder)
  database/          PDO wrapper, migrations, blueprints, seeder
  Responses/         View rendering, JSON responses and redirects
  messages/          Flash messages
views/               admin/, employee/ and frontend/ pages, layouts/ (page shells), partials/ (fragments, datatable.php, certificate.php), errors/
bin/                 migrate.php, seed.php (command line only)
src/                 Your local config: database.php, smtp.php
logs/                Runtime logs and the database-error page
```

</details>

<details>
<summary><b>Know how</b></summary>

**Add a column to an existing table.** Append an entry with a newer timestamp id to the `$migrations` array in `bin/migrate.php`, then run `php bin/migrate.php`. Never edit an entry that has already run.

```php
[
    'id' => '2026_10_28_120000_add_phone_to_users',
    'type' => 'add_columns',
    'table' => 'users',
    'up' => function ($table) {
        $table->string('phone', 20)->nullable()->comments("User's phone number");
    },
],
```

Make new columns `->nullable()` or give them a `->default(...)`, since the table may already hold rows.

</details>

<details>
<summary><b>Security notes</b></summary>

- `src/database.php` and `src/smtp.php` hold credentials. Keep them out of version control (they are listed in `.gitignore`).
- Serve over HTTPS. Sessions and passwords travel in the clear otherwise.
- Seeded accounts all use `password123`.

</details>

</details>

## License

Released under the [MIT License](LICENSE). Copyright (c) 2023-2026 Ronald Kimeli.
