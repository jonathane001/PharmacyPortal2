-- Pharmacy Portal 2.0
-- CIS 344 Fall 2026 - Jonathan Echavarria

DROP DATABASE IF EXISTS pharmacy_portal_db;
CREATE DATABASE pharmacy_portal_db;
USE pharmacy_portal_db;

-- Patients and pharmacists
CREATE TABLE Users (
    userId      INT AUTO_INCREMENT PRIMARY KEY,
    userName    VARCHAR(45)  NOT NULL UNIQUE,
    contactInfo VARCHAR(200),
    userType    ENUM('patient', 'pharmacist') NOT NULL
);

-- Medications. price is per unit
CREATE TABLE Medications (
    medicationId   INT AUTO_INCREMENT PRIMARY KEY,
    medicationName VARCHAR(45)  NOT NULL,
    dosage         VARCHAR(45)  NOT NULL,
    manufacturer   VARCHAR(100),
    price          DECIMAL(8,2) NOT NULL
);

-- A medication prescribed to a patient
CREATE TABLE Prescriptions (
    prescriptionId     INT AUTO_INCREMENT PRIMARY KEY,
    userId             INT NOT NULL,
    medicationId       INT NOT NULL,
    prescribedDate     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dosageInstructions VARCHAR(200),
    quantity           INT NOT NULL,
    refillCount        INT NOT NULL DEFAULT 0,
    FOREIGN KEY (userId)       REFERENCES Users(userId),
    FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
    CHECK (quantity > 0)
);

-- Stock for each medication
CREATE TABLE Inventory (
    inventoryId       INT AUTO_INCREMENT PRIMARY KEY,
    medicationId      INT NOT NULL UNIQUE,
    quantityAvailable INT NOT NULL DEFAULT 0,
    lastUpdated       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
    CHECK (quantityAvailable >= 0)
);

-- One row per sale
CREATE TABLE Sales (
    saleId         INT AUTO_INCREMENT PRIMARY KEY,
    prescriptionId INT NOT NULL,
    saleDate       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold   INT NOT NULL,
    saleAmount     DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId),
    CHECK (quantitySold > 0)
);

-- Views, trigger and stored procedures

-- Every medication with how many are in stock
CREATE VIEW MedicationInventoryView AS
SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer, i.quantityAvailable
FROM Medications m
JOIN Inventory i ON i.medicationId = m.medicationId;

-- Each patient's prescriptions
CREATE VIEW PatientPrescriptionSummaryView AS
SELECT u.userName, m.medicationName, p.prescribedDate, p.quantity, p.refillCount
FROM Prescriptions p
JOIN Users       u ON u.userId       = p.userId
JOIN Medications m ON m.medicationId = p.medicationId
WHERE u.userType = 'patient';

DELIMITER //

-- Inventory rule: quantityAvailable can never go below 0
CREATE TRIGGER trg_inventory_no_negative
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory quantity cannot be negative.';
    END IF;
END //

-- Records a sale and lowers stock in one transaction. If a step fails, it all gets undone.
-- saleAmount = quantitySold * Medications.price
CREATE PROCEDURE ProcessSale(IN p_prescriptionId INT, IN p_quantitySold INT)
BEGIN
    DECLARE v_medicationId INT DEFAULT NULL;
    DECLARE v_price        DECIMAL(8,2);
    DECLARE v_available    INT DEFAULT NULL;

    -- On any error: undo everything, then send the error back to PHP
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Quantity sold must be a positive number.';
    END IF;

    START TRANSACTION;

    -- 1. Find the prescription and the price of its medication
    SELECT p.medicationId, m.price INTO v_medicationId, v_price
    FROM Prescriptions p
    JOIN Medications m ON m.medicationId = p.medicationId
    WHERE p.prescriptionId = p_prescriptionId;

    IF v_medicationId IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Prescription not found.';
    END IF;

    -- 2. Stock check
    SELECT quantityAvailable INTO v_available
    FROM Inventory
    WHERE medicationId = v_medicationId;

    IF v_available IS NULL OR v_available < p_quantitySold THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient inventory for this sale.';
    END IF;

    -- 3. Save the sale
    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, p_quantitySold * v_price);

    -- 4. Take the stock out
    UPDATE Inventory
    SET quantityAvailable = quantityAvailable - p_quantitySold, lastUpdated = NOW()
    WHERE medicationId = v_medicationId;

    COMMIT;

    SELECT saleId, saleAmount FROM Sales WHERE saleId = LAST_INSERT_ID();
END //

-- Add a new user or update one that already exists.
-- p_userId:      NULL adds a new user, an existing id updates that user
-- p_userName:    required, can't be used by another user
-- p_contactInfo: optional
-- p_userType:    'patient' or 'pharmacist'
CREATE PROCEDURE AddOrUpdateUser(
    IN p_userId      INT,
    IN p_userName    VARCHAR(45),
    IN p_contactInfo VARCHAR(200),
    IN p_userType    VARCHAR(20)
)
BEGIN
    IF p_userType NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User type must be patient or pharmacist.';
    END IF;

    IF EXISTS (SELECT 1 FROM Users WHERE userName = p_userName AND (p_userId IS NULL OR userId <> p_userId)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username already exists.';
    END IF;

    IF p_userId IS NULL THEN
        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (p_userName, p_contactInfo, p_userType);
    ELSE
        UPDATE Users
        SET userName = p_userName, contactInfo = p_contactInfo, userType = p_userType
        WHERE userId = p_userId;
    END IF;

    SELECT * FROM Users WHERE userName = p_userName;
END //

DELIMITER ;

-- Sample data (all names and contact info are made up)

INSERT INTO Users (userName, contactInfo, userType) VALUES
('edward',       'edward@example.com, 718-555-0101',      'patient'),
('robert',       'robert@example.com, 347-555-0102',      'patient'),
('pharm_lee',    'lee@pharmacy.example, 718-555-0201',    'pharmacist'),
('pharm_garcia', 'garcia@pharmacy.example, 718-555-0202', 'pharmacist');

INSERT INTO Medications (medicationName, dosage, manufacturer, price) VALUES
('Amoxicillin',  '500 mg', 'Fictional Pharma Inc.',  0.50),
('Lisinopril',   '10 mg',  'Sample Labs LLC',        0.35),
('Metformin',    '850 mg', 'Demo Medical Co.',       0.25),
('Atorvastatin', '20 mg',  'Classroom Health Corp.', 0.80);

-- Atorvastatin is kept low for the low stock page
INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
(1, 100),
(2, 50),
(3, 200),
(4, 8);

INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
(1, 1, '2026-10-01 09:15:00', 'Take 1 capsule every 8 hours for 10 days', 30, 0),
(2, 2, '2026-10-10 14:30:00', 'Take 1 tablet daily in the morning',       30, 2),
(2, 3, '2026-10-20 11:00:00', 'Take 1 tablet twice daily with meals',     60, 3),
(1, 4, '2026-11-05 16:45:00', 'Take 1 tablet at bedtime',                 30, 1);

-- saleAmount = quantitySold * price
INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
(1, '2026-10-01 10:00:00', 30, 15.00),
(2, '2026-10-10 15:00:00', 30, 10.50),
(3, '2026-10-20 12:00:00', 60, 15.00);
