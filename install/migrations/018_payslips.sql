-- Payslips: a locked payroll publishes payslips to employees. A locked payroll can be unlocked to correct
-- it (the latest locked month only, with a reason); each person's previous figures are kept here, and the
-- run's revision number goes up, so a corrected payslip shows it was revised.
ALTER TABLE payroll_runs
  ADD COLUMN revision INT UNSIGNED NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN reopen_reason VARCHAR(255) NULL AFTER locked_at;

-- data (encrypted JSON): the item as it was in that revision.
CREATE TABLE payroll_item_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  revision INT UNSIGNED NOT NULL,
  data MEDIUMTEXT NOT NULL,
  reason VARCHAR(255) NULL,
  replaced_by INT UNSIGNED NULL,
  replaced_at DATETIME NOT NULL,
  KEY idx_payroll_history (run_id, user_id),
  CONSTRAINT fk_payroll_history_run FOREIGN KEY (run_id) REFERENCES payroll_runs(id) ON DELETE CASCADE,
  CONSTRAINT fk_payroll_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_payroll_history_by FOREIGN KEY (replaced_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
