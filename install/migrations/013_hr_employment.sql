-- Employment details in a plain (not encrypted) table, so payroll can filter by joining and exit dates.
-- Employee ID, joining date, type, location, probation, confirmation and last working day move here
-- from the encrypted hr_details rows (moved once by hr_employment_backfill() in app/hr.php).
-- New: professional tax state, and whether the person is on payroll, PF and ESI.
CREATE TABLE hr_employment (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  employee_code VARCHAR(30) NULL,
  joining_date DATE NULL,
  employment_type VARCHAR(20) NULL,
  work_location VARCHAR(100) NULL,
  probation_end DATE NULL,
  confirmation_date DATE NULL,
  exit_date DATE NULL,
  pt_state VARCHAR(4) NULL,
  on_payroll TINYINT(1) NULL,
  pf_applicable TINYINT(1) NULL,
  esi_applicable TINYINT(1) NULL,
  updated_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  UNIQUE KEY uq_hr_employment_code (employee_code),
  KEY idx_hr_employment_dates (joining_date, exit_date),
  CONSTRAINT fk_hr_employment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hr_employment_editor FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
