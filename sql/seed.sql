-- =====================================================================
-- CIS 344 Final Project - Pharmacy Portal 2.0
-- seed.sql : fictional demonstration data
--
-- Run after schema.sql and objects.sql.
-- ALL names, contacts and prescriptions are made up. No real patients.
-- =====================================================================
USE pharmacy_portal_db;

-- Users: 4 patients + 2 pharmacists (IDs 1-6)
INSERT INTO Users (userName, contactInfo, userType) VALUES
  ('jdoe',        'jdoe@example.com | 555-0101',            'patient'),
  ('mrivera',     'mrivera@example.com | 555-0102',         'patient'),
  ('kchen',       'kchen@example.com | 555-0103',           'patient'),
  ('aokafor',     'aokafor@example.com | 555-0104',         'patient'),
  ('pharm_lopez', 'lopez@pharmacy.example | ext. 201',      'pharmacist'),
  ('pharm_nguyen','nguyen@pharmacy.example | ext. 202',     'pharmacist');

-- Medications (IDs 1-6). unitPrice drives saleAmount.
INSERT INTO Medications (medicationName, dosage, manufacturer, unitPrice) VALUES
  ('Amoxicillin',  '500 mg capsule', 'Fictional Pharma Inc.',  0.45),
  ('Lisinopril',   '10 mg tablet',   'Demo Generics LLC',      0.30),
  ('Metformin',    '850 mg tablet',  'Sample Labs Co.',        0.25),
  ('Atorvastatin', '20 mg tablet',   'Fictional Pharma Inc.',  0.60),
  ('Albuterol',    '90 mcg inhaler', 'Breathe Demo Corp.',    24.99),
  ('Ibuprofen',    '400 mg tablet',  'Demo Generics LLC',      0.10);

-- Inventory: one row per medication.
-- Albuterol (5) and Atorvastatin (8) are deliberately low, for the
-- low-stock page and the insufficient-stock sale demo.
INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
  (1, 500),
  (2, 300),
  (3, 250),
  (4,   8),
  (5,   5),
  (6, 1000);

-- Prescriptions (IDs 1-7). Dates are spread out so "newest first" is visible.
-- Creating these does NOT change Inventory.
INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
  (1, 1, '2026-09-02 09:15:00', 'Take 1 capsule 3 times daily for 10 days', 30, 0),
  (1, 6, '2026-10-14 14:30:00', 'Take 1 tablet every 6 hours as needed',   20, 1),
  (2, 2, '2026-10-01 10:00:00', 'Take 1 tablet once daily in the morning', 30, 3),
  (2, 4, '2026-11-05 11:45:00', 'Take 1 tablet at bedtime',                30, 2),
  (3, 3, '2026-09-20 08:30:00', 'Take 1 tablet twice daily with meals',    60, 5),
  (3, 5, '2026-11-10 16:20:00', '2 puffs every 4-6 hours as needed',        2, 1),
  (4, 6, '2026-11-18 13:05:00', 'Take 1 tablet with food, max 3 per day',  15, 0);

-- Past sales. Inventory above already reflects the stock left after these.
-- saleAmount = quantitySold * unitPrice, matching ProcessSale's rule.
INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
  (1, '2026-09-02 10:00:00', 30,  13.50),   -- 30 x 0.45
  (3, '2026-10-01 10:30:00', 30,   9.00),   -- 30 x 0.30
  (5, '2026-09-20 09:00:00', 60,  15.00);   -- 60 x 0.25
