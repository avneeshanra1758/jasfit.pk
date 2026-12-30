# JASFIT — Live Deploy (https://jasfit.pk)

## 1) Upload files

Upload the full project to `public_html` (domain root):

- PHP files, `assets/`, `uploads/`, `admin/`, `views/`, `models/`, `includes/`, `config/`, `database/`
- `.htaccess`
- `config/credentials.php` (already filled for live)

**Do NOT upload your local XAMPP `.env`** (it has `http://localhost/jasfit`).

## 2) Database

1. Create DB + user in cPanel (or use existing):
   - DB: `jasf_jasfit`
   - User: `jasf_admin`
   - Pass: `Hello@1785`
2. Import `jasf_jasfit.sql` (or `database/database.sql`) via phpMyAdmin.
3. Confirm in Admin → Settings: currency `PKR`, Pakistan phone/address.

## 3) Live credentials

`config/credentials.php` is the source of truth on live:

```
Domain:  https://jasfit.pk
DB name: jasf_jasfit
DB user: jasf_admin
DB pass: Hello@1785
```

Optional: copy `.env.live.example` → `.env` only if credentials.php is missing.
Never put `localhost` in `JSFIT_APP_URL`.

## 4) Domain root

Site runs at `https://jasfit.pk/` (no `/jsfit` subfolder).
`.htaccess` forces HTTPS + strips `www`.

## 5) Folder permissions

Writable:
- `uploads/`
- `uploads/products/` (and any admin upload folders)

## 6) Lock installer

After live works:
- Delete `setup.php` and `check-live.php` from the server
- Keep `JSFIT_DEBUG=0` (credentials.php already sets this)

## 7) Admin

Open: `https://jasfit.pk/admin/`

Change the seed admin password immediately after first login.

## 8) Smoke test

1. Homepage + Shop — CSS/images load, links say `jasfit.pk` (not localhost)
2. Product → Add to Cart
3. Checkout COD
4. Admin products / Homepage Sections
5. Mobile layout

## Common fixes

| Problem | Fix |
|--------|-----|
| Links show localhost | Delete live `.env` if it has localhost; keep `credentials.php` |
| CSS/JS broken | Same — APP_URL must be `https://jasfit.pk` |
| Pretty URLs 404 | Confirm `.htaccess` uploaded; Apache `AllowOverride All` |
| White page | PHP 8+, DB credentials, `check-live.php` once then delete |
| Images missing | Upload `assets/` + `uploads/`, folder permissions |
