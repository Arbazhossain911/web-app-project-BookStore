# Bookstore Application - Setup & Usage Guide

## Overview
A complete, modern e-commerce bookstore application built with PHP, MySQL, and Bootstrap 5. Features user authentication, shopping cart, checkout, and a comprehensive admin panel.

## System Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with .htaccess support (optional)
- XAMPP recommended for local development

## Database Setup

### Option 1: Using phpMyAdmin
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `bookstore`
3. Import the SQL script from `database.sql`:
   - Click on your `bookstore` database
   - Go to "Import" tab
   - Select `database.sql` file
   - Click "Go"

### Option 2: Using Command Line
```bash
mysql -u root -p
CREATE DATABASE bookstore;
USE bookstore;
SOURCE /path/to/database.sql;
```

## File Structure
```
Bookstore/
├── Admin/              # Admin panel pages
│   ├── dashboard.php
│   ├── manage_books.php
│   ├── manage_orders.php
│   ├── manage_users.php
│   ├── add_book.php
│   └── edit_book.php
├── Auth/               # Authentication pages
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── User/               # Customer pages
│   ├── home.php
│   ├── book.php
│   ├── cart.php
│   ├── add_to_cart.php
│   ├── checkout.php
│   ├── order_success.php
│   ├── my_orders.php
│   ├── order_details.php
│   └── profile.php
├── Config/
│   └── db.php         # Database configuration
├── Includes/
│   ├── headers.php    # Header template with navbar
│   └── footer.php     # Footer template
├── JAVASCRIPT/
│   └── assets.js      # JavaScript utilities
└── database.sql       # Database schema

```

## Access Links

### For Customers
- Home: `http://localhost/Bookstore`
- Register: `http://localhost/Bookstore/Auth/register.php`
- Login: `http://localhost/Bookstore/Auth/login.php`

### For Admin
- Dashboard: `http://localhost/Bookstore/Admin/dashboard.php`
- Manage Books: `http://localhost/Bookstore/Admin/manage_books.php`
- Manage Orders: `http://localhost/Bookstore/Admin/manage_orders.php`
- Manage Users: `http://localhost/Bookstore/Admin/manage_users.php`

## Demo Credentials

### Default Admin Account (Pre-loaded in Database)
- **Email**: admin@bookstore.com
- **Password**: admin123

## Features

### Customer Features
✓ User Registration & Login
✓ Browse Books with Search & Filter
✓ View Book Details
✓ Add Books to Shopping Cart
✓ Update Cart Quantities
✓ Checkout Process
✓ Order History
✓ View Order Details
✓ User Profile Management

### Admin Features
✓ Dashboard with Statistics
✓ Add, Edit, Delete Books
✓ Manage Book Inventory
✓ View & Update Order Status
✓ View Customer Orders
✓ Manage Users
✓ Track Revenue

### Security Features
✓ Password Hashing (PASSWORD_DEFAULT)
✓ Prepared Statements (SQL Injection Prevention)
✓ Input Validation & Sanitization
✓ Session Management
✓ CSRF Protection Ready
✓ Role-based Access Control

## Database Tables

### users
- id, name, email, password, role, created_at

### books
- id, title, author, description, price, quantity_in_stock, image_url, created_at, updated_at

### carts
- id, user_id, created_at

### cart_items
- id, cart_id, book_id, quantity

### orders
- id, user_id, total, status, created_at, updated_at

### order_items
- id, order_id, book_id, quantity, price

## Order Statuses
- **pending**: Order placed, awaiting processing
- **processing**: Order is being prepared
- **completed**: Order shipped/delivered
- **cancelled**: Order cancelled

## Configuration

Edit `Config/db.php` to modify database settings:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bookstore');
```

## Common Issues & Solutions

### Database Connection Failed
- Ensure MySQL is running
- Check database name is `bookstore`
- Verify username/password in `Config/db.php`

### Cannot Login
- Check password is correct
- Ensure user exists in database
- Check database has user records

### Cart Not Persisting
- Clear browser cookies
- Ensure sessions are enabled in PHP
- Check `session_start()` is called in files

### Images Not Loading
- Use valid image URLs
- Check image URL format in book edit
- Use HTTPS URLs if available

## Customization

### Change Site Name
Edit `Config/db.php`:
```php
define('SITE_NAME', 'Your Store Name');
```

### Modify Taxes & Shipping
Edit `USER/checkout.php`:
```php
$tax = $subtotal * 0.1;        // Change tax percentage
$shipping = $subtotal > 50 ? 0 : 5; // Change shipping logic
```

### Add More Payment Methods
Edit `USER/checkout.php` payment method section

## Best Practices

1. **Regular Backups**: Export database regularly
2. **User Passwords**: Encourage strong passwords
3. **SSL/HTTPS**: Use HTTPS in production
4. **Error Logging**: Monitor error logs
5. **Updates**: Keep PHP and MySQL updated
6. **Admin Access**: Change default admin password immediately

## Support & Troubleshooting

### Enable Debug Mode
Edit `Config/db.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Check Error Logs
Look in `logs/error.log` for detailed error information

### Database Queries Not Working
- Check MySQL is running
- Verify prepared statements syntax
- Test with phpMyAdmin

## Production Deployment

Before going live:
1. ✓ Disable `display_errors`
2. ✓ Set `error_log` to secure location
3. ✓ Use HTTPS/SSL certificates
4. ✓ Change default admin password
5. ✓ Set strong database password
6. ✓ Back up database regularly
7. ✓ Test all checkout flows
8. ✓ Configure email notifications (optional)

## License
This project is provided as-is for educational and commercial use.

## Version
Version: 1.0.0
Last Updated: April 2026
