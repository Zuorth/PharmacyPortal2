-- =====================================================================
-- CIS 344 Final Project - Pharmacy Portal 2.0
-- schema.sql : database + the five tables with keys and constraints
--
-- Run order:  1) schema.sql   2) objects.sql   3) seed.sql
-- Tested on MariaDB 10.4+ (XAMPP) and MySQL 8.0.16+.
-- Re-running this file drops and recreates every table (all data is lost).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pharmacy_portal_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacy_portal_db;

-- Drop in reverse dependency order so foreign keys don't block the drop.
DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;

-- ---------------------------------------------------------------------
-- Users: patients and pharmacists share one table, told apart by userType.
-- ---------------------------------------------------------------------
CREATE TABLE Users (
  userId      INT           NOT NULL AUTO_INCREMENT,
  userName    VARCHAR(45)   NOT NULL,
  contactInfo VARCHAR(200)  NULL,
  userType    ENUM('patient','pharmacist') NOT NULL,
  PRIMARY KEY (userId),
  CONSTRAINT uq_users_userName UNIQUE (userName),
  CONSTRAINT chk_users_userName_not_blank CHECK (CHAR_LENGTH(TRIM(userName)) > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Medications. unitPrice is the documented pricing mechanism:
--   Sales.saleAmount = quantitySold * Medications.unitPrice
-- (calculated inside ProcessSale at the moment of sale).
-- ---------------------------------------------------------------------
CREATE TABLE Medications (
  medicationId   INT            NOT NULL AUTO_INCREMENT,
  medicationName VARCHAR(45)    NOT NULL,
  dosage         VARCHAR(45)    NOT NULL,
  manufacturer   VARCHAR(100)   NULL,
  unitPrice      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  PRIMARY KEY (medicationId),
  CONSTRAINT uq_medications_name_dosage UNIQUE (medicationName, dosage),
  CONSTRAINT chk_medications_price CHECK (unitPrice >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Prescriptions: one patient, one medication.
-- Creating a prescription does NOT touch inventory; stock only moves
-- when a sale is processed.
-- ---------------------------------------------------------------------
CREATE TABLE Prescriptions (
  prescriptionId     INT          NOT NULL AUTO_INCREMENT,
  userId             INT          NOT NULL,
  medicationId       INT          NOT NULL,
  prescribedDate     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dosageInstructions VARCHAR(200) NULL,
  quantity           INT          NOT NULL,
  refillCount        INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (prescriptionId),
  CONSTRAINT fk_prescriptions_user
    FOREIGN KEY (userId) REFERENCES Users(userId)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_prescriptions_medication
    FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_prescriptions_quantity CHECK (quantity > 0),
  CONSTRAINT chk_prescriptions_refills  CHECK (refillCount >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Inventory: exactly one stock row per medication (UNIQUE medicationId),
-- so a sale always decreases a single, unambiguous row.
-- ---------------------------------------------------------------------
CREATE TABLE Inventory (
  inventoryId       INT       NOT NULL AUTO_INCREMENT,
  medicationId      INT       NOT NULL,
  quantityAvailable INT       NOT NULL DEFAULT 0,
  lastUpdated       DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (inventoryId),
  CONSTRAINT uq_inventory_medication UNIQUE (medicationId),
  CONSTRAINT fk_inventory_medication
    FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_inventory_nonnegative CHECK (quantityAvailable >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Sales: one row per dispensing event against a prescription.
-- ---------------------------------------------------------------------
CREATE TABLE Sales (
  saleId         INT            NOT NULL AUTO_INCREMENT,
  prescriptionId INT            NOT NULL,
  saleDate       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  quantitySold   INT            NOT NULL,
  saleAmount     DECIMAL(10,2)  NOT NULL,
  PRIMARY KEY (saleId),
  CONSTRAINT fk_sales_prescription
    FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_sales_quantity CHECK (quantitySold > 0),
  CONSTRAINT chk_sales_amount   CHECK (saleAmount >= 0)
) ENGINE=InnoDB;

-- Helpful indexes for the joins used by the PHP pages and views.
CREATE INDEX idx_prescriptions_user_date ON Prescriptions (userId, prescribedDate);
CREATE INDEX idx_sales_prescription      ON Sales (prescriptionId);
