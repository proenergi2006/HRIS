-- Form lamaran: penjamin + alasan keluar + referensi kontak perusahaan lama (Des 2026)
-- Setara migration 2026_12_21_100000_add_guarantor_and_previous_employer_reference.
-- Jalankan SEKALI di database produksi (tidak menyentuh tabel GA).

ALTER TABLE `candidate_experiences`
  ADD COLUMN `reason_for_leaving` varchar(255) NULL,
  ADD COLUMN `reference_name`     varchar(120) NULL,
  ADD COLUMN `reference_phone`    varchar(30)  NULL;

ALTER TABLE `employee_work_experiences`
  ADD COLUMN `reason_for_leaving` varchar(255) NULL,
  ADD COLUMN `reference_name`     varchar(120) NULL,
  ADD COLUMN `reference_phone`    varchar(30)  NULL;

ALTER TABLE `candidate_preemployment`
  ADD COLUMN `guarantor_name`     varchar(120) NULL,
  ADD COLUMN `guarantor_relation` varchar(60)  NULL,
  ADD COLUMN `guarantor_phone`    varchar(30)  NULL,
  ADD COLUMN `guarantor_address`  varchar(255) NULL;

ALTER TABLE `employees`
  ADD COLUMN `guarantor_name`     varchar(120) NULL,
  ADD COLUMN `guarantor_relation` varchar(60)  NULL,
  ADD COLUMN `guarantor_phone`    varchar(30)  NULL,
  ADD COLUMN `guarantor_address`  varchar(255) NULL;

-- INSERT INTO `migrations` (`migration`,`batch`) VALUES ('2026_12_21_100000_add_guarantor_and_previous_employer_reference',<BATCH>);
