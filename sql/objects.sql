-- =====================================================================
-- CIS 344 Final Project - Pharmacy Portal 2.0
-- objects.sql : stored procedures, views and triggers
--
-- Run after schema.sql and before seed.sql.
-- Works in the mysql command-line client and in phpMyAdmin's Import tab
-- (both understand the DELIMITER lines).
-- =====================================================================
USE pharmacy_portal_db;

DROP PROCEDURE IF EXISTS ProcessSale;
DROP PROCEDURE IF EXISTS AddOrUpdateUser;
DROP VIEW IF EXISTS MedicationInventoryView;
DROP VIEW IF EXISTS PatientPrescriptionSummaryView;
DROP TRIGGER IF EXISTS trg_inventory_before_insert;
DROP TRIGGER IF EXISTS trg_inventory_before_update;

-- =====================================================================
-- VIEW 1: MedicationInventoryView
-- Every medication with its current stock. LEFT JOIN so a medication
-- with no Inventory row still appears, with 0 available.
-- Queried by PharmacyDatabase::medicationInventory().
-- =====================================================================
CREATE VIEW MedicationInventoryView AS
SELECT  m.medicationId,
        m.medicationName,
        m.dosage,
        m.manufacturer,
        COALESCE(i.quantityAvailable, 0) AS quantityAvailable
FROM    Medications AS m
LEFT JOIN Inventory AS i ON i.medicationId = m.medicationId;

-- =====================================================================
-- VIEW 2: PatientPrescriptionSummaryView
-- Each patient's prescriptions, by username and medication name
-- instead of raw IDs (joins Users, Prescriptions and Medications).
-- =====================================================================
CREATE VIEW PatientPrescriptionSummaryView AS
SELECT  u.userName,
        m.medicationName,
        p.prescribedDate,
        p.quantity,
        p.refillCount
FROM    Prescriptions AS p
INNER JOIN Users       AS u ON u.userId = p.userId
INNER JOIN Medications AS m ON m.medicationId = p.medicationId
WHERE   u.userType = 'patient';

DELIMITER $$

-- =====================================================================
-- TRIGGERS: inventory integrity rule
--   "Inventory.quantityAvailable may never be negative."
-- Fires BEFORE the row is written, so a bad INSERT or UPDATE is rejected
-- with a readable message (SQLSTATE 45000) and nothing is stored.
-- The CHECK constraint in schema.sql is a second safety net.
-- =====================================================================
CREATE TRIGGER trg_inventory_before_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
  IF NEW.quantityAvailable IS NULL OR NEW.quantityAvailable < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Inventory rule violated: quantityAvailable cannot be negative.';
  END IF;
END$$

CREATE TRIGGER trg_inventory_before_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
  IF NEW.quantityAvailable IS NULL OR NEW.quantityAvailable < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Inventory rule violated: quantityAvailable cannot be negative.';
  END IF;
END$$

-- =====================================================================
-- PROCEDURE: ProcessSale(prescriptionId, quantitySold)
--
-- 1. Validates quantitySold > 0 and that the prescription exists.
-- 2. START TRANSACTION, then locks the medication's Inventory row
--    (SELECT ... FOR UPDATE) so two sales can't oversell the same stock.
-- 3. Rejects the sale if stock is missing or too low.
-- 4. Inserts one Sales row; saleAmount = quantitySold * unitPrice.
-- 5. Decreases that medication's inventory exactly once.
-- 6. COMMIT, then returns the new saleId, amount and remaining stock.
--
-- Any error after START TRANSACTION (our own SIGNALs, the trigger,
-- a constraint) reaches the EXIT HANDLER, which ROLLBACKs everything
-- and RESIGNALs the original error to the caller. So either both
-- tables change, or neither does.
-- =====================================================================
CREATE PROCEDURE ProcessSale(
  IN p_prescriptionId INT,
  IN p_quantitySold   INT
)
BEGIN
  DECLARE v_medicationId INT DEFAULT NULL;
  DECLARE v_unitPrice    DECIMAL(10,2) DEFAULT NULL;
  DECLARE v_stock        INT DEFAULT NULL;
  DECLARE v_saleAmount   DECIMAL(10,2);
  DECLARE v_saleId       INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  -- Input checks (nothing has changed yet)
  IF p_prescriptionId IS NULL OR p_prescriptionId < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale rejected: a valid prescription ID is required.';
  END IF;

  IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale rejected: quantity sold must be a positive number.';
  END IF;

  SELECT p.medicationId, m.unitPrice
    INTO v_medicationId, v_unitPrice
    FROM Prescriptions AS p
    INNER JOIN Medications AS m ON m.medicationId = p.medicationId
   WHERE p.prescriptionId = p_prescriptionId;

  IF v_medicationId IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale rejected: prescription not found.';
  END IF;

  START TRANSACTION;

    -- Lock this medication's stock row until COMMIT/ROLLBACK.
    SELECT quantityAvailable
      INTO v_stock
      FROM Inventory
     WHERE medicationId = v_medicationId
     FOR UPDATE;

    IF v_stock IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale rejected: no inventory record exists for this medication.';
    END IF;

    IF v_stock < p_quantitySold THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale rejected: insufficient stock for this medication.';
    END IF;

    SET v_saleAmount = p_quantitySold * v_unitPrice;

    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, v_saleAmount);
    SET v_saleId = LAST_INSERT_ID();

    UPDATE Inventory
       SET quantityAvailable = quantityAvailable - p_quantitySold
     WHERE medicationId = v_medicationId;

  COMMIT;

  SELECT v_saleId                     AS saleId,
         v_saleAmount                 AS saleAmount,
         v_stock - p_quantitySold     AS remainingStock;
END$$

-- =====================================================================
-- PROCEDURE: AddOrUpdateUser(userId, userName, contactInfo, userType)
--
-- Parameters
--   p_userId      INT           NULL  -> insert a new user
--                               an ID -> update that existing user
--   p_userName    VARCHAR(45)   required, unique, not blank
--   p_contactInfo VARCHAR(200)  optional
--   p_userType    VARCHAR(20)   'patient' or 'pharmacist'
--
-- Returns one row: userId and action ('inserted' or 'updated').
-- Errors use SQLSTATE 45000 with a readable message.
-- =====================================================================
CREATE PROCEDURE AddOrUpdateUser(
  IN p_userId      INT,
  IN p_userName    VARCHAR(45),
  IN p_contactInfo VARCHAR(200),
  IN p_userType    VARCHAR(20)
)
BEGIN
  DECLARE v_name  VARCHAR(45);
  DECLARE v_type  VARCHAR(20);
  DECLARE v_owner INT DEFAULT NULL;

  SET v_name = TRIM(p_userName);
  SET v_type = LOWER(TRIM(p_userType));

  IF v_name IS NULL OR v_name = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User rejected: username cannot be blank.';
  END IF;

  IF v_type IS NULL OR v_type NOT IN ('patient', 'pharmacist') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User rejected: userType must be patient or pharmacist.';
  END IF;

  -- Who (if anyone) already owns this username?
  SELECT userId INTO v_owner FROM Users WHERE userName = v_name;

  IF p_userId IS NULL THEN
    IF v_owner IS NOT NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User rejected: that username is already taken.';
    END IF;

    INSERT INTO Users (userName, contactInfo, userType)
    VALUES (v_name, NULLIF(TRIM(p_contactInfo), ''), v_type);

    SELECT LAST_INSERT_ID() AS userId, 'inserted' AS action;
  ELSE
    IF NOT EXISTS (SELECT 1 FROM Users WHERE userId = p_userId) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User rejected: no user exists with that ID.';
    END IF;

    IF v_owner IS NOT NULL AND v_owner <> p_userId THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User rejected: that username is already taken.';
    END IF;

    UPDATE Users
       SET userName    = v_name,
           contactInfo = NULLIF(TRIM(p_contactInfo), ''),
           userType    = v_type
     WHERE userId = p_userId;

    SELECT p_userId AS userId, 'updated' AS action;
  END IF;
END$$

DELIMITER ;
