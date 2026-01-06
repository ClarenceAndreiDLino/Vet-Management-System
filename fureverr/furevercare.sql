-- Create database
CREATE DATABASE IF NOT EXISTS furevercare
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE furevercare;

-- Users
CREATE TABLE IF NOT EXISTS user (
  UserID INT AUTO_INCREMENT PRIMARY KEY,
  Name VARCHAR(50) NOT NULL,
  Email VARCHAR(50) NOT NULL UNIQUE,
  Password VARCHAR(255) NOT NULL,
  Role ENUM('SuperAdmin','Doctor','User') DEFAULT 'User',
  CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Pets (used by patients.php and index.php)
CREATE TABLE IF NOT EXISTS pet (
  PetID INT AUTO_INCREMENT PRIMARY KEY,
  Name VARCHAR(80) NOT NULL,
  Species VARCHAR(40) NOT NULL,
  Age VARCHAR(20) NOT NULL,
  Gender VARCHAR(10) NOT NULL,
  OwnerName VARCHAR(80) NULL,
  INDEX idx_pet_owner (OwnerName)
) ENGINE=InnoDB;

-- Appointments (used by client_appointments.php, doctor_appointments.php, doctor_dashboard.php)
CREATE TABLE IF NOT EXISTS appointments (
  AppointmentID INT AUTO_INCREMENT PRIMARY KEY,
  ClientName VARCHAR(80) NOT NULL,
  PetName VARCHAR(80) NOT NULL,
  Species VARCHAR(40) NOT NULL,
  ScheduledAt DATETIME NOT NULL,
  Status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
  CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_appointments_client (ClientName),
  INDEX idx_appointments_when (ScheduledAt),
  INDEX idx_appointments_status (Status)
) ENGINE=InnoDB;

-- Optional Patients table (referenced in doctor_dashboard.php)
CREATE TABLE IF NOT EXISTS patients (
  PatientID INT AUTO_INCREMENT PRIMARY KEY,
  PetName VARCHAR(80) NOT NULL,
  Species VARCHAR(40) NOT NULL,
  Breed VARCHAR(40),
  Age INT,
  OwnerName VARCHAR(80) NOT NULL,
  OwnerContact VARCHAR(20),
  LastVisit DATE,
  Notes TEXT,
  CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_patients_owner (OwnerName),
  INDEX idx_patients_pet (PetName)
) ENGINE=InnoDB;

-- Invoices (used by invoices.php)
CREATE TABLE IF NOT EXISTS invoices (
  InvoiceID INT AUTO_INCREMENT PRIMARY KEY,
  ClientName VARCHAR(80) NOT NULL,
  PetName VARCHAR(80) NOT NULL,
  Service VARCHAR(100) NOT NULL,
  Amount DECIMAL(10,2) NOT NULL,
  Status ENUM('Pending','Paid','Overdue') DEFAULT 'Pending',
  DueDate DATE NOT NULL,
  CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_invoices_client (ClientName),
  INDEX idx_invoices_status (Status),
  INDEX idx_invoices_duedate (DueDate)
) ENGINE=InnoDB;

-- Optional: seed a few demo rows (safe to remove if you prefer empty tables)
INSERT INTO pet (Name, Species, Age, Gender) VALUES
  ('Buddy','Dog','3','Male'),
  ('Whiskers','Cat','2','Female')
ON DUPLICATE KEY UPDATE Name=VALUES(Name);

INSERT INTO appointments (ClientName, PetName, Species, ScheduledAt, Status) VALUES
  ('Mrs. Johnson','Buddy','Dog','2025-09-20 10:00:00','Pending'),
  ('Mr. Davis','Whiskers','Cat','2025-09-20 11:00:00','Pending')
ON DUPLICATE KEY UPDATE ScheduledAt=VALUES(ScheduledAt);

-- Add SuperAdmin user with password: 4dm1nPa$$word1
INSERT INTO user (Name, Email, Password, Role) VALUES
  ('SuperAdmin', 'superadmin@furevercare.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SuperAdmin')
ON DUPLICATE KEY UPDATE Name=VALUES(Name);

-- Migration: Add SuperAdmin role to existing databases
-- This will update the ENUM to include SuperAdmin if it doesn't exist
ALTER TABLE user MODIFY COLUMN Role ENUM('SuperAdmin','Admin','Doctor','User') DEFAULT 'User';
