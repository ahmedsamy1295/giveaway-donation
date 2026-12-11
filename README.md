# GiveHope – Giveaway & Donation Website

PHP 8 + MySQL (PDO) + Bootstrap 5 + custom CSS/JS. Runs on XAMPP.

## Run on XAMPP (5 steps)
1. Unzip and copy the folder `giveaway-donation` into `C:\xampp\htdocs\`
2. Open **XAMPP Control Panel** → start **Apache** and **MySQL**
3. Open `http://localhost/phpmyadmin` → **Import** tab → choose `database/giveaway_donation.sql` → **Go**
   (the file creates the database `giveaway_donation` automatically)
4. Open **http://localhost/giveaway-donation/**
5. Log in with the accounts below

Database settings are in `includes/config.php` (default XAMPP: user `root`, empty password).

## Test accounts
| Role  | Email                  | Password   |
|-------|------------------------|------------|
| Admin | admin@giveaway.test    | Admin@123  |
| User  | user@giveaway.test     | User@123   |
| User  | omar@giveaway.test / laila@giveaway.test | User@123 |

Change the admin password after the first login (Dashboard → Change password) if you ever deploy this.

## Folder structure
```
giveaway-donation/
├── index.php, campaigns.php, campaign.php, giveaways.php, giveaway.php
├── about.php, contact.php, login.php, register.php, logout.php
├── donate.php, join_giveaway.php, dashboard.php
├── admin/            index, users, campaigns, donations, giveaways, entries, messages
├── includes/         config, db (PDO), functions (auth/CSRF/flash), header/footer, cards, admin layout
├── assets/css/style.css, assets/js/main.js
└── database/giveaway_donation.sql
```

## Important notes
- **Donations are DEMO only.** No payment gateway exists and no money moves; the UI says so.
  In `includes/config.php`: `DONATION_AUTO_CONFIRM = true` confirms instantly;
  set it to `false` for a manual workflow (donations stay *pending* until an admin confirms them).
- **Giveaway draw:** after the deadline, the admin clicks *Draw winner*. The winner is picked with PHP `random_int()` inside a DB transaction (only once), and the draw record (time, admin, position/total) is stored and shown.
- One entry per user per giveaway is enforced by a UNIQUE key in the database.
- Images use `picsum.photos` and Bootstrap/fonts load from CDNs, so an internet connection is needed for them.

## Security
PDO prepared statements, `password_hash`/`password_verify`, session regeneration on login, CSRF tokens on every POST form, output escaping, role checks on every admin page, server-side validation in addition to the JavaScript validation.

## Troubleshooting
- *"Database connection failed"* → MySQL not started, SQL not imported, or wrong credentials in `config.php`.
- *Port 80 busy* → change Apache's port in XAMPP and use `http://localhost:PORT/giveaway-donation/`.
- Sample giveaway deadlines are set relative to the import time; re-import the SQL to refresh them.
