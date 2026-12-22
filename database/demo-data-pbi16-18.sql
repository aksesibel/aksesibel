-- Data contoh seluruh PBI (PBI-01 sampai PBI-18) untuk database lokal/demo.
-- Jalankan setelah migration dan MasterDataSeeder. Skrip aman dijalankan ulang;
-- role, akun, dan penugasan demo disiapkan agar setiap role punya alur untuk dicoba.
-- Akun demo untuk penggunaan lokal. Username pada form login adalah email;
-- semua akun menggunakan password: aksesibel123
--   Admin:                    admin@demo.test
--   Masyarakat:               masyarakat@demo.test
--   Masyarakat tambahan:      masyarakat2@demo.test
--   Pengelola Fasilitas:      pengelola@demo.test
--   Petugas Tindak Lanjut:    petugas@demo.test

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO roles (role_name, description)
SELECT 'Admin', 'Mengelola proses verifikasi dan data fasilitas.'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE role_name = 'Admin');

INSERT INTO roles (role_name, description)
SELECT 'Masyarakat', 'Membuat laporan aksesibilitas fasilitas publik.'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE role_name = 'Masyarakat');

INSERT INTO roles (role_name, description)
SELECT 'Pengelola Fasilitas', 'Mengelola data pendukung dan penugasan fasilitas.'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE role_name = 'Pengelola Fasilitas');

INSERT INTO roles (role_name, description)
SELECT 'Petugas Tindak Lanjut', 'Menangani penugasan dan mengirim progres tindak lanjut.'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE role_name = 'Petugas Tindak Lanjut');

INSERT INTO users (
    name,
    email,
    email_verified_at,
    password,
    remember_token,
    created_at,
    updated_at,
    role_id,
    account_status
)
SELECT
    'Contoh Pelapor 01',
    'masyarakat@demo.test',
    NOW(),
    '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    NULL,
    NOW(),
    NOW(),
    roles.role_id,
    'active'
FROM roles
WHERE roles.role_name = 'Masyarakat'
  AND NOT EXISTS (
      SELECT 1
      FROM users
      WHERE users.email = 'masyarakat@demo.test'
  )
ORDER BY roles.role_id
LIMIT 1;

INSERT INTO users (
    name,
    email,
    email_verified_at,
    password,
    remember_token,
    created_at,
    updated_at,
    role_id,
    account_status
)
SELECT
    'Contoh Pelapor 02',
    'masyarakat2@demo.test',
    NOW(),
    '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    NULL,
    NOW(),
    NOW(),
    roles.role_id,
    'active'
FROM roles
WHERE roles.role_name = 'Masyarakat'
  AND NOT EXISTS (
      SELECT 1
      FROM users
      WHERE users.email = 'masyarakat2@demo.test'
  )
ORDER BY roles.role_id
LIMIT 1;

INSERT INTO users (
    name,
    email,
    email_verified_at,
    password,
    remember_token,
    created_at,
    updated_at,
    role_id,
    account_status
)
SELECT
    'Contoh Admin Demo',
    'admin@demo.test',
    NOW(),
    '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    NULL,
    NOW(),
    NOW(),
    roles.role_id,
    'active'
FROM roles
WHERE roles.role_name = 'Admin'
  AND NOT EXISTS (
      SELECT 1 FROM users WHERE users.email = 'admin@demo.test'
  )
ORDER BY roles.role_id
LIMIT 1;

INSERT INTO users (
    name,
    email,
    email_verified_at,
    password,
    remember_token,
    created_at,
    updated_at,
    role_id,
    account_status
)
SELECT
    'Contoh Pengelola Demo',
    'pengelola@demo.test',
    NOW(),
    '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    NULL,
    NOW(),
    NOW(),
    roles.role_id,
    'active'
FROM roles
WHERE roles.role_name = 'Pengelola Fasilitas'
  AND NOT EXISTS (
      SELECT 1 FROM users WHERE users.email = 'pengelola@demo.test'
  )
ORDER BY roles.role_id
LIMIT 1;

INSERT INTO users (
    name,
    email,
    email_verified_at,
    password,
    remember_token,
    created_at,
    updated_at,
    role_id,
    account_status
)
SELECT
    'Contoh Petugas Demo',
    'petugas@demo.test',
    NOW(),
    '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    NULL,
    NOW(),
    NOW(),
    roles.role_id,
    'active'
FROM roles
WHERE roles.role_name = 'Petugas Tindak Lanjut'
  AND NOT EXISTS (
      SELECT 1 FROM users WHERE users.email = 'petugas@demo.test'
  )
ORDER BY roles.role_id
LIMIT 1;

UPDATE users AS demo_users
JOIN roles AS demo_roles
  ON demo_roles.role_name = CASE demo_users.email
      WHEN 'admin@demo.test' THEN 'Admin'
      WHEN 'masyarakat@demo.test' THEN 'Masyarakat'
      WHEN 'masyarakat2@demo.test' THEN 'Masyarakat'
      WHEN 'pengelola@demo.test' THEN 'Pengelola Fasilitas'
      WHEN 'petugas@demo.test' THEN 'Petugas Tindak Lanjut'
  END
SET demo_users.password = '$2y$12$EMINJzcmv9a/ZosX9GUEB.F2Jxtxz0ZLVmGeN69l8Zqaaklw7ecL.',
    demo_users.role_id = demo_roles.role_id,
    demo_users.account_status = 'active',
    demo_users.updated_at = NOW()
WHERE demo_users.email IN (
    'admin@demo.test',
    'masyarakat@demo.test',
    'masyarakat2@demo.test',
    'pengelola@demo.test',
    'petugas@demo.test'
);

INSERT INTO facility_categories (category_name, slug, description, is_active)
SELECT 'Perpustakaan', 'perpustakaan', 'Contoh kategori fasilitas untuk data demo.', 1
WHERE NOT EXISTS (
    SELECT 1 FROM facility_categories WHERE category_name = 'Perpustakaan'
);

INSERT INTO issue_categories (category_name, description, is_active)
SELECT 'Ramp atau jalur landai rusak', 'Contoh kategori kendala untuk data demo.', 1
WHERE NOT EXISTS (
    SELECT 1 FROM issue_categories WHERE category_name = 'Ramp atau jalur landai rusak'
);

INSERT INTO issue_categories (category_name, description, is_active)
SELECT 'Jalur pemandu terhalang', 'Contoh kategori kendala untuk data demo.', 1
WHERE NOT EXISTS (
    SELECT 1 FROM issue_categories WHERE category_name = 'Jalur pemandu terhalang'
);

INSERT INTO reporting_periods (period_name, start_date, end_date)
SELECT 'Contoh Oktober 2026', '2026-10-01', '2026-10-31'
WHERE NOT EXISTS (
    SELECT 1 FROM reporting_periods WHERE period_name = 'Contoh Oktober 2026'
)
  AND NOT EXISTS (
      SELECT 1
      FROM reporting_periods
      WHERE start_date <= '2026-10-31' AND end_date >= '2026-10-01'
  );

INSERT INTO reporting_periods (period_name, start_date, end_date)
SELECT 'Contoh November 2026', '2026-11-01', '2026-11-30'
WHERE NOT EXISTS (
    SELECT 1 FROM reporting_periods WHERE period_name = 'Contoh November 2026'
)
  AND NOT EXISTS (
      SELECT 1
      FROM reporting_periods
      WHERE start_date <= '2026-11-30' AND end_date >= '2026-11-01'
  );

INSERT INTO reporting_periods (period_name, start_date, end_date)
SELECT 'Contoh Desember 2026', '2026-12-01', '2026-12-31'
WHERE NOT EXISTS (
    SELECT 1 FROM reporting_periods WHERE period_name = 'Contoh Desember 2026'
)
  AND NOT EXISTS (
      SELECT 1
      FROM reporting_periods
      WHERE start_date <= '2026-12-31' AND end_date >= '2026-12-01'
  );

INSERT INTO facilities (
    category_id,
    name,
    description,
    address,
    operating_hours,
    contact,
    facility_status
)
SELECT
    categories.category_id,
    'Contoh PBI - Taman Menteng',
    'Fasilitas contoh untuk mengisi rekap statistik.',
    'Menteng, Jakarta Pusat',
    'Setiap hari, 06.00-18.00',
    NULL,
    'active'
FROM facility_categories AS categories
WHERE categories.category_name = 'Taman'
  AND NOT EXISTS (
      SELECT 1 FROM facilities WHERE name = 'Contoh PBI - Taman Menteng'
  )
ORDER BY categories.category_id
LIMIT 1;

INSERT INTO facilities (
    category_id,
    name,
    description,
    address,
    operating_hours,
    contact,
    facility_status
)
SELECT
    categories.category_id,
    'Contoh PBI - Puskesmas Menteng',
    'Fasilitas contoh untuk mengisi rekap statistik.',
    'Menteng, Jakarta Pusat',
    'Senin-Jumat, 08.00-16.00',
    NULL,
    'active'
FROM facility_categories AS categories
WHERE categories.category_name = 'Fasilitas Kesehatan'
  AND NOT EXISTS (
      SELECT 1 FROM facilities WHERE name = 'Contoh PBI - Puskesmas Menteng'
  )
ORDER BY categories.category_id
LIMIT 1;

INSERT INTO facilities (
    category_id,
    name,
    description,
    address,
    operating_hours,
    contact,
    facility_status
)
SELECT
    categories.category_id,
    'Contoh PBI - Stasiun Gambir',
    'Fasilitas contoh untuk mengisi rekap statistik.',
    'Gambir, Jakarta Pusat',
    'Setiap hari, 04.00-23.00',
    NULL,
    'active'
FROM facility_categories AS categories
WHERE categories.category_name = 'Transportasi Umum'
  AND NOT EXISTS (
      SELECT 1 FROM facilities WHERE name = 'Contoh PBI - Stasiun Gambir'
  )
ORDER BY categories.category_id
LIMIT 1;

INSERT INTO reports (
    report_number,
    user_id,
    facility_id,
    issue_category_id,
    status_id,
    period_id,
    description,
    created_at,
    updated_at
)
SELECT
    'DEMO-PBI16-18-001',
    users.id,
    facilities.facility_id,
    issues.issue_category_id,
    statuses.status_id,
    periods.period_id,
    'Jalur pemandu di area taman terhalang pot tanaman.',
    '2026-10-05 09:00:00',
    '2026-10-05 09:00:00'
FROM users
JOIN facilities ON facilities.name = 'Contoh PBI - Taman Menteng'
JOIN issue_categories AS issues ON issues.category_name = 'Jalur pemandu terhalang'
JOIN verification_statuses AS statuses ON statuses.status_name = 'Menunggu Verifikasi'
JOIN reporting_periods AS periods ON periods.period_name = 'Contoh Oktober 2026'
WHERE users.email = 'masyarakat@demo.test'
  AND NOT EXISTS (
      SELECT 1 FROM reports WHERE report_number = 'DEMO-PBI16-18-001'
  )
LIMIT 1;

INSERT INTO reports (
    report_number,
    user_id,
    facility_id,
    issue_category_id,
    status_id,
    period_id,
    description,
    created_at,
    updated_at
)
SELECT
    'DEMO-PBI16-18-002',
    users.id,
    facilities.facility_id,
    issues.issue_category_id,
    statuses.status_id,
    periods.period_id,
    'Jalur landai di pintu masuk puskesmas memerlukan perbaikan.',
    '2026-10-12 10:30:00',
    '2026-10-12 10:30:00'
FROM users
JOIN facilities ON facilities.name = 'Contoh PBI - Puskesmas Menteng'
JOIN issue_categories AS issues ON issues.category_name = 'Ramp atau jalur landai rusak'
JOIN verification_statuses AS statuses ON statuses.status_name = 'Terverifikasi'
JOIN reporting_periods AS periods ON periods.period_name = 'Contoh Oktober 2026'
WHERE users.email = 'masyarakat@demo.test'
  AND NOT EXISTS (
      SELECT 1 FROM reports WHERE report_number = 'DEMO-PBI16-18-002'
  )
LIMIT 1;

INSERT INTO reports (
    report_number,
    user_id,
    facility_id,
    issue_category_id,
    status_id,
    period_id,
    description,
    created_at,
    updated_at
)
SELECT
    'DEMO-PBI16-18-003',
    users.id,
    facilities.facility_id,
    issues.issue_category_id,
    statuses.status_id,
    periods.period_id,
    'Pegangan pada jalur akses stasiun mengalami kerusakan.',
    '2026-10-22 14:15:00',
    '2026-10-22 14:15:00'
FROM users
JOIN facilities ON facilities.name = 'Contoh PBI - Stasiun Gambir'
JOIN issue_categories AS issues ON issues.category_name = 'Fasilitas rusak'
JOIN verification_statuses AS statuses ON statuses.status_name = 'Ditolak'
JOIN reporting_periods AS periods ON periods.period_name = 'Contoh Oktober 2026'
WHERE users.email = 'masyarakat2@demo.test'
  AND NOT EXISTS (
      SELECT 1 FROM reports WHERE report_number = 'DEMO-PBI16-18-003'
  )
LIMIT 1;

INSERT INTO reports (
    report_number,
    user_id,
    facility_id,
    issue_category_id,
    status_id,
    period_id,
    description,
    created_at,
    updated_at
)
SELECT
    'DEMO-PBI16-18-004',
    users.id,
    facilities.facility_id,
    issues.issue_category_id,
    statuses.status_id,
    periods.period_id,
    'Jalur pemandu di taman masih tertutup barang sementara.',
    '2026-11-04 08:45:00',
    '2026-11-04 08:45:00'
FROM users
JOIN facilities ON facilities.name = 'Contoh PBI - Taman Menteng'
JOIN issue_categories AS issues ON issues.category_name = 'Jalur pemandu terhalang'
JOIN verification_statuses AS statuses ON statuses.status_name = 'Dalam Tindak Lanjut'
JOIN reporting_periods AS periods ON periods.period_name = 'Contoh November 2026'
WHERE users.email = 'masyarakat2@demo.test'
  AND NOT EXISTS (
      SELECT 1 FROM reports WHERE report_number = 'DEMO-PBI16-18-004'
  )
LIMIT 1;

INSERT INTO reports (
    report_number,
    user_id,
    facility_id,
    issue_category_id,
    status_id,
    period_id,
    description,
    created_at,
    updated_at
)
SELECT
    'DEMO-PBI16-18-005',
    users.id,
    facilities.facility_id,
    issues.issue_category_id,
    statuses.status_id,
    periods.period_id,
    'Jalur landai puskesmas telah diperbaiki dan dapat digunakan.',
    '2026-11-15 11:20:00',
    '2026-11-15 11:20:00'
FROM users
JOIN facilities ON facilities.name = 'Contoh PBI - Puskesmas Menteng'
JOIN issue_categories AS issues ON issues.category_name = 'Ramp atau jalur landai rusak'
JOIN verification_statuses AS statuses ON statuses.status_name = 'Selesai'
JOIN reporting_periods AS periods ON periods.period_name = 'Contoh November 2026'
WHERE users.email = 'masyarakat@demo.test'
  AND NOT EXISTS (
      SELECT 1 FROM reports WHERE report_number = 'DEMO-PBI16-18-005'
  )
LIMIT 1;

-- PBI-01 sampai PBI-03: direktori fasilitas dan lokasi.
INSERT INTO facility_locations (
    facility_id,
    region,
    latitude,
    longitude,
    location_description
)
SELECT facilities.facility_id, 'Jakarta Pusat', -6.1951000, 106.8322000,
       'Pintu utama sisi selatan.'
FROM facilities
WHERE facilities.name = 'Contoh PBI - Taman Menteng'
  AND NOT EXISTS (
      SELECT 1 FROM facility_locations WHERE facility_locations.facility_id = facilities.facility_id
  )
LIMIT 1;

INSERT INTO facility_locations (
    facility_id,
    region,
    latitude,
    longitude,
    location_description
)
SELECT facilities.facility_id, 'Jakarta Pusat', -6.1912000, 106.8326000,
       'Pintu masuk utama puskesmas.'
FROM facilities
WHERE facilities.name = 'Contoh PBI - Puskesmas Menteng'
  AND NOT EXISTS (
      SELECT 1 FROM facility_locations WHERE facility_locations.facility_id = facilities.facility_id
  )
LIMIT 1;

INSERT INTO facility_locations (
    facility_id,
    region,
    latitude,
    longitude,
    location_description
)
SELECT facilities.facility_id, 'Jakarta Pusat', -6.1767000, 106.8306000,
       'Pintu masuk utama Stasiun Gambir.'
FROM facilities
WHERE facilities.name = 'Contoh PBI - Stasiun Gambir'
  AND NOT EXISTS (
      SELECT 1 FROM facility_locations WHERE facility_locations.facility_id = facilities.facility_id
  )
LIMIT 1;

-- PBI-04 sampai PBI-06: data aksesibilitas dan hasil pemeriksaan.
INSERT INTO facility_accessibilities (
    facility_id,
    accessibility_type_id,
    availability_status,
    condition_status,
    location_description,
    photo_path,
    notes
)
SELECT facilities.facility_id, types.accessibility_type_id, 'available', 'good',
       'Jalur masuk utama', NULL, 'Contoh data aksesibilitas untuk demo.'
FROM facilities
JOIN accessibility_types AS types ON types.type_name = 'Ramp / Jalur Kursi Roda'
WHERE facilities.name = 'Contoh PBI - Taman Menteng'
  AND NOT EXISTS (
      SELECT 1 FROM facility_accessibilities AS existing
      WHERE existing.facility_id = facilities.facility_id
        AND existing.accessibility_type_id = types.accessibility_type_id
  )
LIMIT 1;

INSERT INTO facility_accessibilities (
    facility_id,
    accessibility_type_id,
    availability_status,
    condition_status,
    location_description,
    photo_path,
    notes
)
SELECT facilities.facility_id, types.accessibility_type_id, 'available', 'minor_damage',
       'Koridor menuju ruang pelayanan', NULL, 'Sebagian guiding block perlu dirapikan.'
FROM facilities
JOIN accessibility_types AS types ON types.type_name = 'Guiding Block'
WHERE facilities.name = 'Contoh PBI - Puskesmas Menteng'
  AND NOT EXISTS (
      SELECT 1 FROM facility_accessibilities AS existing
      WHERE existing.facility_id = facilities.facility_id
        AND existing.accessibility_type_id = types.accessibility_type_id
  )
LIMIT 1;

INSERT INTO facility_accessibilities (
    facility_id,
    accessibility_type_id,
    availability_status,
    condition_status,
    location_description,
    photo_path,
    notes
)
SELECT facilities.facility_id, types.accessibility_type_id, 'available', 'good',
       'Peron dan akses masuk', NULL, 'Contoh fasilitas akses stasiun.'
FROM facilities
JOIN accessibility_types AS types ON types.type_name = 'Handrail'
WHERE facilities.name = 'Contoh PBI - Stasiun Gambir'
  AND NOT EXISTS (
      SELECT 1 FROM facility_accessibilities AS existing
      WHERE existing.facility_id = facilities.facility_id
        AND existing.accessibility_type_id = types.accessibility_type_id
  )
LIMIT 1;

INSERT INTO accessibility_inspections (
    facility_accessibility_id,
    inspector_id,
    inspection_date,
    condition_result,
    notes,
    information_source
)
SELECT accessibilities.facility_accessibility_id, inspectors.id, '2026-11-10',
       accessibilities.condition_status, 'Pemeriksaan contoh untuk demo.', 'field_inspection'
FROM facility_accessibilities AS accessibilities
JOIN facilities ON facilities.facility_id = accessibilities.facility_id
JOIN users AS inspectors ON inspectors.email = 'pengelola@demo.test'
WHERE facilities.name IN ('Contoh PBI - Taman Menteng', 'Contoh PBI - Puskesmas Menteng', 'Contoh PBI - Stasiun Gambir')
  AND NOT EXISTS (
      SELECT 1 FROM accessibility_inspections AS existing
      WHERE existing.facility_accessibility_id = accessibilities.facility_accessibility_id
        AND existing.inspector_id = inspectors.id
  );

-- PBI-07 sampai PBI-09: laporan masyarakat dan bukti laporan.
-- Dinonaktifkan karena file gambar demo belum tersedia di disk publik (mencegah 404).
-- Path wajib jika ingin diaktifkan: storage/app/public/demo/pbi/report-<report_number>.jpg
-- INSERT INTO report_evidences (report_id, file_path, file_type, uploaded_at, caption)
-- SELECT reports.report_id, CONCAT('demo/pbi/report-', reports.report_number, '.jpg'),
--        'image', reports.created_at, 'Bukti foto contoh untuk laporan.'
-- FROM reports
-- WHERE reports.report_number LIKE 'DEMO-PBI16-18-%'
--   AND NOT EXISTS (
--       SELECT 1 FROM report_evidences WHERE report_evidences.report_id = reports.report_id
--   );

-- PBI-10 sampai PBI-12: keputusan verifikasi dan riwayat status.
INSERT INTO verifications (report_id, verifier_id, verification_result, notes, verified_at)
SELECT reports.report_id, admins.id,
       CASE reports.report_number
           WHEN 'DEMO-PBI16-18-002' THEN 'approved'
           WHEN 'DEMO-PBI16-18-003' THEN 'rejected'
       END,
       CASE reports.report_number
           WHEN 'DEMO-PBI16-18-002' THEN 'Laporan sesuai dengan kondisi fasilitas.'
           WHEN 'DEMO-PBI16-18-003' THEN 'Bukti perlu dilengkapi untuk pemeriksaan.'
       END,
       reports.updated_at
FROM reports
JOIN users AS admins ON admins.email = 'admin@demo.test'
WHERE reports.report_number IN ('DEMO-PBI16-18-002', 'DEMO-PBI16-18-003')
  AND NOT EXISTS (
      SELECT 1 FROM verifications WHERE verifications.report_id = reports.report_id
  );

INSERT INTO verification_histories (
    verification_id,
    actor_id,
    previous_status_id,
    new_status_id,
    notes,
    changed_at
)
SELECT verifications.verification_id, admins.id, waiting.status_id, current_status.status_id,
       verifications.notes, verifications.verified_at
FROM verifications
JOIN reports ON reports.report_id = verifications.report_id
JOIN users AS admins ON admins.email = 'admin@demo.test'
JOIN verification_statuses AS waiting ON waiting.status_name = 'Menunggu Verifikasi'
JOIN verification_statuses AS current_status
  ON current_status.status_name = CASE reports.report_number
      WHEN 'DEMO-PBI16-18-002' THEN 'Terverifikasi'
      WHEN 'DEMO-PBI16-18-003' THEN 'Ditolak'
  END
WHERE reports.report_number IN ('DEMO-PBI16-18-002', 'DEMO-PBI16-18-003')
  AND NOT EXISTS (
      SELECT 1 FROM verification_histories WHERE verification_histories.verification_id = verifications.verification_id
  );

-- PBI-13 sampai PBI-15: Pengelola menugaskan pekerjaan kepada Petugas.
INSERT INTO follow_up_assignments (
    report_id,
    assigned_to,
    assigned_by,
    assignment_status,
    assigned_at,
    due_date
)
SELECT reports.report_id, officers.id, managers.id,
       CASE reports.report_number
           WHEN 'DEMO-PBI16-18-004' THEN 'in_progress'
           WHEN 'DEMO-PBI16-18-005' THEN 'completed'
       END,
       reports.created_at, DATE_ADD(DATE(reports.created_at), INTERVAL 14 DAY)
FROM reports
JOIN users AS managers ON managers.email = 'pengelola@demo.test'
JOIN users AS officers ON officers.email = 'petugas@demo.test'
WHERE reports.report_number IN ('DEMO-PBI16-18-004', 'DEMO-PBI16-18-005')
  AND NOT EXISTS (
      SELECT 1 FROM follow_up_assignments WHERE follow_up_assignments.report_id = reports.report_id
  );

UPDATE follow_up_assignments AS assignments
JOIN reports ON reports.report_id = assignments.report_id
JOIN users AS managers ON managers.email = 'pengelola@demo.test'
JOIN users AS officers ON officers.email = 'petugas@demo.test'
SET assignments.assigned_to = officers.id,
    assignments.assigned_by = managers.id,
    assignments.assignment_status = CASE reports.report_number
        WHEN 'DEMO-PBI16-18-004' THEN 'in_progress'
        WHEN 'DEMO-PBI16-18-005' THEN 'completed'
    END
WHERE reports.report_number IN ('DEMO-PBI16-18-004', 'DEMO-PBI16-18-005');

INSERT INTO follow_up_progress (
    assignment_id,
    actor_id,
    progress_status,
    action_description,
    recorded_at
)
SELECT assignments.assignment_id, officers.id,
       CASE reports.report_number
           WHEN 'DEMO-PBI16-18-004' THEN 'in_progress'
           WHEN 'DEMO-PBI16-18-005' THEN 'completed'
       END,
       CASE reports.report_number
           WHEN 'DEMO-PBI16-18-004' THEN 'Petugas telah memeriksa jalur dan menyiapkan perbaikan.'
           WHEN 'DEMO-PBI16-18-005' THEN 'Jalur landai sudah diperbaiki dan diperiksa kembali.'
       END,
       DATE_ADD(reports.created_at, INTERVAL 2 DAY)
FROM follow_up_assignments AS assignments
JOIN reports ON reports.report_id = assignments.report_id
JOIN users AS officers ON officers.email = 'petugas@demo.test'
WHERE reports.report_number IN ('DEMO-PBI16-18-004', 'DEMO-PBI16-18-005')
  AND NOT EXISTS (
      SELECT 1 FROM follow_up_progress WHERE follow_up_progress.assignment_id = assignments.assignment_id
  );

UPDATE follow_up_progress AS progress
JOIN follow_up_assignments AS assignments ON assignments.assignment_id = progress.assignment_id
JOIN reports ON reports.report_id = assignments.report_id
JOIN users AS officers ON officers.email = 'petugas@demo.test'
SET progress.actor_id = officers.id
WHERE reports.report_number IN ('DEMO-PBI16-18-004', 'DEMO-PBI16-18-005');

-- Dinonaktifkan karena file gambar demo belum tersedia di disk privat (mencegah 404 pada route evidence.show).
-- Path wajib jika ingin diaktifkan: storage/app/private/demo/pbi/follow-up-<report_number>.jpg
-- INSERT INTO follow_up_evidences (progress_id, file_path, file_type, uploaded_at, description)
-- SELECT progress.progress_id,
--        CONCAT('demo/pbi/follow-up-', reports.report_number, '.jpg'),
--        'image', progress.recorded_at, 'Bukti tindak lanjut contoh untuk demo.'
-- FROM follow_up_progress AS progress
-- JOIN follow_up_assignments AS assignments ON assignments.assignment_id = progress.assignment_id
-- JOIN reports ON reports.report_id = assignments.report_id
-- WHERE reports.report_number LIKE 'DEMO-PBI16-18-%'
--   AND NOT EXISTS (
--       SELECT 1 FROM follow_up_evidences WHERE follow_up_evidences.progress_id = progress.progress_id
--   );

COMMIT;

SELECT
    (SELECT COUNT(*) FROM users WHERE email IN (
        'masyarakat@demo.test',
        'masyarakat2@demo.test',
        'admin@demo.test',
        'pengelola@demo.test',
        'petugas@demo.test'
    )) AS demo_users,
    (SELECT COUNT(*) FROM roles WHERE role_name IN (
        'Masyarakat',
        'Admin',
        'Pengelola Fasilitas',
        'Petugas Tindak Lanjut'
    )) AS demo_roles,
    (SELECT COUNT(*) FROM facility_categories WHERE category_name = 'Perpustakaan') AS demo_facility_categories,
    (SELECT COUNT(*) FROM issue_categories WHERE category_name IN (
        'Ramp atau jalur landai rusak',
        'Jalur pemandu terhalang'
    )) AS demo_issue_categories,
    (SELECT COUNT(*) FROM reporting_periods WHERE period_name IN (
        'Contoh Oktober 2026',
        'Contoh November 2026',
        'Contoh Desember 2026'
    )) AS demo_periods,
    (SELECT COUNT(*) FROM facilities WHERE name LIKE 'Contoh PBI - %') AS demo_facilities,
    (SELECT COUNT(*) FROM reports WHERE report_number LIKE 'DEMO-PBI16-18-%') AS demo_reports,
    (SELECT COUNT(*) FROM facility_locations
     JOIN facilities ON facilities.facility_id = facility_locations.facility_id
     WHERE facilities.name LIKE 'Contoh PBI - %') AS demo_locations,
    (SELECT COUNT(*) FROM facility_accessibilities
     JOIN facilities ON facilities.facility_id = facility_accessibilities.facility_id
     WHERE facilities.name LIKE 'Contoh PBI - %') AS demo_accessibilities,
    (SELECT COUNT(*) FROM accessibility_inspections
     JOIN facility_accessibilities ON facility_accessibilities.facility_accessibility_id = accessibility_inspections.facility_accessibility_id
     JOIN facilities ON facilities.facility_id = facility_accessibilities.facility_id
     WHERE facilities.name LIKE 'Contoh PBI - %') AS demo_inspections,
    (SELECT COUNT(*) FROM report_evidences
     JOIN reports ON reports.report_id = report_evidences.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_report_evidences,
    (SELECT COUNT(*) FROM verifications
     JOIN reports ON reports.report_id = verifications.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_verifications,
    (SELECT COUNT(*) FROM follow_up_assignments
     JOIN reports ON reports.report_id = follow_up_assignments.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_follow_up_assignments,
    (SELECT COUNT(*) FROM verification_histories
     JOIN verifications ON verifications.verification_id = verification_histories.verification_id
     JOIN reports ON reports.report_id = verifications.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_verification_histories,
    (SELECT COUNT(*) FROM follow_up_progress
     JOIN follow_up_assignments ON follow_up_assignments.assignment_id = follow_up_progress.assignment_id
     JOIN reports ON reports.report_id = follow_up_assignments.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_follow_up_progress,
    (SELECT COUNT(*) FROM follow_up_evidences
     JOIN follow_up_progress ON follow_up_progress.progress_id = follow_up_evidences.progress_id
     JOIN follow_up_assignments ON follow_up_assignments.assignment_id = follow_up_progress.assignment_id
     JOIN reports ON reports.report_id = follow_up_assignments.report_id
     WHERE reports.report_number LIKE 'DEMO-PBI16-18-%') AS demo_follow_up_evidences;
