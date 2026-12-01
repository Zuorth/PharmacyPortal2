-- =====================================================================
-- CIS 344 Final Project - Pharmacy Portal 2.0
-- demo.sql : statements that demonstrate every SQL object
--
-- Run AFTER a fresh schema.sql + objects.sql + seed.sql.
-- Run statements one at a time (phpMyAdmin SQL tab or mysql client).
-- Statements marked "EXPECTED ERROR" are supposed to fail; that proves
-- the rule works. Run them individually so the script doesn't stop.
-- =====================================================================
USE pharmacy_portal_db;

-- ---------------------------------------------------------------------
-- 1. VIEWS
-- ---------------------------------------------------------------------
-- MedicationInventoryView: every medication with current stock.
SELECT * FROM MedicationInventoryView ORDER BY medicationName;

-- PatientPrescriptionSummaryView: prescriptions by patient username.
SELECT * FROM PatientPrescriptionSummaryView ORDER BY userName, prescribedDate DESC;

-- A view can be filtered like a table:
SELECT * FROM PatientPrescriptionSummaryView WHERE userName = 'jdoe';

-- ---------------------------------------------------------------------
-- 2. ProcessSale - SUCCESS
-- Prescription 2 = jdoe, Ibuprofen (unitPrice 0.10, stock 1000).
-- ---------------------------------------------------------------------
SELECT quantityAvailable AS stock_before FROM Inventory WHERE medicationId = 6;   -- 1000
SELECT COUNT(*)          AS sales_before FROM Sales;                              -- 3

CALL ProcessSale(2, 4);          -- returns saleId 4, saleAmount 0.40, remainingStock 996

SELECT quantityAvailable AS stock_after FROM Inventory WHERE medicationId = 6;    -- 996
SELECT COUNT(*)          AS sales_after FROM Sales;                               -- 4

-- ---------------------------------------------------------------------
-- 3. ProcessSale - FAILURE (insufficient stock) and ROLLBACK
-- Prescription 6 = kchen, Albuterol (stock 5). Asking for 10 must fail
-- and leave BOTH Sales and Inventory exactly as they were.
-- ---------------------------------------------------------------------
SELECT quantityAvailable AS stock_before FROM Inventory WHERE medicationId = 5;   -- 5
SELECT COUNT(*)          AS sales_before FROM Sales;                              -- 4

CALL ProcessSale(6, 10);
-- EXPECTED ERROR 1644 (45000): Sale rejected: insufficient stock for this medication.

SELECT quantityAvailable AS stock_after FROM Inventory WHERE medicationId = 5;    -- still 5
SELECT COUNT(*)          AS sales_after FROM Sales;                               -- still 4

-- Other rejected sales:
CALL ProcessSale(999, 1);   -- EXPECTED ERROR: prescription not found.
CALL ProcessSale(1, 0);     -- EXPECTED ERROR: quantity sold must be a positive number.

-- ---------------------------------------------------------------------
-- 4. TRIGGER - inventory can never go negative
-- ---------------------------------------------------------------------
UPDATE Inventory SET quantityAvailable = -1 WHERE medicationId = 1;
-- EXPECTED ERROR 1644 (45000): Inventory rule violated: quantityAvailable cannot be negative.

UPDATE Inventory SET quantityAvailable = quantityAvailable - 10000 WHERE medicationId = 1;
-- EXPECTED ERROR: same message; Amoxicillin stays at 500.

SELECT medicationId, quantityAvailable FROM Inventory WHERE medicationId = 1;     -- still 500

-- Creating a prescription does NOT change stock:
SELECT quantityAvailable FROM Inventory WHERE medicationId = 3;                   -- 250
INSERT INTO Prescriptions (userId, medicationId, dosageInstructions, quantity, refillCount)
VALUES (4, 3, 'Take 1 tablet daily', 30, 0);
SELECT quantityAvailable FROM Inventory WHERE medicationId = 3;                   -- still 250

-- ---------------------------------------------------------------------
-- 5. AddOrUpdateUser
-- ---------------------------------------------------------------------
CALL AddOrUpdateUser(NULL, 'tsmith', 'tsmith@example.com', 'patient');   -- inserted, new userId
CALL AddOrUpdateUser(LAST_INSERT_ID(), 'tsmith', 'tsmith.new@example.com', 'patient');
-- If LAST_INSERT_ID() isn't available in your client, use the ID returned above.
SELECT * FROM Users WHERE userName = 'tsmith';                           -- new contact info

CALL AddOrUpdateUser(NULL, 'jdoe', 'x@example.com', 'patient');
-- EXPECTED ERROR: that username is already taken.
CALL AddOrUpdateUser(NULL, 'drsmith', 'x@example.com', 'doctor');
-- EXPECTED ERROR: userType must be patient or pharmacist.

-- ---------------------------------------------------------------------
-- 6. Table constraints (second safety net)
-- ---------------------------------------------------------------------
INSERT INTO Users (userName, userType) VALUES ('jdoe', 'patient');
-- EXPECTED ERROR 1062: Duplicate entry 'jdoe' for key 'uq_users_userName'
INSERT INTO Prescriptions (userId, medicationId, quantity) VALUES (999, 1, 10);
-- EXPECTED ERROR 1452: foreign key constraint fails (no user 999)
INSERT INTO Prescriptions (userId, medicationId, quantity) VALUES (1, 1, 0);
-- EXPECTED ERROR 4025: CHECK constraint chk_prescriptions_quantity failed
