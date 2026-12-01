# Pharmacy Portal 2.0

**CIS 344 Database Design and Programming, Fall 2026 Final Project**
**Student:** Clifford Amoah

A PHP + MySQL/MariaDB web portal for a pharmacy. It manages patients, pharmacists, medications, prescriptions, inventory and sales. Sales are processed by a stored procedure that runs in a transaction: the sale is recorded and stock is reduced together, or neither happens.

> Classroom prototype. **All data is fictional.** This is not a production healthcare system.

The full write-up (ER diagram, design, screenshots, test results) is in **[`docs/PharmacyPortal2_Report.pdf`](docs/PharmacyPortal2_Report.pdf)**.

---

## Contents

```text
PharmacyPortal2/
├── index.php                 Entry point (loads PharmacyServer.php)
├── PharmacyDatabase.php      Database layer: 6 completed methods + helpers
├── PharmacyServer.php        Controller/router: 5 completed actions
├── assets/style.css          Page styling
├── templates/                One template per page
│   ├── partials/header.php   Shared <head>, navigation, messages, e() escaping helper
│   ├── partials/footer.php
│   ├── home.php  addUser.php  addPrescription.php  viewPrescription.php
│   ├── patientHistory.php  viewInventory.php  lowStock.php  processSale.php
│   └── error.php             Friendly error page (no SQL details)
├── sql/
│   ├── schema.sql            Database + 5 tables, keys and constraints
│   ├── objects.sql           ProcessSale, AddOrUpdateUser, 2 views, inventory triggers
│   ├── seed.sql              Fictional sample data
│   └── demo.sql              Statements that demonstrate every SQL object
└── docs/
    ├── PharmacyPortal2_Report.pdf
    ├── er-diagram.mmd        ER diagram source (Mermaid)
    └── screenshots/
```

## Requirements

| Software | Version used for testing | Notes |
| --- | --- | --- |
| PHP | 8.3 | Needs PHP 8.0+ with the `mysqli` extension (enabled in XAMPP) |
| MariaDB | 10.11 | Written for XAMPP's MariaDB 10.4+; MySQL 8.0.16+ also works |
| Apache | XAMPP default | Ports 80 (Apache) and 3306 (MySQL) |
| Browser | Any modern browser | |

## Setup (XAMPP on Windows)

1. **Copy the project.** Put this folder at `C:\xampp\htdocs\PharmacyPortal2\`. `index.php`, the two PHP classes and the `templates` folder must be directly inside it, not in an extra nested folder.
2. **Start the services.** Open the XAMPP Control Panel and click **Start** for **Apache** and **MySQL**. If one won't start, another program is usually using port 80 or 3306. Change the port in XAMPP's **Config**, then use that port below.
3. **Create the database objects.** Run the three scripts **in this order**:

   | Order | File | What it creates |
   | --- | --- | --- |
   | 1 | `sql/schema.sql` | Database `pharmacy_portal_db` and the 5 tables |
   | 2 | `sql/objects.sql` | Stored procedures, views and triggers |
   | 3 | `sql/seed.sql` | Fictional sample data |

   **phpMyAdmin:** open http://localhost/phpmyadmin, go to the **Import** tab, choose the file and click **Import**. Repeat for each file.
   **Command line:**
   ```cmd
   cd C:\xampp\htdocs\PharmacyPortal2
   C:\xampp\mysql\bin\mysql -u root -p < sql\schema.sql
   C:\xampp\mysql\bin\mysql -u root -p < sql\objects.sql
   C:\xampp\mysql\bin\mysql -u root -p < sql\seed.sql
   ```
   On a default XAMPP install, root has no password, so press Enter at the password prompt. Running the three scripts again resets the data.
4. **Check the connection settings.** `PharmacyDatabase.php` reads these environment variables, with XAMPP-friendly defaults:

   | Variable | Default |
   | --- | --- |
   | `PHARMACY_DB_HOST` | `localhost` |
   | `PHARMACY_DB_PORT` | `3306` |
   | `PHARMACY_DB_NAME` | `pharmacy_portal_db` |
   | `PHARMACY_DB_USER` | `root` |
   | `PHARMACY_DB_PASSWORD` | *(empty)* |

   If your MySQL uses a different port or password, set the environment variable, or change the default **locally only**. Never commit a real password.
5. **Open the portal** at http://localhost/PharmacyPortal2/. If Apache uses another port, add it to the URL, for example `http://localhost:8080/PharmacyPortal2/`.
   Always open the site through `http://localhost`. Double-clicking a PHP file won't run it.

## Using the portal

| Page | Route (`index.php?action=`) | What it does |
| --- | --- | --- |
| Home | *(none)* | Links to every feature |
| Add User | `addUser` | Creates a patient or pharmacist. Duplicate usernames are rejected |
| Add Prescription | `addPrescription` | Adds a prescription for an existing **patient** and medication. Does **not** change stock |
| Prescriptions | `viewPrescription` | All prescriptions, newest first (starter example) |
| Patient History | `patientHistory&patient_id=1` | One patient's prescriptions, newest first, with quantity dispensed |
| Inventory | `viewInventory` | Reads `MedicationInventoryView` |
| Low Stock | `lowStock&threshold=10` | Medications with stock at or below the threshold |
| Process Sale | `processSale` | Calls `ProcessSale`, then shows the stock before and after, or the rollback reason |

### Demo data for testing

| What to try | Input | Result |
| --- | --- | --- |
| Successful sale | Prescription **2**, quantity **4** | Ibuprofen 1000 → 996, total $0.40 |
| Insufficient stock | Prescription **6**, quantity **10** | Rejected: only 5 Albuterol in stock. Nothing changes |
| Duplicate user | Username **jdoe** | "already taken" |
| Invalid patient | Username **ghost**, or a pharmacist such as **pharm_lopez** | "No patient with the username …" |
| Low stock | Threshold **10** | Albuterol (5) and Atorvastatin (8) |

Patients: `jdoe` (1), `mrivera` (2), `kchen` (3), `aokafor` (4). Pharmacists: `pharm_lopez` (5), `pharm_nguyen` (6).

## Database design summary

- **Tables:** `Users`, `Medications`, `Prescriptions`, `Inventory`, `Sales`. All use `AUTO_INCREMENT` primary keys and `ON DELETE RESTRICT` foreign keys.
- **Constraints:** `userName` is unique, and `userType` is `ENUM('patient','pharmacist')`. Inventory has one row per medication (`UNIQUE medicationId`). `CHECK` constraints enforce stock ≥ 0, prescription quantity > 0, sale quantity > 0, and price ≥ 0.
- **Pricing:** `Medications.unitPrice` stores each medication's price, and `saleAmount = quantitySold × unitPrice`. `ProcessSale` calculates the amount at the moment of sale, so later price changes don't alter past sales.
- **`ProcessSale(prescriptionId, quantitySold)`:**
  1. Validates the input and checks that the prescription exists.
  2. Starts a transaction and locks the stock row with `SELECT … FOR UPDATE`.
  3. Rejects the sale if there isn't enough stock.
  4. Inserts the `Sales` row, decreases `Inventory` once, and commits.
  5. If anything fails, an `EXIT HANDLER` rolls back and re-raises the error.
- **`AddOrUpdateUser(userId, userName, contactInfo, userType)`:**
  - A `NULL` `userId` inserts a new user, and an existing ID updates that user.
  - It validates the role and blank names, and checks that the username isn't already taken.
  - It returns the `userId` and the action taken.
- **Views:** `MedicationInventoryView` lists every medication with its stock. `PatientPrescriptionSummaryView` lists each patient's prescriptions by username and medication name.
- **Triggers:** `trg_inventory_before_insert` and `trg_inventory_before_update` reject any negative stock with a readable error. Creating a prescription never changes stock.

## Security

- **SQL injection:** every query that uses user input is a `mysqli` prepared statement.
- **Cross-site scripting:** every displayed value is escaped with `htmlspecialchars`.
- **Forged form submissions:** all forms carry a CSRF token.
- **Error messages:** users only see messages written for them. Raw SQL errors are written to the PHP error log, never to the page.
- **Credentials:** there are none in this repository. The connection uses environment variables, or XAMPP's defaults locally.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| 404 Not Found | The folder must be directly under `htdocs`, and the URL must match the folder name |
| "Unable to complete the request" | Run the three SQL scripts, and check that MySQL is running |
| Database connection failed | Check the port, username and password (step 4) |
| `Table … doesn't exist` in phpMyAdmin | Run `schema.sql` first, then `objects.sql`, then `seed.sql` |
| Blank page / HTTP 500 | Check `C:\xampp\apache\logs\error.log` |
