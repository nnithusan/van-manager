# Van Manager v4.0 — XAMPP + InfinityFree (PHP + MySQL)

> Latest changes and full file list: see **PROJECT-NOTES.md**.

Hire van business tracker: Normal hire, PickMe, family use, fuel (auto litres),
expenses, profit / loss, reports, backup — with login.

## Install (first time)

1. **XAMPP Control Panel** open panni **Apache** and **MySQL** rendaiyum **Start** pannunga.
2. Intha `van-manager` folder-ai copy panni ingey podunga:
   `C:\xampp\htdocs\van-manager`
3. Browser-la open pannunga: **http://localhost/van-manager/**
4. Setup page varum — unga name, username, password kudunga →
   **Create database & account**. (Database `van_manager` thaanaa create aahum.)
5. **Go to sign in** → login pannunga. Ready!

## Customer page (v3.7)

- **Main link** (`https://vanmanager-trinco.infinityfreeapp.com/`) = customer page:
  van details, photos, fare calculator (customer vilai mattum), WhatsApp booking.
- **Unga app** = `/app.php` (login venum). Login aanaa customer page mele "Open your Van Manager" link varum.
- Van details / phone: app → **Settings → Customer page**.
- Photos: `htdocs/photos/` folder-la `.jpg` files podunga (1.jpg, 2.jpg… order-la varum).
- Cost, laabam, bargain rates `shared.php` + login-ku pinnaala `appjs.php` mattum — customer-ku pogaathu.

## InfinityFree-la online-aa host panna

1. **Account + website create** — infinityfree.com → Sign up → *Create Account* →
   free subdomain thervu pannunga (e.g. `vanmanager.infinityfreeapp.com`).
2. **Database create** — Control Panel (vPanel) → **MySQL Databases** →
   name `vanmanager` kudunga → *Create Database*.
   Appo kaattura 4 values-ai note pannunga: **MySQL Hostname** (sqlXXX.infinityfree.com),
   **MySQL DB Name** (if0_xxxxxxxx_vanmanager), **MySQL Username** (if0_xxxxxxxx),
   **MySQL Password** (Client Area → Account → *Show password*).
3. **config.php edit** — `else { ... }` part-la irukkura 4 sample values-ai
   unga values-aa maathunga. (Windows-la thaan XAMPP values use aagum; online-la thaanaa
   InfinityFree values edukkum.)
4. **Upload** — Client Area → *File Manager* → **htdocs** folder thiranga →
   ange irukkura `index2.html` delete pannunga → intha folder-la ulla ellaa files +
   `assets/` + `sessions/` folders-aiyum `htdocs`-kulla upload pannunga
   (`.htaccess` file-um sernthu). FileZilla (FTP) use pannalaam.
5. **Setup** — browser-la `https://unga-site.infinityfreeapp.com/` open pannunga →
   Setup page varum. **Setup key** = config.php-la potta MySQL password.
   Name, username, password kudunga → *Create database & account* → sign in.
6. **SSL (https)** — Client Area → *SSL Certificates* → free certificate install pannunga.
   https work aana pinnaadi `.htaccess`-la "Force HTTPS" 4 lines-la `#` remove pannunga.
7. **Phone-la app maathiri** — Chrome-la site open → ⋮ menu → *Add to Home screen*.

### Online-la problem vandhaa

- "Almost there — fill in config.php" → step 3 innum pannala.
- "Database not reachable" → config.php 4 values check pannunga (hostname-la typo common).
- New site-ku DNS ready aaga 24–72 mani nearam aagalaam — "site not found" vandhaa wait pannunga.
- Data XAMPP-la irundhu kondu vara: XAMPP version-la **Settings → Download backup file** →
  online version-la **Settings → Backup → Restore**.

## Phone-la use panna (same WiFi)

1. Computer-la Command Prompt open panni `ipconfig` type pannunga →
   **IPv4 Address** paarunga (e.g. `192.168.1.10`).
2. Phone browser-la: `http://192.168.1.10/van-manager/`
3. Windows Firewall "Allow access" ketta **Allow** kudunga (Apache-ku).

## Old online version data-vai kondu vara

Pazhaiya (Claude) version-la **Settings → Copy backup** amukki, text-ai
Notepad-la paste panni `old-backup.json` nu save pannunga.
Puthu version-la **Settings → Backup → Choose File → Restore** (rendu thadavai tap).

## Files

| File | Velai |
|---|---|
| `index.php` | Customer page (public) |
| `app.php` | Owner app (login venum) |
| `appjs.php`, `private/owner.js` | Owner app script (login-ku mattum) |
| `shared.php` | Settings + hire rates |
| `assets/site.js` | Customer fare calculator |
| `photos/` | Van photos for customer page |
| `api.php` | Save / load / delete / export — JSON API |
| `install.php` | First-time setup (DB + owner account) |
| `login.php`, `logout.php` | Sign in / out |
| `config.php` | MySQL login — XAMPP + InfinityFree rendum |
| `sessions/` | Login sessions (30 naal sign-in-la irukkum; browser-ku block) |
| `db.php` | Database connection, session, security helpers |
| `database.sql` | Table structure (phpMyAdmin-la manual import panna) |
| `assets/app.css` | Design |

## Database tables

- `users` — login accounts (password hashed)
- `trips` — Normal / PickMe / Family trips (km, amount, commission, paid)
- `expenses` — fuel (litres, price per litre) and other expenses
- `settings` — van name, plate, PickMe %, service km, target, fuel price

## Security

- Passwords stored with `password_hash` (bcrypt)
- All database queries use prepared statements (no SQL injection)
- CSRF token on every change; session cookie is HttpOnly
- `.htaccess` blocks direct access to `config.php`, `db.php`, `.sql`, `.md`, `sessions/`
- Online setup page MySQL password (setup key) illaama owner account create panna vidaathu
- 5 thadavai wrong password → konja nearam login lock
- Live-aa internet-la host panninaa: `config.php`-la strong MySQL password
  vachchu, HTTPS use pannunga.

## Backup

Settings → **Download backup file** (JSON). Maasam oru thadavai pen drive /
Google Drive-la save pannunga. phpMyAdmin → `van_manager` → Export-um
pannalaam.
