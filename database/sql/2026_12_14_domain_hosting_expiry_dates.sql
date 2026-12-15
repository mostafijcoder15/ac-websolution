-- ============================================================
-- Domain & Hosting: separate expiry dates for domain vs hosting
-- Table: domain_hosting_managements
-- Date: 2026-12-14
-- ------------------------------------------------------------
-- NOTE: column order does not matter for the app. If you want the
-- new columns to sit next to the old ones, append AFTER clauses:
--   ... ADD COLUMN `domain_registration_date` DATE NULL AFTER `service_type_remarks`
-- (only safe if `service_type_remarks` exists on that server)
-- ============================================================

-- 0) BACKUP FIRST (do not skip)
CREATE TABLE `domain_hosting_managements_backup_20261214` AS
SELECT * FROM `domain_hosting_managements`;


-- 1) ADD the four date columns
ALTER TABLE `domain_hosting_managements`
  ADD COLUMN `domain_registration_date`  DATE NULL DEFAULT NULL,
  ADD COLUMN `domain_expire_date`        DATE NULL DEFAULT NULL,
  ADD COLUMN `hosting_registration_date` DATE NULL DEFAULT NULL,
  ADD COLUMN `hosting_expire_date`       DATE NULL DEFAULT NULL;


-- 2) BACKFILL the old single date pair into the matching service
--    (hosting rows -> hosting_*, everything else -> domain_*)
UPDATE `domain_hosting_managements`
SET `hosting_registration_date` = `registration_date`,
    `hosting_expire_date`       = `expire_date`
WHERE `service_type` = 'hosting';

UPDATE `domain_hosting_managements`
SET `domain_registration_date` = `registration_date`,
    `domain_expire_date`       = `expire_date`
WHERE `service_type` IS NULL OR `service_type` <> 'hosting';


-- 3) VERIFY before dropping the old columns
--    every row's old dates must appear in one of the new pairs
SELECT `id`, `service_type`,
       `registration_date`, `expire_date`,
       `domain_registration_date`, `domain_expire_date`,
       `hosting_registration_date`, `hosting_expire_date`
FROM `domain_hosting_managements`;

SELECT COUNT(*) AS not_backfilled
FROM `domain_hosting_managements`
WHERE `expire_date` IS NOT NULL
  AND `domain_expire_date` IS NULL
  AND `hosting_expire_date` IS NULL;
-- must return 0 before you continue


-- 4) DROP the old single date pair
ALTER TABLE `domain_hosting_managements`
  DROP COLUMN `registration_date`,
  DROP COLUMN `expire_date`;


-- 5) Mark the migration as run, so `php artisan migrate` skips it later.
--    ONLY run this if you also deploy the migration file to that server.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_14_000000_add_service_expiry_dates_to_domain_hosting_managements_table',
       IFNULL(MAX(`batch`), 0) + 1
FROM `migrations`;


-- ------------------------------------------------------------
-- ROLLBACK (if you ever need to undo it)
-- ------------------------------------------------------------
-- ALTER TABLE `domain_hosting_managements`
--   ADD COLUMN `registration_date` DATE NULL DEFAULT NULL,
--   ADD COLUMN `expire_date`       DATE NULL DEFAULT NULL;
--
-- UPDATE `domain_hosting_managements`
-- SET `registration_date` = `hosting_registration_date`,
--     `expire_date`       = `hosting_expire_date`
-- WHERE `service_type` = 'hosting';
--
-- UPDATE `domain_hosting_managements`
-- SET `registration_date` = `domain_registration_date`,
--     `expire_date`       = `domain_expire_date`
-- WHERE `service_type` IS NULL OR `service_type` <> 'hosting';
--
-- ALTER TABLE `domain_hosting_managements`
--   DROP COLUMN `domain_registration_date`,
--   DROP COLUMN `domain_expire_date`,
--   DROP COLUMN `hosting_registration_date`,
--   DROP COLUMN `hosting_expire_date`;
