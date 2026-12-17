-- Payroll: statutory rules by date, monthly payroll runs and one row per person in each run.

-- Statutory rules (PF, ESI, professional tax, income tax) as dated versions. The version in force on a
-- date is the latest one starting on or before it; a payroll month uses the version in force on its last day.
-- data (plain JSON, not secret): pf, esi, pt (by state) and tax (new and old regime, cess), each section whole.
CREATE TABLE statutory_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  effective_from DATE NOT NULL,
  data TEXT NOT NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_statutory_from (effective_from),
  CONSTRAINT fk_statutory_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO statutory_rules (effective_from, data, note, created_at) VALUES
 ('2025-04-01', '{"pf":{"employee":12.0,"employer":12.0,"ceiling":15000.0,"eps":8.33,"eps_ceiling":15000.0,"edli":0.5,"edli_ceiling":15000.0,"admin":0.5},"esi":{"employee":0.75,"employer":3.25,"limit":21000.0},"pt":{"KA":{"basis":"month","slabs":[[0,0],[25000,200]],"feb":300},"TN":{"basis":"half_year","slabs":[[0,0],[21001,180],[30001,425],[45001,930],[60001,1025],[75001,1250]]}},"tax":{"new":{"std":75000,"rebate_limit":1200000,"rebate_max":60000,"marginal_relief":true,"slabs":[[0,0],[400000,5],[800000,10],[1200000,15],[1600000,20],[2000000,25],[2400000,30]],"surcharge":[[5000000,10],[10000000,15],[20000000,25]]},"old":{"std":50000,"rebate_limit":500000,"rebate_max":12500,"marginal_relief":false,"slabs":[[0,0],[250000,5],[500000,20],[1000000,30]],"surcharge":[[5000000,10],[10000000,15],[20000000,25],[50000000,37]]},"cess":4.0}}', 'FY 2025-26: PF wage ceiling 15,000; Karnataka PT 300 in February', NOW()),
 ('2026-09-17', '{"pf":{"employee":12.0,"employer":12.0,"ceiling":25000.0,"eps":8.33,"eps_ceiling":25000.0,"edli":0.5,"edli_ceiling":25000.0,"admin":0.5},"esi":{"employee":0.75,"employer":3.25,"limit":21000.0},"pt":{"KA":{"basis":"month","slabs":[[0,0],[25000,200]],"feb":300},"TN":{"basis":"half_year","slabs":[[0,0],[21001,180],[30001,425],[45001,930],[60001,1025],[75001,1250]]}},"tax":{"new":{"std":75000,"rebate_limit":1200000,"rebate_max":60000,"marginal_relief":true,"slabs":[[0,0],[400000,5],[800000,10],[1200000,15],[1600000,20],[2000000,25],[2400000,30]],"surcharge":[[5000000,10],[10000000,15],[20000000,25]]},"old":{"std":50000,"rebate_limit":500000,"rebate_max":12500,"marginal_relief":false,"slabs":[[0,0],[250000,5],[500000,20],[1000000,30]],"surcharge":[[5000000,10],[10000000,15],[20000000,25],[50000000,37]]},"cess":4.0}}', 'PF wage ceiling raised to 25,000 (S.O. 5109(E), 17 Sep 2026)', NOW());

-- One payroll run per month. draft: worked out and adjusted; approved: checked (by a second person when
-- Settings asks for it); locked: final, nothing changes.
CREATE TABLE payroll_runs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  month CHAR(7) NOT NULL,
  status ENUM('draft','approved','locked') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  calculated_by INT UNSIGNED NULL,
  calculated_at DATETIME NULL,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  locked_by INT UNSIGNED NULL,
  locked_at DATETIME NULL,
  UNIQUE KEY uq_payroll_month (month),
  CONSTRAINT fk_payroll_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_payroll_calculated_by FOREIGN KEY (calculated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_payroll_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_payroll_locked_by FOREIGN KEY (locked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One person in a run. data (encrypted JSON): paid and unpaid days, the month's component amounts,
-- adjustments (bonus, arrears, recoveries...), an income-tax override, the worked-out PF, ESI, PT, TDS,
-- net pay and employer cost, and warnings. Nothing about pay is stored in plain text.
CREATE TABLE payroll_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  data MEDIUMTEXT NOT NULL,
  warnings TINYINT UNSIGNED NOT NULL DEFAULT 0,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_payroll_item (run_id, user_id),
  CONSTRAINT fk_payroll_item_run FOREIGN KEY (run_id) REFERENCES payroll_runs(id) ON DELETE CASCADE,
  CONSTRAINT fk_payroll_item_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_payroll_item_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
