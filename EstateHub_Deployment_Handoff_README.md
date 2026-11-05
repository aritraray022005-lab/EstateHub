# EstateHub Deployment --- Handoff / Resume Notes

**Last updated:** 5 November 2026\
**Purpose:** Give this file to another chatbot to continue
troubleshooting the EstateHub deployment from the current point.

## 1. Project overview

-   Project: **EstateHub**, a real-estate management website.
-   Stack: Core PHP, MySQLi, HTML, CSS and JavaScript.
-   Local project folder:
    `D:\Tools\XAMPP\htdocs\allprojects\project1.0\estatehub`
-   Hosting: InfinityFree
-   Website: `https://estatehub.42web.io`
-   Hosting directory: `htdocs`
-   No separate Node.js backend.

## 2. Hosting/database details

-   InfinityFree account username: `if0_43361242`
-   MySQL host: `sql303.infinityfree.com`
-   MySQL username: `if0_43361242`
-   MySQL database: `if0_43361242_estatehub`
-   MySQL port: `3306`
-   Server IP previously shown: `185.27.134.109`

**Security:** The database password was accidentally pasted into a chat.
The previous assistant instructed me to rotate/change the MySQL password
in InfinityFree and update `DB_PASS` in `config.php`. Do not ask me to
paste the password into chat. First ask whether I have rotated it. Never
include any password in notes, prompts, screenshots, or code shared with
a chatbot.

## 3. Current deployment state

-   Project files have been uploaded to InfinityFree `htdocs`.
-   The correct EstateHub database has been imported successfully.
-   Online database tables and approximate row counts:
    -   `admins`: 1
    -   `inquiries`: 5
    -   `properties`: 16
    -   `property_images`: 2
    -   `users`: 13
-   Tables are InnoDB and use `utf8mb4_general_ci`.
-   A standalone database connection test succeeded.
-   Homepage eventually loaded at
    `https://estatehub.42web.io/index.php`.
-   InfinityFree warned that a newly created domain can take up to 72
    hours to resolve.
-   Do not drop/re-import the database or rerun an installer. The
    database is already imported correctly.
-   An empty `install.lock` exists in `htdocs`. **Keep it. Do not delete
    it.**
-   `install.php` was deleted earlier. Do not recreate it without a
    specific verified reason.

## 4. Main issue: Google Safe Browsing warning

Chrome displays a red **"Dangerous site"** warning for the domain. It
has appeared on routes including: -
`https://estatehub.42web.io/properties.php?listing=Sale` -
`https://estatehub.42web.io/properties.php?listing=Rent` - Login-related
pages - The Google Search Console HTML verification file

Google Search Console was set up for: `https://estatehub.42web.io/`

The Search Console **Security issues** report showed: - **2 issues
detected** - **Deceptive pages** - **Possible Phishing Detected on User
Login** - Sample URLs: `N/A`

The report descriptions say pages may trick visitors into revealing
personal information, and Chrome may warn users when they enter saved
login credentials on some pages.

Important: - Do not assume this is merely because InfinityFree is free
hosting. - Do not claim the site is safe/clean yet. - Do not tell me to
bypass Chrome's warning. - Do not request Google's review until the
remaining relevant files and live deployment have been checked. - After
checking and fixing the site, use Search Console → Security & Manual
Actions → Security issues to mark the issue fixed/request review. A
false-positive report can also be submitted at
`https://safebrowsing.google.com/safebrowsing/report_error/`. - Search
Console verification alone does not remove the warning.

## 5. Files/configuration already checked

### `config.php`

Uses constants including `APP_NAME` (`EstateHub`), `APP_DEBUG`
(`false`), `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_PORT`.

`APP_NAME` was initially missing and was added; this fixed an exception
in `includes/header.php`.

Do not expose the real `DB_PASS`. If it has not yet been rotated, rotate
it in InfinityFree and update the local/live `config.php` privately.

### `includes/bootstrap.php`

Reviewed. It loads config, sets error reporting based on `APP_DEBUG`,
configures session cookies/security headers, loads helpers/icons,
registers an exception handler, logs errors to
`htdocs/estatehub-debug.log`, and connects to MySQL. The pasted version
appeared generally normal, but the debug log must not remain publicly
accessible.

### `includes/header.php` and `includes/footer.php`

Reviewed. They appeared to contain ordinary navigation, metadata, local
CSS/JS references and footer links. No suspicious external credential
destination was apparent in the pasted code.

### `login.php`

Reviewed. It uses CSRF validation, login rate limiting, a prepared SQL
query, `password_verify()`, `password_hash()` rehashing and session ID
regeneration. The form posts to the site's own login page. No obvious
phishing implementation was apparent in the pasted file.

### `register.php`

Reviewed. It validates input, checks duplicate email with prepared SQL,
hashes passwords, uses CSRF validation and regenerates the session ID.
No obvious phishing behavior was apparent.

### `admin-login.php`

Reviewed. It uses CSRF validation, rate limiting, prepared SQL, password
verification, session regeneration and password rehashing. No obvious
suspicious behavior was apparent.

### `logout.php`

Reviewed. It uses POST, CSRF validation, clears session values and
regenerates the session ID. No obvious suspicious behavior was apparent.

### `index.php`

Reviewed. It looked like a normal property-listing homepage. However,
the pasted version began with these temporary debug lines:

``` php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
```

Remove those three lines from the live `index.php`. Production errors
should be handled/logged by bootstrap, not displayed to visitors.

### `assets/main.js`

Reviewed. It handles normal UI behavior: theme preference, mobile
navigation, dismissible alerts, form double-submit prevention, filter
auto-submit, password visibility/strength meter, confirmation dialogs,
property gallery/lightbox, property form helpers and image validation.
No suspicious external requests, credential exfiltration, external
script loading or redirects were apparent in the pasted JS.

### `.htaccess`

Reviewed. It contained `Options -Indexes`, `DirectoryIndex index.php`,
deny rules for `config.php` and `install.lock`, and cache expiry rules.
No suspicious rewrite or redirect was apparent. However, the shown rules
did not protect `estatehub-debug.log`. Ensure that log is not publicly
readable; protect it or remove it when debugging is finished.

## 6. Diagnostic files / cleanup

Temporary files created during troubleshooting included: -
`phpinfo.php` - `debug.php` - `check-db.php` - `test-db.php` -
`test.html` - `estatehub-debug.log` - `google497c8cf6e0df4ffe.html`
(Search Console verification file)

`phpinfo.php` exposes server configuration and should be deleted after
use. Delete other temporary diagnostic files when no longer needed. Keep
`install.lock`.

If the debug log is still required, protect it from public access and do
not share it if it contains secrets or sensitive server paths. Remove it
after troubleshooting is complete.

## 7. File-review caveat / files still needed

At one point, code labeled as `includes/helpers.php` appeared to
actually be another copy of header/navigation code. The actual
`includes/helpers.php` has **not** yet been properly reviewed.

The previous assistant requested these remaining files: 1. Actual
`includes/helpers.php` 2. `includes/icons.php` 3. `properties.php` 4.
Property details page (whatever filename the project uses) 5.
`sell-property.php` 6. Forgot-password / reset-password files, if
present

Also compare the live hosting files with the local project files. We
need to confirm the live site contains the same code that was inspected.

## 8. Next steps --- follow this order

1.  **Check database password rotation.** Ask whether I changed the
    exposed MySQL password in InfinityFree. If not, guide me through
    rotating it without asking me to reveal it. Update `DB_PASS`
    privately in the correct config file(s).
2.  Confirm the temporary `display_errors` lines have been removed from
    the live `index.php`.
3.  Ensure `phpinfo.php` and other unneeded diagnostic files are
    deleted. Keep `install.lock`.
4.  Make sure `estatehub-debug.log` is not publicly readable; protect it
    or remove it when no longer needed.
5.  Inspect the actual remaining PHP files listed above, especially
    login, registration, password reset, property submission and
    admin-related forms.
6.  Check for unexpected PHP/JS files, unfamiliar scripts, redirects,
    injected code, changed timestamps or files that do not belong to the
    project.
7.  Compare live files against the local project source. Do not assume
    the local ZIP or a previous AI's review proves the live files are
    identical.
8.  Recheck the Search Console Security issues report and inspect any
    newly listed sample URLs or details.
9.  Only after the site has been checked and any real issue fixed,
    request a Google Security Issues review. Do not promise immediate
    removal; Google review can take time.

## 9. Helpful dashboard links

-   InfinityFree dashboard: `https://dash.infinityfree.com/login`
-   InfinityFree hosting control panel:
    `https://cpanel.infinityfree.com/panel/indexpl.php`
-   InfinityFree file manager used previously:
    `https://filemanager.ai/new3/index.php?home=%2Fhtdocs`
-   Google Safe Browsing report:
    `https://safebrowsing.google.com/safebrowsing/report_error/`

## 10. Instructions for the next chatbot

Continue from this handoff. I am a beginner, so: - Give instructions in
simple language. - Work **one step at a time**; do not overwhelm me with
a huge checklist. - Do not ask me to share passwords, API keys, tokens
or other secrets. - Never repeat the database password from earlier
messages. - Do not delete/recreate the database, rerun the installer, or
delete `install.lock`. - Do not assume the Google warning is a false
positive or that the site is safe based only on the files reviewed so
far. - When asking me to paste code, request one specific file at a time
and tell me its exact path. - Explain exactly where to click/type in
InfinityFree or Search Console. - Keep security warnings clear and do
not suggest bypassing browser protections.

**Resume by asking:** "Have you rotated the MySQL database password in
InfinityFree and updated `DB_PASS` in `config.php`? Please answer yes or
no---do not send the password."
