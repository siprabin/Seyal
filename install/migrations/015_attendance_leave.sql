-- Attendance and leave: holidays calendar, leave types, leave requests with approval,
-- a leave ledger (every credit and debit, so balances can be audited), attendance corrections,
-- HR overrides on the monthly sheet, and month locks.

-- Holidays move from the "holidays" text setting into this table (moved once by holidays_backfill() in app/attendance.php).
CREATE TABLE holidays (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  holiday_date DATE NOT NULL,
  name VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_holiday_date (holiday_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- accrual: yearly (whole quota at the start of the leave year, pro-rated for joiners),
-- monthly (quota / 12 each month) or none (only what HR adds by hand).
CREATE TABLE leave_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL,
  name VARCHAR(60) NOT NULL,
  is_paid TINYINT(1) NOT NULL DEFAULT 1,
  yearly_quota DECIMAL(6,2) NOT NULL DEFAULT 0,
  accrual ENUM('yearly','monthly','none') NOT NULL DEFAULT 'yearly',
  carry_forward_max DECIMAL(6,2) NOT NULL DEFAULT 0,
  allow_half_day TINYINT(1) NOT NULL DEFAULT 1,
  -- is_work: a working day away (e.g. work from home): the day is still started and closed and counts as present.
  is_work TINYINT(1) NOT NULL DEFAULT 0,
  -- monthly_limit: most days a person can take in one calendar month (0 = no limit).
  monthly_limit DECIMAL(5,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_leave_type_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO leave_types (code, name, is_paid, yearly_quota, accrual, carry_forward_max, allow_half_day, sort_order, created_at) VALUES
 ('CL', 'Casual leave', 1, 12, 'yearly', 0, 1, 1, NOW()),
 ('SL', 'Sick leave', 1, 12, 'yearly', 0, 1, 2, NOW()),
 ('EL', 'Earned leave', 1, 15, 'monthly', 30, 0, 3, NOW()),
 ('LOP', 'Loss of pay', 0, 0, 'none', 0, 1, 4, NOW());

-- half_day: none, first or second (only for a one-day request). days: working days asked for (0.5 for a half day).
CREATE TABLE leave_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  leave_type_id INT UNSIGNED NOT NULL,
  from_date DATE NOT NULL,
  to_date DATE NOT NULL,
  half_day ENUM('none','first','second') NOT NULL DEFAULT 'none',
  days DECIMAL(6,2) NOT NULL,
  reason TEXT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  approver_id INT UNSIGNED NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_lr_user (user_id, from_date),
  KEY idx_lr_status (status, approver_id),
  CONSTRAINT fk_lr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_lr_type FOREIGN KEY (leave_type_id) REFERENCES leave_types(id),
  CONSTRAINT fk_lr_approver FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_lr_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_lr_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Balance = SUM(days) for a person, type and leave year. Rows are only added, never changed.
-- kind: accrual, carry (from the previous year), taken (negative), cancel (gives taken days back), adjust (by HR).
-- period: the year ("2027") or month ("2027-03") an accrual or carry is for, so the job never credits twice.
CREATE TABLE leave_ledger (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  leave_type_id INT UNSIGNED NOT NULL,
  leave_year SMALLINT UNSIGNED NOT NULL,
  kind ENUM('accrual','carry','taken','cancel','adjust') NOT NULL,
  period VARCHAR(7) NULL,
  days DECIMAL(6,2) NOT NULL,
  request_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_ll_period (user_id, leave_type_id, kind, period),
  KEY idx_ll_balance (user_id, leave_type_id, leave_year),
  CONSTRAINT fk_ll_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ll_type FOREIGN KEY (leave_type_id) REFERENCES leave_types(id),
  CONSTRAINT fk_ll_request FOREIGN KEY (request_id) REFERENCES leave_requests(id) ON DELETE SET NULL,
  CONSTRAINT fk_ll_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A day on approved leave: which type, which request, and the half (first/second) for a half day.
ALTER TABLE work_days
  ADD COLUMN leave_type_id INT UNSIGNED NULL AFTER status,
  ADD COLUMN leave_request_id INT UNSIGNED NULL AFTER leave_type_id,
  ADD COLUMN leave_half VARCHAR(6) NULL AFTER leave_request_id,
  ADD CONSTRAINT fk_wd_leave_type FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_wd_leave_request FOREIGN KEY (leave_request_id) REFERENCES leave_requests(id) ON DELETE SET NULL;

-- "I forgot to start / close my day": the person asks, their manager (or HR) approves.
CREATE TABLE attendance_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  start_time TIME NOT NULL,
  close_time TIME NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  approver_id INT UNSIGNED NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_ar_user (user_id, work_date),
  KEY idx_ar_status (status, approver_id),
  CONSTRAINT fk_ar_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ar_approver FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ar_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- HR's correction of one cell on the monthly attendance sheet (P, HD or A); wins over what was recorded.
CREATE TABLE attendance_overrides (
  user_id INT UNSIGNED NOT NULL,
  att_date DATE NOT NULL,
  code VARCHAR(4) NOT NULL,
  note VARCHAR(255) NULL,
  set_by INT UNSIGNED NULL,
  set_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, att_date),
  CONSTRAINT fk_ao_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ao_setter FOREIGN KEY (set_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A locked month ("2027-03") is final for payroll: nobody can change its days, leave or corrections.
CREATE TABLE attendance_locks (
  month CHAR(7) NOT NULL PRIMARY KEY,
  locked_by INT UNSIGNED NULL,
  locked_at DATETIME NOT NULL,
  CONSTRAINT fk_al_user FOREIGN KEY (locked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
