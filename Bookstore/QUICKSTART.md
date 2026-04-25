# QUICKSTART GUIDE - Bookstore Application

## 🚀 Get Started in 3 Steps

### Step 1: Import Database
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create new database: `bookstore`
3. Import file: `database.sql`
4. Done! ✓

### Step 2: Access the Application
- **Customer Home**: http://localhost/Bookstore/User/home.php
- **Customer Login**: http://localhost/Bookstore/Auth/login.php
- **Admin Dashboard**: http://localhost/Bookstore/Admin/dashboard.php

### Step 3: Login & Explore

#### For Admin:
```
Email: admin@bookstore.com
Password: admin123
```

#### For Customers:
- Click "Register" to create new account
- Login and start shopping!

---

## 📱 What You Can Do

### As a Customer
- Browse books with search
- View book details
- Add books to cart
- Checkout with shipping info
- Track your orders
- Manage profile

### As Admin
- View dashboard stats
- Add/Edit/Delete books
- Manage inventory
- View & update orders
- Manage users
- Track revenue

---

## 🔧 File Locations

| Feature | File |
|---------|------|
| Login | `/Auth/login.php` |
| Register | `/Auth/register.php` |
| Home | `/User/home.php` |
| Cart | `/User/cart.php` |
| Checkout | `/User/checkout.php` |
| Admin Panel | `/Admin/dashboard.php` |
| DB Config | `/Config/db.php` |

---

## 💾 Database Location
All database tables are automatically created when you import `database.sql`

---

## ⚠️ Important Notes

1. **First Time Setup**: Must import database.sql before using app
2. **Browser**: Works on all modern browsers (Chrome, Firefox, Safari, Edge)
3. **Local Only**: Currently configured for localhost
4. **Admin Access**: Change default admin password in production
5. **Sessions**: Ensure PHP sessions are enabled

---

## 🆘 Troubleshooting

### Pages not loading?
- Check MySQL is running
- Verify database.sql was imported
- Check file paths are correct

### Can't login?
- Use exact credentials from above
- Ensure you imported database.sql
- Check browser cookies are enabled

### Cart not working?
- Clear browser cookies
- Check PHP sessions are enabled
- Try different browser

---

## 📚 Learn More

See `README.md` for:
- Complete feature list
- Database schema details
- Configuration options
- Production deployment guide
- Common issues & solutions

---

## Success! 🎉
Your bookstore is ready to use. Happy selling!
