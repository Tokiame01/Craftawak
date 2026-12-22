# Craftawak — Sarawak Handicraft Online Marketplace

**TMN3223 / TMT3693 Web Application Development · Group 12 · FCSIT, Universiti Malaysia Sarawak (UNIMAS)**
**Lecturer:** Ts. Syahrul Nizam bin Junaini

- **Live Deployed HTTPS Application:** https://craftawak.site/ (Cloudflare TLS HTTPS + AwardSpace PHP 8.4 & MySQL InnoDB · Active until Dec 2027)
- **GitHub Repository:** https://github.com/Tokiame01/Craftawak

---

## Project Overview

Craftawak is a Kuching-based e-commerce web application connecting verified indigenous workshops across Sarawak (Kapit, Betong, Belaga, Baram, Bau, Sibu, Serian) directly with buyers across Malaysia. Every completed order allocates **90% direct payout to the local artisan** and **10% platform commission**.

### Key Technical Features
- **Stack:** PHP 8.2+ / 8.4 (strict types, native PDO prepared statements), MySQL / MariaDB **InnoDB** (13 normalized tables with 1:N & M:N relations), Vanilla JavaScript (`fetch` AJAX), CSS Grid/Flexbox, and **Chart.js 4.4.3** (loaded via jsDelivr CDN).
- **Atomic Checkout & Business Rules:** Single InnoDB transaction (`BEGIN` / `SELECT ... FOR UPDATE` / `COMMIT` / `ROLLBACK`) preventing last-unit overselling and rolling back completely on simulated payment failure; tiered Malaysian shipping (Sarawak RM 8, Sabah/Labuan RM 14, Peninsular RM 18, Free ≥ RM 250); first-order `WELCOME10` voucher (RM 10 off ≥ RM 80); 5% Patron discount (≥ RM 500); strict order state machine.
- **Security Architecture:** Apache `.htaccess` perimeter blocking `.env`, `config/`, `src/`, `sql/`, and `storage/`; CSRF synchronizer tokens (`hash_equals`); Bcrypt password hashing (`PASSWORD_DEFAULT`); strict RBAC & receipt IDOR isolation; `htmlspecialchars` XSS output escaping; CSP & security headers; `finfo` + `getimagesize()` + GD re-encoding image upload validation; production error hiding (`APP_ENV=production` logging to `storage/logs/app.log`).
- **Live Admin Analytics:** Real-time SQL KPIs (`SUM`, `COUNT`, `AVG`, `GROUP BY`, `JOIN`), 3 interactive Chart.js visualisations, low-stock alerts, order state management, member suspension, and immutable `audit_logs`.

---

## Seeded Test Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@craftawak.my` | `Admin@Craft2026!` |
| **Registered Member 1** | `aminah@craftawak.my` | `Kraf@Sarawak2026` |
| **Registered Member 2** | `daniel@craftawak.my` | `Kraf@Sarawak2026` |

---

## Team Members & Module Ownership (Group 12)

| Member | Matric | GitHub | Role & Owned Modules |
| :--- | :---: | :--- | :--- |
| **Leong Chee Keong** | `104740` | `@Tokiame01` | Team Leader — Core config & `.env` loader, `bootstrap.php`, `Database.php`, `Security.php`, `Auth.php`, `.htaccess`, PR reviews & live deployment |
| **Jasper Ling Bing Yao** | `104490` | `@104490-design` | Artisan Relations — 13-table InnoDB schema (`sql/craftawak_schema.sql`), `ProductImage.php`, Admin Products & Members CRUD, `api/admin_quick.php` |
| **Kuan Pei Yee** | `104689` | `@peiyeek4-oss` | Marketing — Public storefront (`index`, `catalog`, `product`), `api/products.php`, shared layout, responsive `styles.css`, AJAX `app.js`, 22 craft assets |
| **Hiew Zhien Yeung** | `107057` | `@michaelhiew` | Orders & Support — Member auth (`register`, `login`, `logout`, `profile`), `cart.php`, `api/cart.php`, `orders.php`, `receipt.php`, `Validator.php`, `MailerService.php` |
| **Chong Ren Zhen** | `103672` | `@103672-maker` | Finance — Atomic checkout (`checkout.php`), `BusinessRules.php`, `MysqlRepository.php` (`FOR UPDATE` & SQL analytics), Admin Dashboard/Orders/Audit, `api/admin_analytics.php`, Chart.js `admin.js` |

---

## Local Setup (XAMPP / PHP 8.2+ & MariaDB)

1. Copy `.env.example` to `.env` and set your local database credentials (`DB_HOST=127.0.0.1`, `DB_NAME=craftawak`, `DB_USER=root`, `DB_PASS=`).
2. Create a database named `craftawak` (`utf8mb4_unicode_ci`) in phpMyAdmin and import `sql/craftawak_schema.sql`.
3. Start Apache/PHP (or run `php -S 127.0.0.1:8080 -t public`) and open `http://127.0.0.1:8080/`.
4. **Never commit `.env`** — it is ignored via `.gitignore` and blocked from HTTP access via `.htaccess`.
