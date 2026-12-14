# EcoRoute — Garbage Collection Scheduling with GPS Tracking & Email Notification (IT 307)

EcoRoute joins the **edp** login/register system with the garbage-collection app, and looks and works like the EcoRoute prototype:
pill tabs, a green card layout (with automatic dark mode), a **Live tracking** panel (Truck GPS, progress bar, Stops & ETA, ping log),
a weekly **Schedule** with day chips, **Residents**, and an **Email outbox**.

## Install (XAMPP)
1. Copy this folder into `C:\xampp\htdocs\` and start **Apache** and **MySQL**.
2. Create/import the database (optional, the app also creates its own tables): phpMyAdmin → import `database.sql`.
3. Open `http://localhost/<folder>/seed_admin.php` once to create the first admin, then **delete `seed_admin.php`**.
   Admin login: `admin` / `Jeffry@123` (change it).
4. Open `http://localhost/<folder>/login.php`.
5. Admin dashboard → **Load demo data** to try everything (logins are shown after loading).

## Accounts
There are **five kinds of account**, and **Admin is kept separate from the LGU / municipal staff**:

| Account | How it is created |
|---|---|
| **Admin** (system) | **Cannot register.** The first admin comes from `seed_admin.php`; later admins are added by an existing admin on *Admin → Users → Add an account*. |
| **Municipal staff** (LGU) | Registers on `register.php`, or is created by an admin. The admin assigns them to an area (barangay). |
| **Barangay staff** | Registers on `register.php` and **chooses their barangay** there (required). They get the **same pages and permissions as municipal staff** (manage their barangay's collection points, schedule, announcements, drivers, truck tracking) for that barangay. An admin can also create them or change their barangay / role (*Admin → Users*). |
| **Driver** | Registers on `register.php` (full name + phone required), **or** is created by an admin (*Users*) or by municipal staff (*Drivers* page). The admin or staff assigns a truck. |
| **Resident** | Registers on `register.php`, or is added by an admin. |

No admin verification: everyone except Admin can log in right after registering.
Internally the municipal-staff role is stored as `barangay_official` and barangay staff as `barangay_staff`; both are listed in `STAFF_ROLES` (`app/includes/functions.php`), so every page that accepts municipal staff accepts barangay staff too. The database role list is upgraded automatically the first time the app runs (or import `database.sql`).

> Anyone can still register as Municipal staff or Barangay staff (and pick any barangay). If that is too open for your school demo / LGU, ask me to add an approval step.

## Attendance (Time in / Time out) — drivers, municipal staff, barangay staff
- **Everyone who works in the system has attendance:** drivers, municipal staff and barangay staff each press **Time in** when they start and **Time out** when they finish. The time and hours worked are recorded, and a shift left open is ended automatically at 23:59:59 and flagged **auto**.
- **Each person sees their own record:** the **Attendance** card on *My route* (driver) and *My area* (staff), plus a full **My attendance** page (menu) with a month view, days present, total hours, auto-closed shifts and CSV export.
- **Drivers only:** *Start pickup* is refused until the driver has timed in, an off-duty driver's GPS is not stored and does not appear on any map, and Time out is refused while a pickup is still ongoing.
- **Admin → Attendance:** all three roles together. Filter by date range, role or person; see who is on duty now (drivers / staff split) and who has **not timed in today**; export CSV (includes the role).
- **Staff → Drivers:** each driver shows *On duty since…*, *Timed out* or *Not timed in* for today.
- Time in / Time out are written to the activity logs. Data is in the `driver_attendance` table (the name is kept; it now holds staff shifts too).

## Live drivers (admin and staff)
- **Live drivers** (menu, admin + municipal staff + barangay staff) shows **every driver on one map** and in a list, refreshed every 5 seconds.
- Status per driver: **On route** (collecting), **Online** (timed in, location on), **No signal** (timed in but no GPS for 90 s, shown faded at the last known spot) and **Off duty** (not timed in). Each row shows the truck, phone, barangay being collected and the time-in.
- **Residents on the same page:** tick *Show residents* to see 🏠 markers at each collection stop with the number of residents there (orange = waiting, green = collected today; hover for names). Below the map is a searchable residents list (name, phone, barangay, stop, today's status) that you can filter by barangay. Admin sees all barangays; municipal / barangay staff see only their own barangay's residents. Drivers and residents cannot open this page.
- Zoom to a driver from the list or the dropdown, tick **Follow this driver** to keep the map on them, or **Show all** to fit everyone.

## Truck route trail (residents, staff, admin)
- On **Truck tracking** (residents and staff) and **Live tracking** (admin), a **blue line** shows the route the collecting truck has taken today, from the moment the driver started the pickup (until it is completed), together with the numbered stops and the live truck.
- Residents also have the full **Driver tracks** page (menu): date picker, driver filter, summary cards, map with **S** / **E** markers and a table. It lists only the truck(s) that collected in their own barangay, shows the pickup (time, waste type, status) instead of attendance, and has no phone numbers or usernames.
- Residents only see the truck that is collecting in their own barangay, and only the part of the route recorded during that pickup. A driver's movements outside a pickup (before starting, after completing, or while off duty) are never shown to residents; the full-day *Driver tracks* page stays admin and staff only.

## Driver tracks (admin and staff)
- **Driver tracks** (menu, admin + municipal staff + barangay staff) draws the **route of every driver** for a chosen day on the Sogod map: one colour per driver, **S** = start, **E** = latest point, 🚛 = online now, hover any dot for the time and speed.
- Shows per driver: truck, attendance (time in – time out), distance travelled, number of GPS points and online status; totals on top. Click a driver to zoom to their track, click again to hide / show it. Pick an earlier date to look back; today refreshes every 10 s.
- Tracks are recorded while a driver is **timed in** and location is on (every ≥ 10 s and ≥ 5 m of movement, or once a minute while parked) in the new `driver_track` table (created automatically; points older than 60 days are deleted automatically).
- Only drivers' tracks are recorded; municipal and barangay staff positions are never tracked.

## Driver location (GPS) is required
- When a driver opens **My route**, the page is locked behind a *Turn on location* screen until the browser shares a GPS position. If location is turned off later, it locks again.
- The driver's position is sent every few seconds (and as a heartbeat when parked). The map follows the driver; admin and municipal staff see every driver who is **online** (position within the last 90 s) on their maps, residents see only the truck that is collecting in their barangay.
- **Start pickup** is refused unless a fresh GPS position was received.
- Browsers only allow GPS on **HTTPS** or on `localhost`. On a phone using `http://192.168.x.x/...` location will be blocked; use HTTPS (e.g. a tunnel such as ngrok / Cloudflare Tunnel, or a real certificate).

## Sogod map (Leaflet)
All maps are cropped to **Sogod, Southern Leyte** and use the 45 real barangays (PSA PSGC):
- `maxBounds` + `maxBoundsViscosity: 1`: the map cannot be dragged out of Sogod; the minimum zoom is computed from the bounds.
- the tile layer's `bounds` option: map tiles are only downloaded for Sogod.
- an inverse "mask" polygon hides everything outside the municipal border.
- barangay polygons (`app/assets/sogod.json`) are clickable; picking a barangay **highlights it and auto-zooms** to it (admin dashboard, live tracking, areas, drivers page, resident settings, driver map).
- The 45 barangays are added to the *Areas* list automatically on first run. The old demo areas *Poblacion* / *Candayuman* are removed only if nothing uses them.

Boundary data: PSGC 2026-3q via [faeldon/philippines-json-maps](https://github.com/faeldon/philippines-json-maps) (MIT), the "medres" simplified version. The shapes are **coarse** (about 8 corners per barangay), good for highlighting and zooming but not survey-accurate. For finer borders replace `app/assets/sogod.json` (same structure: `bounds`, `outline`, `barangays[{name,lat,lng,ring}]`).

## Activity logs (Admin)
*Admin → Activity logs* lists who did what and when: sign-ins (and failed ones), logouts, registrations, account create / delete / role / area changes, area, truck, schedule and resident changes, municipal-staff edits and announcements, pickups started / collected / completed and "driver location turned on". Filter by role, action, date or text, and export to CSV. Lines are read-only. Stored in the `activity_logs` table.

## What each role does
| Role | Pages |
|---|---|
| **Admin** | Dashboard (live map of all online drivers) · 📍 Live tracking (pick a barangay, map zooms) · 📅 Schedule · 👥 Residents · ✉ Outbox · Trucks · 🗺 Areas (Sogod map) · 🕘 Attendance (drivers + staff) · 📡 Live drivers · 🛰 Driver tracks · 👤 Users (admins / municipal staff / barangay staff / drivers / residents in separate lists) · 🧾 Activity logs |
| **Municipal staff / Barangay staff** | 🏛 My area: add / edit / remove collection points (click the map, no coordinates to type), **add / edit / remove pickup schedules**, send announcements · 🚛 Drivers: create drivers, assign free trucks, see who is online · 📍 Truck tracking · 📡 Live drivers (everyone on one map) · 🛰 Driver tracks (every driver's route) · 🕘 My attendance (Time in / Time out) |
| **Driver** | 🚛 My route: **Time in / Time out (attendance)** · 🕘 My attendance (full record); location must be on; map follows you; start a pickup, stops are collected automatically within 40 m (or tap **Collected**), mark the pickup completed |
| **Resident** | 📍 Truck tracking · 📅 My schedule + choose **my barangay and stop** (map zooms) · 🔔 Notifications |

## Notifications (in the app and by email)
Residents with email updates on also get these by email; every message is also saved under **Notifications** and in the admin **Outbox**.
- Truck is on the way (route started) · **Arriving soon** (their stop is 1–2 stops away) · **Garbage collected at their stop** · Collection completed
- Pickup reminders (admin button on the Schedule tab) · Welcome message for residents added by the admin
- Every change municipal staff make (new/moved/removed collection point, schedule change, announcement), with before / after.

## Email (Gmail)
Edit `app/config.php`: `SMTP_USER` (your Gmail), `SMTP_PASS` (a Gmail **App Password**; needs 2-Step Verification). Leave `SMTP_USER` empty to use PHP `mail()`.
Without a working mail server the Outbox shows messages as *failed*, but in-app notifications still work.
Optional daily reminders: schedule `app/cron/send_reminders.php?key=<CRON_KEY>` (change `CRON_KEY` in `app/config.php`).

## Files
```
login.php register.php logout.php dashboard.php db.php password_rules.php seed_admin.php   edp (login/register system)
.htaccess                         sends dashboard.php to the app
database.sql                      all tables (optional: app/includes/schema.php creates/repairs them automatically)
app/config.php                    app name, SMTP, cron key
app/includes/                     functions, activity (log_activity), attendance (Time in/out), route (stop tracking), schema, header/footer, route_panel
app/assets/                       style.css, app.js (Sogod map, live panels), sogod.json (barangay boundaries)
app/attendance.php app/tracks.php app/drivers_live.php  My attendance (driver + staff) · Driver tracks · Live drivers (admin + staff)
app/admin/ driver/ resident/ official/   role pages (admin/logs.php, admin/attendance.php, official/drivers.php are new)
app/api/                          locations, route, tracks, live, live_residents, update_location (driver GPS)
app/tracking.php                  truck tracking for residents and municipal staff
app/cron/send_reminders.php       daily reminder job
```
Edp files changed on request: `register.php` (Resident / Municipal staff / Barangay staff / Driver, no Admin, full name + phone, barangay for barangay staff), `login.php` and `logout.php` (activity log only).
Unchanged: `db.php`, `password_rules.php`, `seed_admin.php`, `dashboard.php`.
