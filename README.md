# Digital School Tuckshop System

Local PHP/MySQL web application for school tuckshop wallet funding, pre-orders, direct sales, stock tracking, and reports.

## Requirements

- XAMPP, WAMP, Laragon, or PHP built-in server
- MySQL or MariaDB
- PHP 8 recommended

## Installation

1. Copy the `digital-tuckshop` folder into your web server document root, for example `htdocs` in XAMPP.
2. Open phpMyAdmin and import `database/tuckshop.sql`.
3. Check `config/database.php` and update the database username/password if needed.
4. Open `http://localhost/digital-tuckshop/`.

## Seed Accounts

All seed accounts use the password:

```text
password
```

- Super Admin: `superadmin@school.test`
- Admin: `admin@school.test`
- Parent: `parent@school.test`
- Student: `student@school.test`
- Tuckshop Staff: `cashier@school.test`

## Testing Guide

1. Login as Parent and submit a wallet funding request for the linked student.
2. Login as Admin or Super Admin and approve the funding request.
3. Login as Parent and place an order for available items.
4. Login as Cashier and collect the order using `STD-001`, `CARD-001`, or the seed PIN `password`.
5. Login as Cashier and make a direct sale from the POS page.
6. Check Reports for sales totals, popular items, low stock, funding history, and wallet transactions.

## Notes

- The system does not use an online payment gateway. Funding is manual and must be approved by Admin or Super Admin.
- The app is designed for localhost or a school local network.
- Passwords are hashed with `password_hash()` and checked with `password_verify()`.
- PDO prepared statements are used for database access.
