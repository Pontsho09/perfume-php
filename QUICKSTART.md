# Quick Start Guide - Essence PHP Application

## Running the Application (5 minutes)

### Prerequisites Check
- [ ] PHP installed? Run: `php -v`
- [ ] MySQL installed? Run: `mysql --version`
- [ ] Apache/mod_rewrite OR PHP built-in server available

### Step 1: Database Setup (2 minutes)

**Option A: Using MySQL Command Line**
```bash
# Login to MySQL
mysql -u root -p

# Create database and import schema
source database/schema.sql
exit
```

**Option B: Using phpMyAdmin**
1. Open phpMyAdmin
2. Create new database: `essence_db`
3. Import `database/schema.sql`

### Step 2: Configuration (1 minute)

```bash
# Copy environment file
cp .env.example .env

# Edit .env with your settings
# At minimum, update:
# - DB_USER (usually 'root')
# - DB_PASS (your MySQL password)
```

### Step 3: Start Server (1 minute)

```bash
# Navigate to public folder
cd public

# Start PHP built-in server
php -S localhost:8000
```

### Step 4: Test (30 seconds)

Open browser and visit:
- **Homepage**: http://localhost:8000
- **Admin API**: http://localhost:8000/api/admin/dashboard
- **Products API**: http://localhost:8000/api/products

### Default Login

```
Username: admin
Password: admin123
```

## Testing API Endpoints

### Login
```bash
curl -X POST http://localhost:8000/api/auth/token \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'
```

### Get Products
```bash
curl http://localhost:8000/api/products
```

### Get Categories
```bash
curl http://localhost:8000/api/categories
```

## Common Issues

### "Database connection failed"
- Check MySQL is running: `service mysql status` (Linux) or check XAMPP/WAMP
- Verify credentials in `.env`
- Ensure database `essence_db` exists

### "404 Not Found" on routes
- Make sure you're accessing via `public` folder
- URL should be `http://localhost:8000/api/...` not `http://localhost:8000/public/api/...`

### "Permission denied" for uploads
**Windows:**
```cmd
icacls uploads /grant Users:(OI)(CI)F /T
```

**Linux/Mac:**
```bash
chmod -R 755 uploads
```

## Next Steps

1. **Change admin password** - Security first!
2. **Add products** - Use the admin API
3. **Configure email** - Update SMTP settings in `.env`
4. **Set up frontend** - Connect your React/Vue/Angular app

## Using with Apache/XAMPP

1. Copy `essence_php` to `htdocs` folder
2. Update `.env` with database credentials
3. Access via `http://localhost/essence_php/public`

## Using with Docker (Optional)

Create `docker-compose.yml`:
```yaml
version: '3.8'
services:
  app:
    image: php:8.2-apache
    ports:
      - "8000:80"
    volumes:
      - .:/var/www/html
    working_dir: /var/www/html/public
    depends_on:
      - db
  
  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: essence_db
    volumes:
      - ./database/schema.sql:/docker-entrypoint-initdb.d/schema.sql
```

Run: `docker-compose up -d`

---

For detailed documentation, see [README.md](README.md)
