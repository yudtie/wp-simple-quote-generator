# SSL Certificate Fix for Live Sites

## The Problem

**Error:** `cURL error 60: SSL certificate problem: certificate has expired`

This happens when your server's SSL certificate bundle is outdated and can't verify modern HTTPS connections.

---

## ✅ Solutions (Try in Order)

### Solution 1: Update PHP CA Certificate Bundle (Recommended)

Contact your hosting provider and ask them to:
1. Update the server's CA certificate bundle
2. Update PHP's `curl.cainfo` and `openssl.cafile` settings

**Most hosts can do this for you quickly.**

---

### Solution 2: WordPress Plugin Fix (If You Can't Update Server)

If your host won't update the certificates, we can make WordPress handle this differently.

#### Option A: Use Alternative API Endpoint

The plugin can try using an HTTP endpoint for testing (NOT recommended for production):

Add this to your `wp-config.php` (TEMPORARY TESTING ONLY):
```php
define( 'QG_USE_HTTP', true );
```

Then update the plugin to check for this constant.

#### Option B: Update WordPress Core

Make sure you're running the latest WordPress version:
- Go to **Dashboard → Updates**
- Update WordPress if available

WordPress bundles updated certificates with each release.

---

### Solution 3: Server-Level Fix (For VPS/Dedicated Hosting)

If you have server access:

**For Ubuntu/Debian:**
```bash
sudo apt-get update
sudo apt-get install --reinstall ca-certificates
sudo update-ca-certificates
```

**For CentOS/RHEL:**
```bash
sudo yum update ca-certificates
```

**Then restart PHP-FPM:**
```bash
sudo systemctl restart php-fpm
# or
sudo service php7.4-fpm restart  # adjust version as needed
```

---

### Solution 4: Temporary Workaround (Development Only)

**⚠️ SECURITY WARNING:** Only use this on development/staging sites, NEVER on production!

Add to your live site's `wp-config.php`:
```php
// ONLY FOR TESTING - REMOVE AFTER FIXING SSL
define( 'WP_DEBUG', true );
```

This will disable SSL verification, but **it's a security risk** for production sites.

---

## ✅ Recommended Approach for Your Live Site

### Step 1: Contact Your Host

Send them this message:

> Hi, I'm getting SSL certificate errors (cURL error 60) when making HTTPS requests from my WordPress site. The server's CA certificate bundle appears to be outdated. Can you please update the CA certificates and PHP's SSL configuration?

### Step 2: While Waiting for Host

Add a filter to handle the error gracefully. I can update the plugin to show a fallback message instead of an error.

---

## 🔧 Plugin Update for Better Error Handling

Let me know if you want me to add:

1. **Fallback quotes** - Show pre-defined quotes if API fails
2. **Retry logic** - Try the API 2-3 times before giving up
3. **Cache successful quotes** - Store recent quotes to show if API is down
4. **Admin notification** - Email admin when API errors occur

---

## 🧪 Testing the Fix

After your host updates the certificates:

1. Clear all caches (WordPress cache, server cache, CDN cache)
2. Test the quote generator page
3. Check browser console (F12) for JavaScript errors
4. Verify AJAX requests are working

---

## 📊 Verify Your Server's SSL Setup

You can check your server's certificate handling:

1. Create a test file: `ssl-test.php` in your WordPress root:

```php
<?php
require_once 'wp-load.php';

$response = wp_remote_get('https://api.quotable.io/random');

if (is_wp_error($response)) {
    echo "Error: " . $response->get_error_message();
} else {
    echo "Success! Response code: " . wp_remote_retrieve_response_code($response);
}
```

2. Visit: `https://yourdomain.com/ssl-test.php`
3. Delete the file after testing

---

## 🎯 Quick Summary

| Solution | Difficulty | Security | Speed |
|----------|-----------|----------|-------|
| Contact host to update CA certs | Easy | ✅ Secure | Few hours-days |
| Update WordPress core | Very Easy | ✅ Secure | 5 minutes |
| Server-level fix (if you have SSH) | Medium | ✅ Secure | 10 minutes |
| Disable SSL verify (WP_DEBUG) | Very Easy | ❌ Insecure | 1 minute |

---

## 💡 Best Practice Going Forward

Once fixed, ask your host to:
1. Set up automatic CA certificate updates
2. Monitor SSL certificate expiration
3. Keep PHP updated

---

## Need Help?

Let me know which solution you'd like to try and I can:
- Provide exact code changes
- Add fallback functionality
- Create admin notifications
- Add a settings toggle for SSL verification

**Remember:** Never disable SSL verification on production sites permanently!
