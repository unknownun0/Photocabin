# The Photo Cabin - Installation Guide

Complete photography studio booking marketplace built with CodeIgniter 3.

## Requirements

- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- Apache with mod_rewrite enabled
- HeidiSQL (recommended for DB management)
- XAMPP/WAMP/LAMP stack

## Quick Installation

### 1. Place Files
Extract the project to your web root:
- XAMPP: `C:\xampp\htdocs\Photocabin`
- Or any web server document root

### 2. Database Setup (Using HeidiSQL)

**Option A - One-click import:**
1. Open HeidiSQL
2. Connect to your MySQL server (localhost/root/blank password)
3. File > Run SQL File > Select `database/studiolib_heidi.sql`
4. This creates the database, tables, and seed data

**Option B - Manual:**
1. Open HeidiSQL, create a new database named `thephotocabin`
2. File > Run SQL File > Select `database/schema.sql`
3. File > Run SQL File > Select `database/seed.sql`

### 3. Configure Database
Edit `application/config/database.php`:
```php
'hostname' => 'localhost',
'username' => 'root',
'password' => '',
'database' => 'thephotocabin',
```

### 4. Configure Base URL
Edit `application/config/config.php`:
```php
$config['base_url'] = 'http://localhost/Photocabin/';
```

### 5. Set File Permissions
Make these folders writable:
- `application/cache`
- `application/logs`
- `assets/images/profiles`
- `assets/images/studios`

### 6. Enable mod_rewrite (Apache)
Ensure `mod_rewrite` is enabled in `httpd.conf`:
```
LoadModule rewrite_module modules/mod_rewrite.so
```

### 7. Run the Application
Open your browser and navigate to:
```
http://localhost/Photocabin/
```
Note: URLs use the format `http://localhost/Photocabin/index.php/controller/method`

## Demo Credentials

| Role       | Email                  | Password    |
|------------|------------------------|-------------|
| Admin      | admin@thephotocabin.com    | admin123    |
| Owner      | sarah@thephotocabin.com    | owner123    |
| Customer   | alice@email.com        | customer123 |

## Folder Structure

```
Photocabin/
├── application/
│   ├── config/          # Configuration files
│   ├── controllers/     # MVC Controllers
│   ├── helpers/         # Custom helpers
│   ├── models/          # Database models
│   └── views/           # View templates
├── assets/
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript
│   └── images/          # Uploaded images
├── database/
│   ├── schema.sql       # Database schema only
│   ├── seed.sql         # Sample data
│   └── studiolib_heidi.sql  # Full import file
├── system/              # CodeIgniter 3 system
├── index.php            # Front controller
└── .htaccess            # URL rewriting
```

## Features Overview

### Public
- Home page with hero, search, featured studios
- Studio listing with filters, sorting, pagination
- Studio details with gallery, amenities, reviews
- Availability calendar (FullCalendar.js)

### Customer Dashboard
- Booking overview with stats cards
- Booking management (view, cancel)
- Booking calendar (monthly/weekly/daily)
- Messaging system
- Profile management

### Owner Dashboard
- Studio CRUD with image gallery
- Booking management (approve/reject/complete)
- Revenue analytics (daily/monthly/yearly)
- Availability management

### Admin Dashboard
- User management (activate/deactivate/delete)
- Studio approval workflow
- Booking & payment oversight
- Review moderation
- Analytics reports

## Tech Stack

- **Framework:** CodeIgniter 3
- **Database:** MySQL (HeidiSQL)
- **Frontend:** Bootstrap 5, jQuery
- **Icons:** Font Awesome 6
- **Calendar:** FullCalendar.js 6
- **Auth:** Session-based
- **AJAX:** Booking, messaging, status updates

## Login Credentials Used in Seed Data

### Admin
- admin@thephotocabin.com / admin123

### Studio Owners
- sarah@thephotocabin.com / owner123
- michael@thephotocabin.com / owner123
- emily@thephotocabin.com / owner123
- james@thephotocabin.com / owner123

### Customers
- alice@email.com / customer123
- bob@email.com / customer123
- carol@email.com / customer123
- david@email.com / customer123
