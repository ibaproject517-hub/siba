# Deployment Guide for InfinityFree and Other Hosting Providers

This guide will help you deploy this PHP application to any hosting provider (InfinityFree, 000webhost, paid hosting, etc.).

## Pre-Deployment Checklist

1. ✅ Database configuration updated to support environment variables
2. ✅ File paths standardized (Windows backslashes removed)
3. ✅ Error handling configured for production
4. ✅ .htaccess file created for Apache servers

## Step 1: Database Setup

### For InfinityFree:
1. Log into your InfinityFree control panel
2. Go to MySQL Databases
3. Create a new database (note the database name)
4. Create a database user (note the username and password)
5. Grant all privileges to the user on the database

### Database Credentials:
- **Host**: Usually `localhost` or provided by hosting (e.g., `sqlXXX.infinityfree.com`)
- **Database Name**: The name you created
- **Username**: The database user you created
- **Password**: The password you set

## Step 2: Update Database Configuration

### Option A: Edit config.php directly (Quick method)
Edit `database/config.php` and update these lines:
```php
define('DB_HOST', 'your_host');      // e.g., 'localhost' or 'sqlXXX.infinityfree.com'
define('DB_NAME', 'your_database');  // Your database name
define('DB_USER', 'your_username');  // Your database username
define('DB_PASS', 'your_password');  // Your database password
```

### Option B: Use Environment Variables (Recommended for production)
Some hosts allow setting environment variables. Check your hosting control panel.

## Step 3: Upload Files

1. **Compress your project** (excluding unnecessary files):
   - Exclude: `node_modules/`, `.git/`, `*.log`, `config.local.php`
   - Include: All PHP files, `uploads/` folder (create if missing), `assets/`, etc.

2. **Upload via FTP/File Manager**:
   - Upload all files to your hosting's `htdocs/` or `public_html/` directory
   - Maintain the folder structure exactly as it is locally

3. **Set proper permissions**:
   - Folders: `755` (rwxr-xr-x)
   - Files: `644` (rw-r--r--)
   - `uploads/` folder and subfolders: `775` (rwxrwxr-x)
   - `logs/` folder: `775` (if it exists)

## Step 4: Create Required Directories

Ensure these directories exist and are writable:
```
uploads/
uploads/certificates/
uploads/resume_photos/
uploads/student_avatars/
uploads/admin_avatars/
logs/
```

Set permissions to `775` for all upload directories.

## Step 5: Import Database

1. Export your local database:
   - Use phpMyAdmin or command line: `mysqldump -u root -p internships > database.sql`
   
2. Import to hosting:
   - Access phpMyAdmin on your hosting
   - Select your database
   - Go to Import tab
   - Upload your `database.sql` file

## Step 6: Test the Application

1. **Test database connection**:
   - Visit: `yourdomain.com/api/internships.php?limit=5`
   - Should return JSON data, not errors

2. **Test login**:
   - Try logging in as student/company/admin
   - Check browser console for JavaScript errors

3. **Test file uploads**:
   - Try uploading a profile image or certificate
   - Check that files appear in `uploads/` directory

## Common Issues and Solutions

### Issue 1: 500 Internal Server Error
**Causes:**
- Database connection failed
- PHP syntax errors
- Missing files/directories
- Permission issues

**Solutions:**
1. Check error logs in `logs/php_errors.log`
2. Verify database credentials in `database/config.php`
3. Ensure all files uploaded correctly
4. Check file permissions (especially `uploads/` folder)
5. Verify PHP version (requires PHP 7.4+)

### Issue 2: Data Not Loading
**Causes:**
- Database connection issues
- API endpoints returning errors
- JavaScript fetch errors

**Solutions:**
1. Open browser Developer Tools (F12)
2. Check Console tab for JavaScript errors
3. Check Network tab for failed API requests
4. Verify API endpoints are accessible (e.g., `yourdomain.com/api/internships.php`)
5. Check CORS headers if accessing from different domain

### Issue 3: File Uploads Not Working
**Causes:**
- Directory permissions incorrect
- `uploads/` folder doesn't exist
- PHP upload limits too low

**Solutions:**
1. Create `uploads/` folder and subfolders
2. Set permissions to `775` or `777` (temporarily for testing)
3. Check `.htaccess` for upload size limits
4. Verify `php.ini` settings on server (if accessible)

### Issue 4: Images Not Displaying
**Causes:**
- Wrong file paths (Windows backslashes)
- Files not uploaded
- Case sensitivity issues (Linux servers)

**Solutions:**
1. All image paths should use forward slashes: `assets/images/photo.jpg`
2. Check file names match exactly (case-sensitive on Linux)
3. Verify files exist in correct directories

### Issue 5: Login Works But Data Doesn't Load
**Causes:**
- API endpoints failing
- Token validation issues
- Database queries failing

**Solutions:**
1. Check browser Network tab for API call responses
2. Verify API files are accessible
3. Check database connection in API files
4. Look for JavaScript console errors

## InfinityFree Specific Notes

1. **Database Host**: Usually `localhost` or provided in MySQL section
2. **PHP Version**: InfinityFree supports PHP 7.4 and 8.x
3. **File Manager**: Use InfinityFree's file manager or FTP
4. **Error Logs**: Check InfinityFree control panel for error logs
5. **Subdomain**: If using subdomain, paths should still work relative to root

## Testing Checklist

After deployment, test:
- [ ] Home page loads
- [ ] Internships list displays
- [ ] Student login works
- [ ] Company login works
- [ ] Admin login works
- [ ] Profile images upload
- [ ] Certificates upload
- [ ] Internship applications submit
- [ ] Dashboard data loads
- [ ] API endpoints return JSON (not HTML errors)

## Security Recommendations

1. **Never commit** `config.local.php` with real credentials to git
2. **Use strong passwords** for database
3. **Keep PHP updated** to latest stable version
4. **Regular backups** of database and files
5. **Monitor error logs** regularly
6. **Use HTTPS** if available (update `.htaccess` to force HTTPS)

## Support

If you encounter issues:
1. Check `logs/php_errors.log` for PHP errors
2. Check browser console for JavaScript errors
3. Check browser Network tab for API errors
4. Verify all files uploaded correctly
5. Verify database credentials are correct
6. Check file permissions

## Additional Files Created

- `.htaccess` - Apache configuration for error handling and security
- `bootstrap.php` - Error handling and environment detection
- `database/config.local.php.example` - Template for local development config

## Notes

- The application now uses `__DIR__` for reliable path resolution
- Database config supports environment variables for production
- Error reporting is automatically configured based on environment
- All file paths use forward slashes (compatible with all servers)

