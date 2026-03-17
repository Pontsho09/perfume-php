# Email Configuration Guide

## Overview
The application sends emails for:
1. Password reset requests (`/auth/forgot-password`)
2. Order approval notifications (when admin changes order status to "approved")

## Email Configuration

### Option 1: Using Gmail SMTP (Recommended for Development)

1. **Enable Less Secure Apps** (not recommended for production) OR use App Password:
   - Go to your Google Account settings
   - Enable 2-Factor Authentication
   - Generate an App Password: https://myaccount.google.com/apppasswords
   - Use this password in your `.env` file

2. **Update `.env` file**:
   ```
   SMTP_HOST=smtp.gmail.com
   SMTP_PORT=587
   SMTP_USER=your-email@gmail.com
   SMTP_PASS=your-app-password
   MAIL_FROM_ADDRESS=noreply@essence.com
   MAIL_FROM_NAME=Essence Perfumes
   ```

### Option 2: Using PHPMailer (Auto-detected)

If PHPMailer is installed via Composer, it will be used automatically:

```bash
composer require phpmailer/phpmailer
```

### Option 3: Using a Mail Service (Recommended for Production)

**SendGrid:**
```
SMTP_HOST=smtp.sendgrid.com
SMTP_PORT=587
SMTP_USER=apikey
SMTP_PASS=your-sendgrid-api-key
```

**Mailgun:**
```
SMTP_HOST=smtp.mailgun.org
SMTP_PORT=587
SMTP_USER=postmaster@your-domain.mailgun.org
SMTP_PASS=your-mailgun-password
```

## Testing Email Sending

1. Visit `http://localhost:8000/auth/forgot-password`
2. Enter your email address
3. Check your email inbox for the password reset link

## Troubleshooting

### Emails not sending?

1. **Check error logs**: `C:\xampp\apache\logs\error.log`
2. **Verify SMTP credentials**: Make sure username and password are correct
3. **Check firewall**: Ensure port 587 is not blocked
4. **Gmail specific**: Make sure you're using an App Password, not your regular password

### Debug Mode

Add this to `config.php` to enable email debugging:
```php
define('EMAIL_DEBUG', true);
```

Then check `error.log` for detailed email sending logs.

## Email Templates

Email templates are located in: `templates/emails/`

- `password_reset.html` - Password reset email template
- Order approval email is generated inline in `AdminController.php`

## Security Notes

1. **Never commit `.env` file** with real credentials to version control
2. **Use App Passwords** instead of regular passwords for Gmail
3. **Consider using a dedicated email service** for production (SendGrid, Mailgun, etc.)
4. **Rate limit password reset emails** to prevent abuse (currently not implemented)
