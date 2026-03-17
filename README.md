# Essence PHP Application

A complete PHP conversion of the Essence Django e-commerce application for luxury perfumes.

## Features

- **User Authentication**: Login, signup, JWT-like tokens, password reset
- **Product Management**: Categories, products with various attributes (perfumes, etc.)
- **Shopping Cart**: Add, update, remove items
- **Order Management**: Create orders, order history, order details
- **Payment Methods**: EFT (bank transfer) and BobPay payment options
- **Proof of Payment**: Upload and manage payment proofs
- **Admin Dashboard**: User/product/order management, developer payments
- **Email Notifications**: Order confirmations, password resets, payment confirmations
- **CORS Support**: Ready for frontend integration

## Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache with mod_rewrite (or Nginx)
- Composer (optional, for dependencies)

## Installation Steps

### Step 1: Set up the database

1. Start your MySQL/MariaDB server
2. Create the database and import the schema:

```bash
mysql -u root -p < database/schema.sql
```

Or manually:
```sql
CREATE DATABASE essence_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then import the schema file through phpMyAdmin or MySQL command line.

### Step 2: Configure environment

1. Copy the example environment file:
```bash
cp .env.example .env
```

2. Edit `.env` and update the settings:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=essence_db
DB_USER=root
DB_PASS=your_password

APP_URL=http://localhost:8000
APP_DEBUG=true

# Email settings (optional but recommended)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
```

### Step 3: Set up file permissions

Make sure the `uploads` directory is writable:

**Windows:**
```cmd
icacls uploads /grant Users:(OI)(CI)F /T
```

**Linux/Mac:**
```bash
chmod -R 755 uploads
chown -R www-data:www-data uploads
```

### Step 4: Run the application

#### Option A: Using PHP Built-in Server (Development)

```bash
cd public
php -S localhost:8000
```

#### Option B: Using Apache

1. Point your web server's document root to the `public` directory
2. Ensure mod_rewrite is enabled
3. Access via http://localhost

#### Option C: Using XAMPP/WAMP

1. Copy the `essence_php` folder to your htdocs/www directory
2. Update the `.env` file with your database credentials
3. Access via http://localhost/essence_php/public

### Step 5: Test the installation

Visit http://localhost:8000 and verify the application loads.

Default admin credentials:
- **Username**: admin
- **Password**: admin123

## API Endpoints

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | /api/auth/token | Login |
| POST | /api/auth/signup | Register new user |
| POST | /api/auth/logout | Logout |
| GET | /api/auth/me | Get current user |
| POST | /api/auth/token/refresh | Refresh token |
| POST | /api/auth/password/reset | Request password reset |
| POST | /api/auth/password/reset/confirm | Reset password |

### Products
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/products | Get all products |
| GET | /api/products/{id} | Get single product |
| GET | /api/categories | Get all categories |
| GET | /api/categories/{id}/products | Get products by category |

### Cart (Requires Authentication)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/cart | Get user's cart |
| POST | /api/cart/add | Add item to cart |
| PUT | /api/cart/{id}/update | Update cart item |
| POST | /api/cart/{id}/delete | Remove from cart |

### Orders (Requires Authentication)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/orders | Get user's orders |
| GET | /api/orders/{id} | Get order details |
| POST | /api/orders/create | Create new order |

### Admin (Requires Staff Access)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/admin/dashboard | Dashboard stats |
| GET | /api/admin/users | Manage users |
| POST | /api/admin/users/{id}/toggle | Toggle user status |
| GET | /api/admin/products | Manage products |
| POST | /api/admin/products | Create product |
| POST | /api/admin/products/{id} | Update product |
| DELETE | /api/admin/products/{id} | Delete product |
| GET | /api/admin/orders | Manage orders |
| POST | /api/admin/orders/{id}/update | Update order status |

## Project Structure

```
essence_php/
├── config/
│   └── config.php          # Application configuration
├── database/
│   └── schema.sql          # Database schema
├── public/
│   ├── index.php           # Main entry point (router)
│   └── .htaccess           # Apache configuration
├── src/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── ProductController.php
│   │   ├── CartController.php
│   │   ├── OrderController.php
│   │   └── AdminController.php
│   ├── Models/
│   │   ├── BaseModel.php
│   │   ├── User.php
│   │   ├── Product.php
│   │   ├── Category.php
│   │   ├── CartItem.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   ├── ContactInfo.php
│   │   ├── BankingDetails.php
│   │   ├── ProofOfPayment.php
│   │   └── DeveloperPayment.php
│   ├── Middleware/         # (Future use)
│   └── Helpers/
│       ├── Database.php    # Database connection
│       ├── Auth.php        # Authentication helpers
│       └── Email.php       # Email helpers
├── templates/
│   ├── auth/               # Authentication templates
│   ├── admin/              # Admin templates
│   └── emails/             # Email templates
├── assets/
│   ├── css/                # Stylesheets
│   └── js/                 # JavaScript files
├── uploads/
│   ├── product_images/     # Product images
│   └── proof_of_payment/   # Payment proofs
├── .env                    # Environment variables (create from .env.example)
└── README.md               # This file
```

## Database Tables

- `users` - User accounts
- `password_reset_tokens` - Password reset tokens
- `categories` - Product categories
- `products` - Products/Perfumes
- `cart_items` - Shopping cart items
- `orders` - Customer orders
- `order_items` - Order line items
- `contact_info` - Store contact information
- `banking_details` - Bank account details for EFT
- `proof_of_payments` - Uploaded payment proofs
- `developer_payments` - Developer commission payments
- `auth_tokens` - JWT-like authentication tokens

## Security Notes

1. **Change the default admin password** immediately after installation
2. **Update TOKEN_SECRET** in `.env` for production
3. **Disable APP_DEBUG** in production
4. **Use HTTPS** in production
5. **Set proper file permissions** on uploads directory
6. **Keep .env file secure** and never commit it to version control

## Troubleshooting

### Database connection error
- Check your `.env` file credentials
- Ensure MySQL/MariaDB is running
- Verify the database exists

### 404 errors on routes
- Ensure mod_rewrite is enabled (Apache)
- Check .htaccess is being read (AllowOverride All)
- Verify document root points to `public` folder

### File upload errors
- Check uploads directory permissions
- Verify MAX_UPLOAD_SIZE in config
- Check PHP upload_max_filesize and post_max_size

### Email not sending
- Verify SMTP credentials in `.env`
- Check if your hosting allows SMTP connections
- For Gmail, use an App Password, not your regular password

## Comparison with Django Version

| Feature | Django | PHP |
|---------|--------|-----|
| Framework | Django 5.1 | Plain PHP (MVC pattern) |
| Database | PostgreSQL | MySQL/MariaDB |
| ORM | Django ORM | Custom PDO-based |
| Authentication | Django Auth + JWT | Custom session + tokens |
| Templates | Django Templates | PHP Templates |
| Routing | Django URLs | Custom Router |
| Admin Panel | Django Admin | Custom Admin API |

## License

This is a conversion of the original Essence Django application.

## Support

For issues or questions, please contact the developer.
