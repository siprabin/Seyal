-- Loans and salary advances: an employee asks (or HR adds one), HR approves it with a repayment plan (monthly instalment
-- and the first month), marks it paid out, and it is then taken back from the salary in each payroll until repaid.
-- loan_repayments: what was repaid. Payroll repayments are written when a payroll is locked (replaced if it is corrected
-- and locked again); manual ones when the person pays back directly; a waiver writes off the rest.
CREATE TABLE loans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('loan','advance') NOT NULL DEFAULT 'loan',
  amount DECIMAL(14,3) NOT NULL,
  currency CHAR(3) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  installments SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  installment DECIMAL(14,3) NOT NULL DEFAULT 0,
  start_month CHAR(7) NULL,
  status ENUM('pending','approved','active','closed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  paid_out_on DATE NULL,
  paid_out_by INT UNSIGNED NULL,
  paid_out_note VARCHAR(255) NULL,
  closed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_loan_user (user_id, status),
  KEY idx_loan_status (status),
  CONSTRAINT fk_loan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_loan_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_loan_payer FOREIGN KEY (paid_out_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_loan_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE loan_repayments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loan_id INT UNSIGNED NOT NULL,
  kind ENUM('payroll','manual','waiver') NOT NULL,
  amount DECIMAL(14,3) NOT NULL,
  paid_on DATE NOT NULL,
  payroll_run_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_lrp_loan (loan_id),
  UNIQUE KEY uq_lrp_run (payroll_run_id, loan_id),
  CONSTRAINT fk_lrp_loan FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
  CONSTRAINT fk_lrp_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id) ON DELETE CASCADE,
  CONSTRAINT fk_lrp_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
