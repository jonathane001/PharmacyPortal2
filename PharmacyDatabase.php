<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Database access layer.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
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
        if ($quantity < 1) {
            throw new Exception('Quantity must be a positive number.');
        }
        if ($medicationId < 1) {
            throw new Exception('Medication ID must be a positive number.');
        }

        // Has to be a real patient, not a pharmacist
        $patient = $this->findPatientByUsername(trim($patientUserName));
        if (!$patient) {
            throw new Exception('No patient found with that username.');
        }

        if (!$this->medicationExists($medicationId)) {
            throw new Exception('No medication found with that ID.');
        }

        // Stock only goes down when a sale is processed
        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
             VALUES (?, ?, NOW(), ?, ?, 0)'
        );
        $userId = (int) $patient['userId'];
        $stmt->bind_param('iisi', $userId, $medicationId, $dosageInstructions, $quantity);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        return $newId;
    }

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);

        // Only allow the two roles the database accepts
        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new Exception('Role must be patient or pharmacist.');
        }
        if ($userName === '') {
            throw new Exception('Username cannot be blank.');
        }

        // Username must not already exist
        $stmt = $this->connection->prepare('SELECT userId FROM Users WHERE userName = ?');
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($taken) {
            throw new Exception('That username is already taken.');
        }

        $stmt = $this->connection->prepare('INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $userName, $contactInfo, $userType);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        return $newId;
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                FROM MedicationInventoryView
                ORDER BY medicationName';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        if ($patientId < 1) {
            throw new Exception('Patient ID must be a positive number.');
        }

        // Newest first
        $stmt = $this->connection->prepare(
            "SELECT p.prescriptionId, m.medicationName, m.dosage, p.prescribedDate,
                    p.dosageInstructions, p.quantity, p.refillCount
             FROM Prescriptions p
             JOIN Users       u ON u.userId       = p.userId
             JOIN Medications m ON m.medicationId = p.medicationId
             WHERE p.userId = ? AND u.userType = 'patient'
             ORDER BY p.prescribedDate DESC"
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
            throw new Exception('Threshold cannot be negative.');
        }

        // Anything at or below the threshold
        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer, i.quantityAvailable
             FROM Medications m
             JOIN Inventory i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): array
    {
        if ($prescriptionId < 1) {
            throw new Exception('Prescription ID must be a positive number.');
        }
        if ($quantitySold < 1) {
            throw new Exception('Quantity sold must be a positive number.');
        }

        // The procedure does the transaction and the rollback
        $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
        $stmt->bind_param('ii', $prescriptionId, $quantitySold);
        try {
            $stmt->execute();
            $sale = $stmt->get_result()->fetch_assoc();

            // Clears the extra results a CALL sends back
            while ($stmt->more_results()) {
                $stmt->next_result();
            }
        } catch (mysqli_sql_exception $e) {
            // 45000 means the message came from the procedure
            if ($e->getSqlState() === '45000') {
                throw new Exception($e->getMessage());
            }
            throw $e;
        }
        $stmt->close();

        return $sale;
    }

    // Helpers used by the pages

    public function medicationExists(int $medicationId): bool
    {
        $stmt = $this->connection->prepare('SELECT medicationId FROM Medications WHERE medicationId = ?');
        $stmt->bind_param('i', $medicationId);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (bool) $found;
    }

    // Last 10 sales
    public function getRecentSales(): array
    {
        $sql = 'SELECT s.saleId, s.prescriptionId, m.medicationName, s.saleDate, s.quantitySold, s.saleAmount
                FROM Sales s
                JOIN Prescriptions p ON p.prescriptionId = s.prescriptionId
                JOIN Medications   m ON m.medicationId   = p.medicationId
                ORDER BY s.saleId DESC
                LIMIT 10';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
}
