-- =====================================================================
-- Switch Smarter — Revision 9 (live database)
-- Same as migration 2026_11_18_000001_revision_9_changes. Run ONCE, after Revision 8.
-- Take a backup first.
-- (Or, with SSH:  php artisan migrate --path=database/migrations/2026_11_18_000001_revision_9_changes.php --force
--  — do one or the other, not both.)
-- =====================================================================

SET NAMES utf8mb4;

-- 1) Work Category becomes a list (PPM / Breakdown / Repair, one or more) — technicians only
ALTER TABLE `users` MODIFY `work_category` varchar(30) NULL DEFAULT NULL;

UPDATE `users` SET `work_category` = 'ppm,breakdown'    WHERE `type` = 'Technician' AND `work_category` = 'both';
UPDATE `users` SET `work_category` = 'breakdown,repair' WHERE `type` = 'Technician' AND `work_category` = 'breakdown';
UPDATE `users` SET `work_category` = NULL               WHERE `type` <> 'Technician';

-- 2) PPM by route: planned visits from this month on that nobody has started move into their
--    route's pool, so every PPM technician of the route sees them (first to start takes it)
UPDATE `jobs_records` j
JOIN `contracts` c ON c.id = j.contract_id
SET j.assigned_technician_id = NULL
WHERE j.job_type = 'ppm'
  AND j.parent_job_id IS NULL
  AND j.check_in_time IS NULL
  AND j.status IN ('pending', 'overdue')
  AND c.route_id IS NOT NULL
  AND j.scheduled_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
  AND (j.schedule_batch IS NOT NULL OR j.assigned_by IS NULL
       OR NOT EXISTS (SELECT 1 FROM `users` ab WHERE ab.id = j.assigned_by AND ab.type = 'Technician'));

-- 3) "Auto-generated monthly PPM visit" was filler text, not a real description
UPDATE `jobs_records` SET `description` = NULL WHERE `description` = 'Auto-generated monthly PPM visit';

-- 4) In-app notifications (the topbar bell)
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`, `notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Mark the migration as run (so `php artisan migrate` will not repeat it)
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_18_000001_revision_9_changes', t.next_batch
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS next_batch FROM `migrations`) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_18_000001_revision_9_changes');
