-- Expense claims: an employee claims back money spent for work (with a receipt); their manager or HR approves it, and it is
-- paid in the next payroll (as a reimbursement that is not taxed) or directly, e.g. by bank transfer.
-- payroll_run_id: the payroll that pays it (set when the payroll is worked out; freed if that payroll is deleted).
-- The receipt is stored encrypted in uploads/expenses, like employee documents.
CREATE TABLE expense_claims (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  expense_date DATE NOT NULL,
  category VARCHAR(60) NOT NULL,
  description VARCHAR(500) NOT NULL,
  amount DECIMAL(14,3) NOT NULL,
  currency CHAR(3) NOT NULL,
  status ENUM('pending','approved','rejected','paid','cancelled') NOT NULL DEFAULT 'pending',
  receipt_stored VARCHAR(64) NULL,
  receipt_name VARCHAR(255) NULL,
  receipt_mime VARCHAR(60) NULL,
  approver_id INT UNSIGNED NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  payroll_run_id INT UNSIGNED NULL,
  paid_by INT UNSIGNED NULL,
  paid_at DATETIME NULL,
  paid_note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_ec_user (user_id, expense_date),
  KEY idx_ec_status (status, approver_id),
  KEY idx_ec_run (payroll_run_id),
  CONSTRAINT fk_ec_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ec_approver FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ec_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ec_payer FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ec_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ec_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
