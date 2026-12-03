# 🚐 Van Manager

A full-stack web app to run a small hire-van business in Trincomalee, Sri Lanka. It has a **public customer page** for bookings and a **private owner dashboard** for trips, fuel, expenses and profit.

**Live demo:** https://vanmanager-trinco.infinityfreeapp.com/

![Van](photos/1-van-front.jpg)

## Features

**Customer page (public)**
- Van details, photo gallery and services
- Fare calculator with map, GPS location and route distance
- "Find my best plan" trip helper that prices every option and shows the cheapest first
- Book on WhatsApp / booking request form (rate-limited, duplicate check)
- English, Tamil and Sinhala

**Owner app (login)**
- Trips: normal hire, PickMe and family use (km, amount, commission, paid status)
- Bookings: upcoming trips and website requests
- Fuel (auto litres) and expense tracking by category
- Profit / loss dashboard, monthly reports and charts, CSV export
- Service, oil change, insurance and lease reminders
- JSON backup and restore
- Installable on the phone (PWA)

## Tech stack
PHP 8 · MySQL · Vanilla JavaScript · HTML/CSS · Apache (`.htaccess`) · Hosted on InfinityFree

## Security
- Passwords hashed with bcrypt (`password_hash`)
- PDO prepared statements everywhere (no SQL injection)
- CSRF token on every change, HttpOnly session cookies
- Login lock after 5 wrong passwords
- Owner-only JavaScript served only after login; config, SQL and private folders blocked by `.htaccess`

## Run locally (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\van-manager`
2. Copy `config.example.php` to `config.php`
3. Start Apache + MySQL, open `http://localhost/van-manager/`
4. The setup page creates the database and owner account

Detailed setup in Tamil-English: [SETUP-TAMIL.md](SETUP-TAMIL.md)

## Author
**Nithusan** — [github.com/nnithusan](https://github.com/nnithusan)
