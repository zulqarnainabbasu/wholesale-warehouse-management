WHOLESALE WAREHOUSE MANAGER — FULLY OFFLINE FRONTEND PACKAGE

This package includes local copies of the frontend libraries used by the application.
No CDN or external internet connection is required for the dashboard, login, stock,
sales, billing, icons, Bootstrap dialogs, and toast notifications.

INSTALLATION
1. Install XAMPP.
2. Copy the whole wholesale_warehouse_local folder into C:\xampp\htdocs\
3. Start Apache and MySQL in XAMPP Control Panel.
4. Open http://localhost/wholesale_warehouse_local/

LOCAL ASSETS
- assets/css/bootstrap.min.css: Bootstrap 5.3.6
- assets/js/bootstrap.bundle.min.js: Bootstrap 5.3.6 JS bundle
- assets/js/jquery-3.7.1.min.js: jQuery 3.7.1
- assets/css/bootstrap-icons.min.css: Bootstrap Icons (font embedded in CSS)

NOTES
- Notifications use Bootstrap Toast and are served locally.
- The app's tables are standard HTML tables; DataTables was linked in the old build
  but not initialized/used by the application, so the unused CDN dependency was removed.
- Excel exports fall back to CSV because the previous XLSX library was CDN-loaded.
  CSV downloads work offline and can be opened in Excel. Native XLSX generation is not
  bundled in this package.
- Printing and Save as PDF use the browser's built-in print dialog and work offline.
- PHP/MySQL remain local through XAMPP. Do not expose this local application to the internet.
- Keep regular SQL backups of wholesale_warehouse before updating the software.
