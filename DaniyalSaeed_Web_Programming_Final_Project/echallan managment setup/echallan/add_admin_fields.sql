-- ============================================================
--  Migration — ONLY needed if you already created the database
--  with the OLD echallan_db.sql (before admin sign-up was added).
--
--  Run this in phpMyAdmin → SQL tab (database: echallan_db).
--  If you are setting up fresh, just run the new echallan_db.sql —
--  it already has these columns, and you do NOT need this file.
--
--  If MySQL says "Duplicate column name", that column already
--  exists — just ignore that error and continue.
-- ============================================================
USE echallan_db;

ALTER TABLE users ADD COLUMN batch_no VARCHAR(20) NULL AFTER vehicle_category;
ALTER TABLE users ADD COLUMN email VARCHAR(100) NULL AFTER batch_no;
