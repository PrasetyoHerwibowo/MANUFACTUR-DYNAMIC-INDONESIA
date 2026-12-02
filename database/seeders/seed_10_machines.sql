-- ============================================================================
-- Seed 10 Model Mesin Industri (5 MD-Coffee Series + 5 MD-Cocoa Series)
-- Aman dijalankan langsung di phpMyAdmin (Tab SQL atau Import).
-- Menggunakan INSERT IGNORE agar tidak bentrok jika slug sudah ada.
-- ============================================================================

SET @coffee_cat_id = COALESCE(
    (SELECT id FROM categories WHERE slug = 'md-coffee-series' OR series = 'coffee' ORDER BY id ASC LIMIT 1),
    (SELECT id FROM categories ORDER BY id ASC LIMIT 1)
);

SET @cocoa_cat_id = COALESCE(
    (SELECT id FROM categories WHERE slug = 'md-cocoa-series' OR series = 'cocoa' ORDER BY id ASC LIMIT 1),
    (SELECT id FROM categories ORDER BY id DESC LIMIT 1)
);

INSERT IGNORE INTO `machines` (
    `id`, `category_id`, `series`, `name`, `slug`, `model_code`, `price`,
    `function`, `description`, `specifications`,
    `capacity`, `power`, `dimension`, `weight`, `material`,
    `is_featured`, `is_active`, `sort_order`, `created_at`, `updated_at`
) VALUES
-- 1. Coffee Series
(
    UUID(), @coffee_cat_id, 'coffee',
    'Mesin Pulper Kopi Basah MDI-PL200',
    'mesin-pulper-kopi-basah-mdi-pl200',
    'MDI-PL200', 48500000.00,
    'Memisahkan biji kopi dari kulit buah (pulp) segera setelah panen sehingga proses fermentasi berjalan seragam.',
    'Mesin pulper kopi basah MDI-PL200 dirancang untuk pengolahan pascapanen skala koperasi maupun pabrik. Silinder pengupas berbahan stainless steel 304 dengan jarak yang dapat disetel untuk kopi robusta maupun arabika.',
    'Rangka: Besi UNP 80 cat epoxy\nSilinder Pengupas: Stainless Steel 304\nTransmisi: Pulley dan V-belt\nPanel Kontrol: On/Off dengan pengaman overload',
    '800 kg/jam', '5,5 kW / 3 phase', '180 x 90 x 140 cm', '320 kg', 'Stainless Steel 304 Food-Grade',
    1, 1, 1, NOW(), NOW()
),
-- 2. Coffee Series
(
    UUID(), @coffee_cat_id, 'coffee',
    'Mesin Huller Kopi Kering MDI-HL150',
    'mesin-huller-kopi-kering-mdi-hl150',
    'MDI-HL150', 42000000.00,
    'Mengupas kulit tanduk biji kopi kering secara presisi sebelum proses sortasi dan pengemasan.',
    'Huller MDI-HL150 menggunakan sistem gesek berputar dengan pengaturan jarak rol presisi dan blower sentrifugal untuk memisahkan kulit tanduk secara otomatis dengan tingkat biji pecah di bawah 3 persen.',
    'Rol Pengupas: Hardened Steel & Karet Industri\nBlower: Sentrifugal 1,5 kW\nBiji Pecah: Kurang dari 3%\nCorong Umpan: Stainless Steel 304',
    '600 kg/jam', '4 kW / 3 phase', '150 x 80 x 130 cm', '240 kg', 'Stainless Steel 304 & Baja Karbon',
    0, 1, 2, NOW(), NOW()
),
-- 3. Coffee Series
(
    UUID(), @coffee_cat_id, 'coffee',
    'Mesin Sangrai Kopi (Roaster) MDI-RS50',
    'mesin-sangrai-kopi-roaster-mdi-rs50',
    'MDI-RS50', 135000000.00,
    'Menyangrai biji kopi hijau (green bean) pada suhu dan durasi terkendali untuk membentuk profil cita rasa konsisten.',
    'Roaster industri MDI-RS50 menggunakan drum ganda berputar dengan pemanasan merata, dilengkapi termometer digital PID, pengatur tekanan gas, cyclone penangkap kulit ari, serta cooling tray beragitator.',
    'Bahan Bakar: LPG / Gas Alam\nDrum Sangrai: Double-wall Stainless Steel 304\nPendingin: Cooling tray 50 kg dengan agitator\nKontrol Suhu: Panel Digital PID',
    '50 kg/jam', '2,2 kW / 1 phase', '160 x 110 x 190 cm', '450 kg', 'Stainless Steel 304 & Cast Iron',
    1, 1, 3, NOW(), NOW()
),
-- 4. Coffee Series
(
    UUID(), @coffee_cat_id, 'coffee',
    'Mesin Grinder Kopi Industri MDI-GR30',
    'mesin-grinder-kopi-industri-mdi-gr30',
    'MDI-GR30', 36500000.00,
    'Menghaluskan biji kopi sangrai menjadi bubuk dengan tingkat kehalusan seragam yang dapat diatur.',
    'Mesin penepung kopi MDI-GR30 memakai mata disk mill hardened steel tahan aus dengan pendingin ruang giling agar aroma kopi tetap terjaga. Mudah dibongkar pasang untuk sanitasi harian.',
    'Mata Pisau: Hardened Steel Disk Mill\nKapasitas Hopper: 25 liter\nTingkat Kehalusan: 40 - 100 mesh\nSistem Pengaman: Magnetic trap logam',
    '150 kg/jam', '7,5 kW / 3 phase', '90 x 70 x 130 cm', '180 kg', 'Stainless Steel 304 Food-Grade',
    0, 1, 4, NOW(), NOW()
),
-- 5. Coffee Series
(
    UUID(), @coffee_cat_id, 'coffee',
    'Mesin Sortasi Grader Biji Kopi MDI-SG500',
    'mesin-sortasi-grader-biji-kopi-mdi-sg500',
    'MDI-SG500', 54000000.00,
    'Memisahkan dan mengelompokkan biji kopi kering berdasarkan ukuran grade (S, M, L) secara otomatis.',
    'Mesin ayakan getar bertingkat MDI-SG500 dilengkapi 4 layer saringan stainless steel berlubang presisi untuk menghasilkan standar ekspor green bean yang seragam.',
    'Jumlah Ayakan: 4 tingkat (Screen 14, 16, 18, Reject)\nSistem Penggerak: Motor vibrator ganda\nKebisingan: Rendah dengan peredam karet\nRangka: Baja siku heavy-duty',
    '500 kg/jam', '1,5 kW / 1 phase', '210 x 100 x 155 cm', '290 kg', 'Stainless Steel 304 & Baja UNP',
    0, 1, 5, NOW(), NOW()
),
-- 6. Cocoa Series
(
    UUID(), @cocoa_cat_id, 'cocoa',
    'Mesin Pemecah Buah Kakao MDI-CP300',
    'mesin-pemecah-buah-kakao-mdi-cp300',
    'MDI-CP300', 38000000.00,
    'Memecah kulit buah kakao segar dan memisahkan biji basah secara cepat tanpa merusak keping biji.',
    'Dirancang untuk perkebunan dan sentra pengolahan kakao, MDI-CP300 mempercepat tahap awal pascapanen hingga 5 kali lipat dibanding pemecahan manual sekaligus menjaga kebersihan biji basah.',
    'Sistem Pemecah: Rotor tumpul anti-pecah biji\nAyakan Pemisah: Silinder putar stainless\nTransmisi: Gearbox reduksi & V-belt\nKeamanan: Cover pelindung penuh',
    '750 kg/jam', '3 kW / 3 phase', '175 x 85 x 135 cm', '260 kg', 'Stainless Steel 304 Food-Grade',
    0, 1, 6, NOW(), NOW()
),
-- 7. Cocoa Series
(
    UUID(), @cocoa_cat_id, 'cocoa',
    'Box Fermentasi Kakao Bertingkat MDI-FM500',
    'box-fermentasi-kakao-bertingkat-mdi-fm500',
    'MDI-FM500', 18500000.00,
    'Wadah fermentasi biji kakao bertingkat dengan sirkulasi udara terkendali untuk membentuk prekursor aroma cokelat.',
    'Box fermentasi MDI-FM500 dibuat dari kayu keras pilihan food-safe dengan rangka penopang kokoh dan lubang drainase berlapis kasa untuk menjaga suhu serta kelembapan optimal selama 5-6 hari.',
    'Jumlah Tingkat: 3 susun bertingkat\nSistem Pembalikan: Pintu geser antar tingkat\nDrainase: Kasa stainless anti-sumbat\nKapasitas Total: 500 kg biji basah',
    '500 kg/jam', '0,5 kW / 1 phase', '120 x 90 x 100 cm', '120 kg', 'Kayu Merbau & Stainless Steel 304',
    0, 1, 7, NOW(), NOW()
),
-- 8. Cocoa Series
(
    UUID(), @cocoa_cat_id, 'cocoa',
    'Mesin Pengering Kakao Box Dryer MDI-DR1000',
    'mesin-pengering-kakao-box-dryer-mdi-dr1000',
    'MDI-DR1000', 89000000.00,
    'Menurunkan kadar air biji kakao terfermentasi hingga 7-8 persen secara higienis tanpa kontaminasi asap.',
    'Box Dryer MDI-DR1000 menggunakan penukar panas (heat exchanger) tidak langsung sehingga suhu stabil di 55-60 derajat Celsius. Dilengkapi 12 rak lepas-pasang yang memudahkan bongkar muat.',
    'Sumber Panas: Tungku Biomassa / LPG Heat Exchanger\nSuhu Kerja: 55 - 60 derajat Celsius\nJumlah Rak: 12 rak stainless\nBlower Sirkulasi: Axial blower 3 kW',
    '1000 kg/jam', '3 kW / 3 phase', '240 x 120 x 180 cm', '380 kg', 'Stainless Steel 304 & Plat Mild Steel',
    1, 1, 8, NOW(), NOW()
),
-- 9. Cocoa Series
(
    UUID(), @cocoa_cat_id, 'cocoa',
    'Mesin Pemisah Kulit Ari Kakao (Winnower) MDI-WN250',
    'mesin-pemisah-kulit-ari-kakao-winnower-mdi-wn250',
    'MDI-WN250', 67500000.00,
    'Memecah biji kakao sangrai menjadi nibs dan memisahkan kulit ari (shell) menggunakan hisapan udara bertingkat.',
    'Cocoa Winnower MDI-WN250 menghasilkan cocoa nibs dengan tingkat kemurnian hingga 99 persen. Pengaturan kecepatan aliran udara mudah disesuaikan untuk berbagai ukuran biji kakao.',
    'Kemurnian Nibs: Hingga 99%\nSistem Pemecah: Cracker roller dapat disetel\nSistem Pemisah: Aspirator vakum + saringan getar\nPenampung Kulit: Cyclone dust collector',
    '250 kg/jam', '4 kW / 3 phase', '190 x 95 x 175 cm', '340 kg', 'Stainless Steel 304 Food-Grade',
    1, 1, 9, NOW(), NOW()
),
-- 10. Cocoa Series
(
    UUID(), @cocoa_cat_id, 'cocoa',
    'Mesin Pengemas Vakum Industri MDI-VP20',
    'mesin-pengemas-vakum-industri-mdi-vp20',
    'MDI-VP20', 29500000.00,
    'Menghisap udara dari kemasan produk kopi maupun kakao olahan lalu menyegelnya rapat untuk memperpanjang umur simpan.',
    'Mesin pengemas vakum MDI-VP20 menggunakan pompa vakum industri minim perawatan dengan kontrol waktu hisap dan segel digital. Cocok untuk kemasan aluminium foil maupun plastik vakum.',
    'Pompa Vakum: Industrial pump 20 m3/jam\nPanjang Segel: 400 mm double sealing bar\nKontrol: Panel digital otomatis\nRuang Vakum: Chamber stainless steel seamless',
    '20 kemasan/menit', '1,5 kW / 1 phase', '80 x 60 x 90 cm', '110 kg', 'Stainless Steel 304 Food-Grade',
    1, 1, 10, NOW(), NOW()
);
