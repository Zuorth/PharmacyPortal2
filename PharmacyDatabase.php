<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Database access layer. Completed TODO methods + small helper methods.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected views: MedicationInventoryView, PatientPrescriptionSummaryView.
 * Expected procedures: ProcessSale, AddOrUpdateUser (see sql/objects.sql).
 * Uses the schema from the project handout; no real patient information.
 */

/**
 * An error whose message is safe to show to the user
 * (validation failures and business-rule rejections).
 * Any other exception is treated as an internal error: it is logged,
 * and the user only sees a generic message.
 */
class PharmacyException extends RuntimeException
{
}

class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        // Validate the numbers before touching the database.
        if ($quantity < 1) {
            throw new PharmacyException('Quantity must be a positive whole number.');
        }
        if ($medicationId < 1) {
            throw new PharmacyException('Medication ID must be a positive whole number.');
        }

        $patientUserName = trim($patientUserName);
        $dosageInstructions = trim($dosageInstructions);
        if (mb_strlen($dosageInstructions) > 200) {
            throw new PharmacyException('Dosage instructions can be at most 200 characters.');
        }

        // The patient must exist AND be a patient (not a pharmacist).
        $patient = $this->findPatientByUsername($patientUserName);
        if ($patient === null) {
            throw new PharmacyException("No patient with the username \"{$patientUserName}\" exists.");
        }

        // The medication must exist.
        if ($this->findMedicationById($medicationId) === null) {
            throw new PharmacyException("No medication with ID {$medicationId} exists.");
        }

        // Insert with a prepared statement. prescribedDate = NOW();
        // refillCount starts at 0. Inventory is NOT changed here:
        // stock only moves when a sale is processed.
        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions
                 (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
             VALUES (?, ?, NOW(), ?, ?, 0)'
        );
        $userId = (int) $patient['userId'];
        $instructions = $dosageInstructions === '' ? null : $dosageInstructions;
        $stmt->bind_param('iisi', $userId, $medicationId, $instructions, $quantity);
        $stmt->execute();
        $newId = (int) $stmt->insert_id;
        $stmt->close();

        return $newId;
    }

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);
        $userType = strtolower(trim($userType));

        // Allow only 'patient' or 'pharmacist'.
        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new PharmacyException('Role must be either patient or pharmacist.');
        }

        // Reject blank, too-long or oddly formatted usernames.
        if ($userName === '') {
            throw new PharmacyException('Username cannot be blank.');
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,45}$/', $userName)) {
            throw new PharmacyException(
                'Username must be 3-45 characters: letters, numbers, dot, dash or underscore.'
            );
        }
        if (mb_strlen($contactInfo) > 200) {
            throw new PharmacyException('Contact information can be at most 200 characters.');
        }

        // Friendly duplicate check before inserting.
        if ($this->usernameExists($userName)) {
            throw new PharmacyException("The username \"{$userName}\" is already taken.");
        }

        $stmt = $this->connection->prepare(
            'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
        );
        $contact = $contactInfo === '' ? null : $contactInfo;
        $stmt->bind_param('sss', $userName, $contact, $userType);

        try {
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            // 1062 = duplicate key: someone took the name between our check and the insert.
            if ($e->getCode() === 1062) {
                throw new PharmacyException("The username \"{$userName}\" is already taken.");
            }
            throw $e;
        }

        $newId = (int) $stmt->insert_id;
        $stmt->close();
        return $newId;
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                FROM MedicationInventoryView
                ORDER BY medicationName, dosage';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        if ($patientId < 1) {
            throw new PharmacyException('Patient ID must be a positive whole number.');
        }

        // Prescriptions + medication details + how much has been dispensed so far.
        $stmt = $this->connection->prepare(
            'SELECT p.prescriptionId, p.prescribedDate, m.medicationId, m.medicationName,
                    m.dosage, p.dosageInstructions, p.quantity, p.refillCount,
                    COALESCE(SUM(s.quantitySold), 0) AS quantityDispensed
             FROM Prescriptions AS p
             INNER JOIN Users       AS u ON u.userId = p.userId
             INNER JOIN Medications AS m ON m.medicationId = p.medicationId
             LEFT JOIN  Sales       AS s ON s.prescriptionId = p.prescriptionId
             WHERE p.userId = ? AND u.userType = \'patient\'
             GROUP BY p.prescriptionId, p.prescribedDate, m.medicationId, m.medicationName,
                      m.dosage, p.dosageInstructions, p.quantity, p.refillCount
             ORDER BY p.prescribedDate DESC, p.prescriptionId DESC'
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        if ($threshold < 0) {
            throw new PharmacyException('Threshold must be zero or a positive whole number.');
        }

        // "Low stock" = quantityAvailable at or below the threshold.
        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer,
                    i.quantityAvailable, i.lastUpdated
             FROM Medications AS m
             INNER JOIN Inventory AS i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable ASC, m.medicationName'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        if ($prescriptionId < 1) {
            throw new PharmacyException('Prescription ID must be a positive whole number.');
        }
        if ($quantitySold < 1) {
            throw new PharmacyException('Quantity sold must be a positive whole number.');
        }

        $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
        $stmt->bind_param('ii', $prescriptionId, $quantitySold);

        try {
            $stmt->execute();
            // A CALL returns extra result sets; consume them all so the
            // connection is ready for the next query.
            $result = $stmt->get_result();
            if ($result instanceof mysqli_result) {
                $result->free();
            }
            while ($stmt->more_results() && $stmt->next_result()) {
                $extra = $stmt->get_result();
                if ($extra instanceof mysqli_result) {
                    $extra->free();
                }
            }
        } catch (mysqli_sql_exception $e) {
            // SQLSTATE 45000 = a rule signalled by ProcessSale or the inventory trigger.
            // Those messages were written by us and are safe to show.
            // The procedure has already rolled back.
            if ($e->getSqlState() === '45000') {
                throw new PharmacyException($e->getMessage());
            }
            throw $e; // anything else: logged by the controller, generic message shown
        } finally {
            $stmt->close();
        }
    }

    // ------------------------------------------------------------------
    // Helper methods (used by the methods and controller actions above)
    // ------------------------------------------------------------------

    /** Return one medication row, or null if the ID doesn't exist. */
    public function findMedicationById(int $medicationId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT medicationId, medicationName, dosage, manufacturer, unitPrice
             FROM Medications WHERE medicationId = ?'
        );
        $stmt->bind_param('i', $medicationId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** Return a patient by ID (null if missing or not a patient). */
    public function findPatientById(int $patientId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userId = ? AND userType = 'patient'"
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** True if any user (patient or pharmacist) already has this username. */
    public function usernameExists(string $userName): bool
    {
        $stmt = $this->connection->prepare('SELECT 1 FROM Users WHERE userName = ?');
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_row() !== null;
        $stmt->close();
        return $exists;
    }

    /** List of all patients, for dropdowns and the patient-history page. */
    public function getPatients(): array
    {
        $sql = "SELECT userId, userName FROM Users WHERE userType = 'patient' ORDER BY userName";
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** List of all medications, for the add-prescription dropdown. */
    public function getMedications(): array
    {
        $sql = 'SELECT medicationId, medicationName, dosage, unitPrice
                FROM Medications ORDER BY medicationName, dosage';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Details shown around a sale: patient, medication, price and current stock.
     * Returns null if the prescription doesn't exist.
     */
    public function getPrescriptionSaleInfo(int $prescriptionId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT p.prescriptionId, u.userName, m.medicationId, m.medicationName, m.dosage,
                    m.unitPrice, p.quantity AS prescribedQuantity,
                    COALESCE(i.quantityAvailable, 0) AS quantityAvailable
             FROM Prescriptions AS p
             INNER JOIN Users       AS u ON u.userId = p.userId
             INNER JOIN Medications AS m ON m.medicationId = p.medicationId
             LEFT JOIN  Inventory   AS i ON i.medicationId = m.medicationId
             WHERE p.prescriptionId = ?'
        );
        $stmt->bind_param('i', $prescriptionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** Most recent sales, newest first (shown on the Process Sale page). */
    public function getRecentSales(int $limit = 10): array
    {
        $limit = max(1, min($limit, 100));
        $stmt = $this->connection->prepare(
            'SELECT s.saleId, s.saleDate, s.prescriptionId, u.userName, m.medicationName,
                    s.quantitySold, s.saleAmount
             FROM Sales AS s
             INNER JOIN Prescriptions AS p ON p.prescriptionId = s.prescriptionId
             INNER JOIN Users         AS u ON u.userId = p.userId
             INNER JOIN Medications   AS m ON m.medicationId = p.medicationId
             ORDER BY s.saleDate DESC, s.saleId DESC
             LIMIT ?'
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
