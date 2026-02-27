# Setup Guide - Procurement App PHP Native

## Quick Start

### Option 1: Using Built-in PHP Server (Recommended for Testing)

1. **Run the test server:**
   ```bash
   # Double-click test-server.bat or run in command prompt:
   php -S localhost:8000 -t .
   ```

2. **Access the application:**
   - Open browser: http://localhost:8000
   - Login with demo accounts (see below)

### Option 2: Using Laragon (Recommended for Windows)

**Easy Setup:**
1. **Run the Laragon setup script:**
   - Double-click `setup-laragon.bat`
   - Script will automatically copy files to `C:\laragon\www\procurement-app\`

**Manual Setup:**
1. **Copy files to Laragon web root:**
   ```
   Copy entire folder to:
   C:\laragon\www\procurement-app\
   ```

2. **Start Laragon services:**
   - Open Laragon
   - Click "Start All" (Apache + MySQL)

3. **Access via:**
   - http://localhost/procurement-app/
   - Or use Laragon's pretty URLs: http://procurement-app.test

### Option 3: Using XAMPP/WAMP/MAMP

1. **Copy files to web root:**
   ```
   Copy entire folder to:
   - XAMPP: C:\xampp\htdocs\procurement-app\
   - WAMP: C:\wamp64\www\procurement-app\
   - MAMP: /Applications/MAMP/htdocs/procurement-app/
   ```

2. **Access via:**
   - http://localhost/procurement-app/

### Option 3: Production Server

1. **Upload files to web server**
2. **Set permissions:**
   ```bash
   chmod 755 -R .
   chmod 777 data/  # For database files
   ```
3. **Configure .htaccess** (already included)

## Demo Accounts

| Role | Username | Password | Access |
|------|----------|----------|---------|
| Pemohon | pemohon1 | password123 | Create requests |
| Head Dept | head1 | password123 | Approve requests |
| Procurement | procurement1 | password123 | Manage POs |
| Finance | finance1 | password123 | Budget approval |

## Features Test Flow

1. **Login as Pemohon** → Create new request
2. **Login as Head Dept** → Approve the request
3. **Login as Finance** → Approve budget
4. **Login as Procurement** → Manage purchase orders

## Troubleshooting

- **Permission errors**: Ensure `data/` folder is writable
- **Path issues**: Check that all include paths are correct
- **Session issues**: Ensure PHP sessions are enabled

## Production Notes

- Replace file-based database with MySQL/PostgreSQL
- Add proper error logging
- Implement email notifications
- Add CSRF protection
- Use HTTPS in production
