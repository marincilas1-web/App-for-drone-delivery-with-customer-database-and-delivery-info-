# Drone Delivery Web App

A PHP/MySQL web application for managing drone deliveries with user roles (customer, moderator, admin), database of users, deliveries, and drones.

## Features
- User roles and authentication
- Create, list, filter and complete deliveries
- Moderator panel: assign drones, manage drone list
- Admin panel: manage users, drone types, and pricing
- Database schema for users, deliveries, drones and drone types

## How to Run
- Run on a web server with PHP + MySQL (e.g. XAMPP, Laragon, or hosting with PHP/MySQL).
- Import the database schema from the `sql/` folder (if you have one).
- Update `includes/db.php` with your database credentials.

## Structure
- `index.php` – Top 5 drones
- `dronovi.php` – List all drones
- `login.php`, `nova_dostava.php`, `moje_dostave.php`, `moderator.php`, `admin.php` – User flows
- `css/` – Styling
- `includes/` – Config, auth, header/footer
- `slike/` – Images