# Quick Deployment Checklist

## Before Uploading

1. **Update Database Config** (`database/config.php`):
   ```php
   define('DB_HOST', 'your_host');        // Usually 'localhost' for InfinityFree
   define('DB_NAME', 'your_database');    // Your database name
   define('DB_USER', 'your_username');    // Your database username  
   define('DB_PASS', 'your_password');     // Your database password
   ```

2. **Create Required Folders** (if they don't exist):
   - `uploads/certificates/`
   - `uploads/resume_photos/`
   - `uploads/student_avatars/`
   - `uploads/admin_avatars/`
   - `logs/`

3. **Set Folder Permissions** (after upload):
   - All `uploads/` subfolders: `775` or `777`
   - `logs/` folder: `775`

## Upload Files

1. Upload ALL files maintaining folder structure
2. Ensure `.htaccess` is uploaded
3. Ensure `bootstrap.php` is uploaded

## After Upload

1. **Import Database** via phpMyAdmin
2. **Test API**: Visit `yourdomain.com/api/internships.php?limit=5`
3. **Test Login**: Try student/company/admin login
4. **Check Browser Console** (F12) for errors

## Common Fixes

- **500 Error**: Check database credentials, file permissions
- **Data Not Loading**: Check browser console, verify API endpoints work
- **Uploads Fail**: Check folder permissions, ensure folders exist

See `DEPLOYMENT_GUIDE.md` for detailed instructions.

