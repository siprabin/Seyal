-- Phase 8: Gulf pack. Whether a person is a national of the company's country (contributions such as UAE pension
-- and Saudi GOSI annuities apply to nationals only) and why they left (Saudi end-of-service gratuity depends on it).
ALTER TABLE hr_employment
  ADD COLUMN is_national TINYINT(1) NULL AFTER esi_applicable,
  ADD COLUMN exit_reason VARCHAR(20) NULL AFTER exit_date;
