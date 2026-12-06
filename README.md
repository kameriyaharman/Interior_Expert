# Interior Expert

Software to run an interior business from first enquiry to handover.

| Folder | What | Tech |
|---|---|---|
| `admin/` | Web admin panel **and** the JSON API used by the app | Plain PHP 8 + MySQL (runs on any Linux shared hosting) |
| `app/` | One mobile app with three faces: **customer**, **team** (designer / site supervisor) and **owner** — chosen by the user's role after OTP login | React Native (Expo SDK 58, Expo Router) |

All rates are per **sq ft**, GST is **18 %** (changeable in admin → Settings), and the rate list, payment plan, project stages, warranty, estimator areas, offer banner, UPI ID etc. are all editable from the admin panel.

## Admin panel (`admin/`)

Screens: Dashboard · Leads · Site visits + measurements · Quotation builder (from rate list, GST, discount, versions, print/PDF) · Projects (timeline, site updates with photos, 3D designs for approval, payment milestones, materials, worker attendance, snag list, warranty, costs, P&L) · Material approvals · Payments (confirm UPI, WhatsApp reminders) · Expenses · Reports · Rate list · Portfolio · Team & customers · Service requests · Referrals & reviews · Settings.

The database tables are created automatically on the first visit (`database/schema.sql`), together with the real rate list.

### Deploy on Linux shared hosting (cPanel)
1. cPanel → MySQL Databases: create a database + user, give the user all privileges.
2. Upload the **contents** of `admin/` to `public_html/` (or a sub-domain folder like `admin.yourdomain.in`).
3. Copy `config.local.sample.php` → `config.local.php` and fill in DB name/user/password, your admin mobile + password, `demo_data => '0'`, and `base_url`.
4. Select PHP 8.1+ in cPanel (MultiPHP Manager). `pdo_mysql` must be enabled (it is by default).
5. Open the site → you'll get the login page. Log in with the admin mobile + password from step 3, then change the password.
6. The API is at `https://your-domain/api/…` (`.htaccess` handles the routing; if mod_rewrite is off, `api/index.php?r=…` also works).

### Deploy on Railway (current)
`admin/Dockerfile` builds a PHP + Apache image. Railway service settings: root directory `/admin`, a MySQL service, variables `MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD` (references to the MySQL service), `ADMIN_PHONE`, `ADMIN_PASSWORD`, `DEMO_DATA`, and a volume mounted at `/var/www/html/uploads` for photos.

### Local run
```bash
cd admin && cp config.local.sample.php config.local.php   # edit DB details
php -S localhost:8080
```

## Mobile app (`app/`)

```bash
cd app
npm install
EXPO_PUBLIC_API_URL=https://your-admin-domain/api npx expo start   # scan QR with Expo Go
```

* **Customer**: OTP login, home with offer + room types, design gallery & detail, cost estimator, book free site visit (floor plan upload), my project (progress, timeline), site photo updates, 3D design approval with comments, room-wise quotation with digital sign, milestone payments via UPI (UTR is confirmed by office), warranty, service request, rating, refer a friend.
* **Team**: today's visits & running sites, measurement entry (ft → sq ft, photo), daily update with photos (customer sees it), material request, worker attendance with daily wage, snag list.
* **Owner**: today's numbers + approvals, leads pipeline, quotation builder from rate list, projects with delay flags, project P&L, money in / out.

**Login (demo mode)**: OTP is not sent by SMS yet — with "OTP demo mode" on (Settings) every number uses the demo code (default `1234`). Turn it off after connecting an SMS provider (MSG91 / Fast2SMS — hook point is in `admin/api/index.php`, route `auth/otp`).

Web build (used for the live preview): `npm run build:web && npm run serve`.

Android APK: `npx eas-cli@latest build -p android --profile preview` (set the API URL in `eas.json`).
