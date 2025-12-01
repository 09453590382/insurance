-- Add approved_by and approved_at columns to claims table
ALTER TABLE claims
  ADD COLUMN approved_by INT NULL AFTER status,
  ADD COLUMN approved_at DATETIME NULL AFTER approved_by;
