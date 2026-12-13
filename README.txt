WHOLESALE WAREHOUSE MANAGER — PHP + MYSQL LOCAL VERSION

WHAT YOU NEED
- Windows 10/11
- XAMPP (free): https://www.apachefriends.org/
- Chrome or Edge
- Internet for CDN-hosted Bootstrap, icons, DataTables and Excel export library

INSTALLATION
1. Download and install XAMPP.
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Extract the folder wholesale_warehouse_local into C:\xampp\htdocs\
4. Open http://localhost/wholesale_warehouse_local/ in your browser.
5. On a brand-new database, sign in with the initial Admin credentials below.
6. Immediately edit the Admin account and set a private username/password.
7. Create a second Admin account before disabling or deleting the original Admin.

FIRST ADMIN LOGIN (FRESH DATABASE ONLY)
- Username: admin
- Password: admin123
- Change these credentials immediately after first login.
- Existing databases with users already created are not overwritten or reset.

DATABASE
- Database: wholesale_warehouse
- MySQL tables: users, app_state
- api.php automatically creates the database and required tables on first request.
- Default XAMPP MySQL connection: host 127.0.0.1, user root, blank password.
- If you set a MySQL root password, edit DB_PASS near the top of api.php.
- User passwords are stored using PHP password_hash().
- Business records (categories, item varieties, prices, stock, customers, suppliers, invoices, sales, stock movements and activity logs) are saved in MySQL in the app_state payload. This is a simple local starter design; these business entities are not yet split into individual relational tables.

INVENTORY / VARIETIES
- Each product variety is a separate item record with its own SKU, variant/size, unit, cost, sale price, stock and reorder level.
- Examples: Pampers / Bundle / 30 bundles; Next Cola / 200 ml / 50 packs; Next Cola / 500 ml / 35 packs; Eggs / Tray / 50 trays.
- Add every different bottle size or pack size as its own item in Items.
- Dashboard shows current stock quantity for every active product variety.
- Stock In increases only the selected variety; sales reduce only the selected variety.
- Product units are free text: bundle, tray, bottle, pack, carton, kg, liter, ml or any custom unit.

USERS
- Fresh install creates one default Admin account (admin / admin123).
- Admin can add users, edit usernames, change passwords, change roles, enable/disable users and permanently delete users.
- You cannot disable or delete your own currently signed-in account from that same session; sign in as another Admin to do so.
- The system requires at least one active Admin account. Create another Admin before disabling/deleting the original Admin.

FEATURES
- Dashboard inventory count by product variety and category counts.
- Product, category, customer and supplier create/read/update/delete or archive workflows.
- Stock-in / stock movement history; sales billing and invoices.
- Fixed purchase-cost snapshot for sale profit calculation.
- Date/customer/payment-method filters and daily/weekly/monthly/custom reports.
- Excel/CSV exports, JSON backup/restore, browser print/save as PDF.

IMPORTANT LIMITATIONS
- Local single-computer starter application. Other PCs cannot share the database without LAN configuration.
- The business data is stored as one JSON payload in MySQL, rather than normalized product/sale tables. It is persistent in MySQL, but not an enterprise database design.
- Keep regular JSON backups and periodic MySQL database backups.
- Do not expose this starter app or XAMPP to the public internet. For production use, add CSRF protection, stricter validation, normalized tables, transaction-level stock locking, HTTPS and routine security updates.


CASHIER PERMISSIONS (UPDATED)
- Cashiers can create sales/invoices and manage customer contact records.
- Cashiers cannot access Stock In, suppliers, categories, reports, users, activity logs or backup tools.
- Purchase cost and profit columns/cards are hidden in the cashier interface.
- The PHP API also withholds purchase-cost and profit fields from cashier sessions.
- The API accepts cashier sales only, validates available stock, and calculates cost/profit on the server. Cashiers cannot use the normal save endpoint to edit item costs, sale prices, categories, suppliers or historical invoices.

CUSTOMER DUE / ADVANCE ACCOUNTING (UPDATED)
- Every bill carries forward the customer's previous net balance.
- The cashier enters the total amount received now; it may exceed the current bill if the customer is also paying an older due.
- The invoice prints previous due/advance, current bill, received now, and the resulting closing due/advance.
- Customer balance = sum of all customer bills minus all amounts received. A positive balance is due; a negative balance is customer advance.
- Dashboard shows today's customer bill/receipt activity, net balance movement, total outstanding dues and advances.
- No separate payment-receipt screen is included in this version; customer payments are recorded in the received-now field when completing a bill.


CUSTOMER DUE AGE LABELS (UPDATED)
- Customer outstanding dues are aged by the oldest unpaid invoice, using FIFO allocation of receipts to the oldest open bill first.
- Green: no outstanding due (advance balances are also shown as green).
- Blue: 0–15 days outstanding.
- Yellow: 16–30 days outstanding.
- Red: more than 30 days outstanding.
- The due amount, age label and oldest unpaid bill date appear in the Customers list; the Dashboard shows the age label beside each customer's current due.
- Age is calculated from invoice date against the computer's local date. Ensure the PC date is correct.
