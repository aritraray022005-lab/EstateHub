# EstateHub — Real Estate Management System

A complete PHP + MySQL property marketplace: visitors browse **admin‑verified** listings, registered users list
properties and send inquiries, sellers manage their listings and replies, and admins review everything.

## Quick start (XAMPP / WAMP / MAMP / any PHP 7.4+ host)

1. Copy this folder into `htdocs` (e.g. `htdocs/estatehub`).
2. Start **Apache** and **MySQL**.
3. If your MySQL password isn't empty, edit `config.php`.
4. Open **http://localhost/estatehub/** — you'll be sent to the installer automatically.
5. Choose an admin email + password (tick *Load demo listings* to explore with sample data) and click **Install**.
6. **Delete `install.php`** when it finishes.

Admin portal: `/admin-login.php`  ·  Demo users (if loaded): `aarav@demo.test`, `meera@demo.test`, `rohan@demo.test` — password `Demo@12345`.

Prefer manual setup? Import `database/schema.sql` in phpMyAdmin, then create an admin row yourself
(`INSERT INTO admins (name,email,password) VALUES (..., ..., '<output of password_hash()>')`).

Requirements: PHP 7.4+ with `mysqli` (mysqlnd) and `fileinfo`/GD not required; MySQL 5.7+ or MariaDB 10.3+.

## How it works

| Who | What they can do |
|---|---|
| Visitor | Search & filter verified listings, view photos, register |
| User | List a property (with photos) → **edit**, **mark sold/rented**, **relist**, **delete**; send inquiries (edit/cancel them); see **received inquiries** and mark them Read / Replied / Closed; contact buyers by email, call or WhatsApp |
| Admin | Dashboard with stats, search & filters; review a listing → **approve** or **reject with a reason** (seller sees it) → jumps to the next pending listing; manage all inquiries |

Listing lifecycle: `Pending review → Live → Sold/Rented` (or `Rejected → edit → Pending`).
Any edit by a seller sends the listing back to review.

## Project structure

```
index.php, properties.php, property-details.php   public pages
login.php, register.php, logout.php                 user auth (each page also handles its own form)
sell-property.php (create + edit), my-properties.php, my-inquiries.php
admin-login.php, admin-dashboard.php, admin-property-review.php, admin-inquiries.php, admin-logout.php
config.php                                          database + app settings
install.php                                         one-time installer (delete afterwards)
includes/   bootstrap.php (session+DB), helpers.php (all shared functions), icons.php,
            header.php / footer.php / admin-header.php / admin-footer.php / property-card.php
database/   schema.sql, demo.php
assets/     style.css (design system, light + dark), main.js, demo/ (sample illustrations)
uploads/properties/   user photos (PHP execution disabled by .htaccess)
```

Each page follows the same pattern: `bootstrap` → handle POST → load data → include header → HTML → include footer.
Database access is just `db_all()`, `db_one()`, `db_value()` and `db_run()` (prepared statements) from `includes/helpers.php`.

## Security built in

CSRF tokens on every form · prepared statements everywhere · `password_hash` · session ID regenerated at login ·
HttpOnly/SameSite cookies · login throttling (8 failures / 15 min per IP) · uploads verified with `getimagesize`,
random filenames, size/count limits · output escaped with `e()` · open‑redirect‑safe `?next=` ·
owners' contact details are shared only through inquiries (never shown publicly) · approve/reject/delete are POST‑only.

For production also enable HTTPS and set `APP_DEBUG` to `false` (default) in `config.php`.

## Customising the look

All colours, radii and shadows are CSS variables at the top of `assets/style.css` (`:root` for light,
`:root[data-theme="dark"]` for dark). Change `--brand` / `--accent` to re‑theme the whole site.
The theme toggle in the header remembers the visitor's choice.

## Database notes (if you are upgrading an older copy)

The original zip did not include a schema, so `database/schema.sql` was reconstructed from the code. New columns/tables vs. the old code:
`properties.admin_note`, `properties.updated_at`, `users.created_at`, and the `login_attempts` table. For an existing database:

```sql
ALTER TABLE properties ADD COLUMN admin_note VARCHAR(500) NULL;
ALTER TABLE properties ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
CREATE TABLE login_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, scope VARCHAR(10) NOT NULL,
  ip VARCHAR(45) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY(scope, ip, created_at));
```
Plain‑text passwords from the old version are no longer accepted — reset them with `password_hash()`.
