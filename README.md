# PilaDrive 🚐

> **Southern-Bound PUJ Dispatch and Queue Management System**  
> Developed for Robinsons Terminal © 2026

PilaDrive is a web-based queue and dispatch management system for public utility jeepneys (PUJ) operating out of Robinsons Terminal. It streamlines driver queuing, dispatcher operations, passenger information, and admin oversight — all in one platform.

---

## 📁 Project Structure

```
SIA_SYSTEM/
├── Landing/                  # Entry point / role selection page
│   └── landing.php
├── Admin_Side/               # Super Admin dashboard
│   ├── admin_dashboard.php
│   └── admin_dashboard - Copy.php
├── Dispatch_Side/            # Dispatcher portal
│   ├── dispatch_logIn.php
│   ├── dispatch_signUp.php
│   ├── dispatch_dashboard.php
│   ├── driverdb.php
│   └── test_sms.php
├── Driver_Side/              # Driver portal (PWA-ready)
│   ├── Log_in.php
│   ├── sign_up.php
│   ├── driver_dashboard.php
│   ├── dalipe_qr.php
│   ├── waiting_hub_qr.php
│   ├── fetch_status.php
│   ├── driverdb.php
│   ├── manifest.json
│   ├── sw.js
│   └── alarm.mp3
└── Passenger_Side/           # Public passenger view
    ├── passenger.php
    ├── passenger_queue.php
    └── driverdb.php
```

---

## 🚦 Supported Routes

| Route | Slots | Fare (Regular / Discounted) |
|---|---|---|
| San Jose → Guinsang-an | 4 | ₱30.00 / ₱25.00 |
| San Jose → Dao | 3 | ₱60.00 / ₱50.00 |
| San Jose → Anini-y | 1 | ₱90.00 / ₱75.00 |
| San Jose → Lindero | 2 | TBA / TBA |

---

## 👤 User Roles

### 🧑‍✈️ Dispatcher
- Logs in via [`Dispatch_Side/dispatch_logIn.php`](Dispatch_Side/dispatch_logIn.php)
- Manages jeepney slots for their assigned route
- Calls the next driver in the queue
- Sends **SMS notifications** (via PhilSMS API) to drivers when their slot is ready
- Supports two dispatcher types:
  - **Rob** — manages Robinsons Terminal slots
  - **Direct** — manages Dalipe Terminal slots

### 🚗 Driver
- Registers and logs in via [`Driver_Side/Log_in.php`](Driver_Side/Log_in.php)
- Checks queue position and terminal status in real time
- Scans QR codes at Dalipe Hub and Robinsons Terminal to advance queue state
- Receives audio alarm alerts when called to bay
- Dashboard is a **Progressive Web App (PWA)** — installable on mobile

### 👑 Super Admin
- Accesses [`Admin_Side/admin_dashboard.php`](Admin_Side/admin_dashboard.php) (no login guard — secure via server)
- Full system oversight across all tabs:
  - **Live Queues** — real-time view of all active queue entries
  - **Manage Drivers** — add, edit, delete, and bulk-assign route types
  - **Manage Dispatchers** — add, edit, and delete dispatcher accounts
  - **Left Items & Inquiry** — manage lost-and-found reports from passengers
  - **Daily Reports** — printable trip logs and driver dispatch summaries by date
  - **Settings & QR** — configure per-route cooldown timers and generate QR codes for Dalipe and Robinsons Terminal check-in points

### 🧍 Passenger
- Accesses [`Passenger_Side/passenger.php`](Passenger_Side/passenger.php) with a `?route=` query parameter
- Views real-time queue count and next jeepney info for their route
- Views estimated fares (regular and discounted)
- Submits **lost item / left item inquiries** directly from the page

---

## ⚙️ Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP (procedural) |
| Database | MySQL via `mysqli` |
| Frontend | HTML5 + Tailwind CSS (CDN) |
| Fonts | Google Fonts — Poppins |
| QR Code | qrcodejs (CDN) |
| SMS | PhilSMS API v3 |
| PWA | `manifest.json` + `sw.js` (Service Worker) |
| Server | Apache (XAMPP) |

---

## 🗄️ Database

- **Database name:** `sia102`
- **Host:** `localhost`
- **User:** `root` (default XAMPP credentials — change for production)

### Key Tables

| Table | Description |
|---|---|
| `driver` | Registered drivers (jeepID, plateNo, driver name, route, route_type, contactNo, password) |
| `dispatcher` | Dispatcher accounts (dispatcherID, full_name, username, assigned_route, type, password) |
| `queue` | Queue lifecycle records (status, rob_slot, timestamps, hub/dispatch timers) |
| `lost_and_found` | Passenger-submitted lost item reports |
| `current_qr` | Stores active QR code content for Terminal (id=0) and Hub (id=1) |
| `route_settings` | Per-route cooldown timer configuration (minutes) |

---

## 🚀 Setup & Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (or any Apache + PHP + MySQL stack)
- PHP 7.4+
- Internet connection (Tailwind CSS and fonts are loaded from CDN)

### Steps

1. **Clone or copy** this project into your XAMPP `htdocs` folder:
   ```
   C:\xampp\htdocs\SIA_SYSTEM\
   ```

2. **Start Apache and MySQL** in XAMPP Control Panel.

3. **Create the database** in phpMyAdmin:
   - Create a database named `sia102`
   - Import your SQL schema (tables: `driver`, `dispatcher`, `queue`, `lost_and_found`, `current_qr`, `route_settings`)

4. **Verify DB credentials** in [`Driver_Side/driverdb.php`](Driver_Side/driverdb.php):
   ```php
   $servername = "localhost";
   $db_username = "root";
   $db_password = "";
   $database    = "sia102";
   ```

5. **Open the app** in your browser:
   ```
   http://localhost/SIA_SYSTEM/Landing/landing.php
   ```

---

## 📲 Queue Lifecycle (Driver Flow)

```
[Dalipe Terminal] --QR Scan--> Waiting/Queued
       ↓ Dispatcher calls
    Called (SMS sent)
       ↓ Driver arrives at Rob
    In Rob (dispatch timer starts for timed routes)
       ↓ Dispatcher dispatches
    Dispatched
       ↓ Driver finishes route / arrives at hub
    Finished → Hub Cooldown (In Hub)
       ↓ Cooldown expires
    Completed → Ready for next trip
```

---

## 📡 SMS Integration

Dispatcher dashboards use the **PhilSMS API v3** to notify drivers when their slot is ready. The message includes the driver's name, plate number, and assigned slot number.

> To configure the API token, update the `$api_token` value in [`Dispatch_Side/dispatch_dashboard.php`](Dispatch_Side/dispatch_dashboard.php).

---

## 📄 License

This project was developed for academic and operational use at Robinsons Terminal. All rights reserved © 2026.
