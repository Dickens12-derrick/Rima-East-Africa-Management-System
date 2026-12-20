# RIMA Integrated Order and Inventory Management System

A PHP 8 + MySQL web application prototype based on the RIMA East Africa Limited project proposal.

## Included modules
- Secure login and role-based access
- Role-specific analytics dashboard with monthly revenue, order volume, stock movements, category stock levels, delivery and purchase status charts
- Persistent Light and Dark themes with a low-glare slate color system
- Product register, categories, stock levels and manual stock adjustments
- Customer and supplier directories
- Customer orders and order-status tracking
- Supplier purchase orders and goods receiving (receiving updates stock automatically)
- Delivery records and dispatch tracking (dispatch reduces stock after checking availability)
- Management reports and stock movement history
- User account management and audit trail

## Technology stack
HTML5, CSS3, Bootstrap 5, JavaScript, PHP 8 (PDO), MySQL/MariaDB, AJAX-ready structure. Bootstrap and Font Awesome are loaded from CDNs, so internet access is required for those assets unless downloaded locally.

## Installation on XAMPP
1. Install XAMPP with Apache, PHP 8 and MySQL.
2. Copy the `RIMA_Integrated_Management_System` folder into `htdocs`.
3. Start Apache and MySQL.
4. Open phpMyAdmin and import `database/schema.sql`.
5. (Optional, recommended for prototype/demo) Import `database/sample_data.sql` to load sample RIMA data.
6. Copy `config/config.example.php` to `config/config.php`, then enter your MySQL username/password. The local config is ignored by Git; do not commit database credentials.
7. If you did **not** load sample data, visit `http://localhost/RIMA_Integrated_Management_System/setup.php` and create the first administrator account.
8. Delete `setup.php` after creating the administrator.
9. Open `http://localhost/RIMA_Integrated_Management_System/login.php` and sign in.

## Installation on Linux Mint / Ubuntu
Install Apache, PHP and MariaDB/MySQL, plus PHP MySQL support:
```bash
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysql mariadb-server
sudo systemctl enable --now apache2 mariadb
```
Copy the project directory to `/var/www/html/`, create the database by importing `database/schema.sql`, copy `config/config.example.php` to `config/config.php` and configure the database credentials, then visit the setup page in your browser.

Example database import:
```bash
mysql -u root -p < database/schema.sql
# Optional: load sample prototype data
mysql -u root -p rima_management < database/sample_data.sql
```

On Ubuntu, MariaDB's root account may use socket authentication. In that case, import the schema and create an application account with:
```bash
sudo mysql < database/schema.sql
sudo mysql
```
Then run these SQL statements at the MariaDB prompt, replacing the example password with a strong local password:
```sql
CREATE USER 'rima_app'@'localhost' IDENTIFIED BY 'replace-with-a-strong-password';
GRANT ALL PRIVILEGES ON rima_management.* TO 'rima_app'@'localhost';
EXIT;
```
Set `DB_USER` to `rima_app` and `DB_PASS` to that same password in `config/config.php`.
Alternatively, configure the `RIMA_DB_HOST`, `RIMA_DB_NAME`, `RIMA_DB_USER` and `RIMA_DB_PASS` environment variables.

To preview the project directly from its folder after configuring the database:
```bash
cd /path/to/RIMA_Integrated_Management_System
cp config/config.example.php config/config.php
php -S 127.0.0.1:8000
```
Open `http://127.0.0.1:8000/setup.php` to create the first administrator (skip this if you imported `database/sample_data.sql`), then sign in at `http://127.0.0.1:8000/login.php`. This server is for local development; use Apache for deployment.

## Sample/demo data
Importing `database/sample_data.sql` loads a realistic RIMA prototype dataset (users, customers, suppliers, products, orders, purchase orders, receiving, deliveries, stock movements, and audit logs).

**Demo login accounts** (password for all: `Rima@2026Demo`):
- `admin@rimaeastafrica.com` (Admin)
- `manager@rimaeastafrica.com` (Manager)
- `sales@rimaeastafrica.com` (Sales)
- `procurement@rimaeastafrica.com` (Procurement)
- `store@rimaeastafrica.com` (Storekeeper)
- `logistics@rimaeastafrica.com` (Logistics)

> The sample data is for demonstration only. Change/delete demo accounts and passwords before any real business use.

## Roles
- **Admin:** all modules; dashboard includes sales, inventory, procurement and logistics KPIs/charts, low-stock watch and recent orders. Has user accounts and audit trail.
- **Manager:** all operational modules and the full dashboard (sales trends, stock movements, category stock, order/delivery/purchase breakdowns, low-stock watch and recent orders). User accounts and audit trail remain Admin-only.
- **Sales:** customer and open-order KPIs, monthly revenue and order-volume line charts, order-status doughnut chart and recent customer orders. Menu: Dashboard, Customers and Customer Orders.
- **Procurement:** supplier and purchase-order KPIs with purchase-status doughnut chart. Menu: Dashboard, Suppliers and Purchase Orders.
- **Storekeeper:** product, low-stock and out-of-stock KPIs, received-vs-dispatched stock-movement line chart, stock-by-category bar chart and low-stock watch. Menu: Dashboard, Products & Stock and Purchase Orders (goods receiving).
- **Logistics:** open-order, pending-delivery and dispatched-delivery KPIs with a delivery-status doughnut chart. Menu: Dashboard, Customer Orders and Deliveries.

The theme switcher is in the top navigation. It toggles the soft-slate Light Theme and Midnight Dark Theme, stores the selection in browser `localStorage`, and applies the saved value before the page is painted. Chart.js line, bar and doughnut visualizations use the current theme's text, legend, grid and tooltip colors.

Page access is checked on the server as well as being reflected in the sidebar. Database write handlers continue to enforce their role checks; review and refine permissions with RIMA before any live deployment.

## Important workflow rules
- Creating a customer order does not deduct stock. Stock is deducted when its delivery is changed from Pending to Dispatched.
- Dispatch checks available stock first and prevents the stock balance from becoming negative.
- Receiving a purchase quantity increases product stock and records a stock movement.
- Every key write action records an audit entry.
- Low-stock status is based on `quantity <= reorder_level`.

## Before real business use
This is an academic prototype/MVP. Before deployment at RIMA:
- Confirm workflows and permissions with authorized RIMA staff.
- Add HTTPS, secure server configuration, automated backups and tested recovery.
- Add password reset, account deactivation UI, login rate limiting and session timeout.
- Add multi-line order and purchase entry, quotation documents, PDF/Excel exports and serial-number/warranty tracking if required.
- Review financial controls, taxes, approval limits and stock-count procedures.
- Test with sample data and obtain user acceptance approval. Do not load confidential company data without permission.
