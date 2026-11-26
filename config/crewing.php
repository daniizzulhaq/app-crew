<?php

/*
|--------------------------------------------------------------------------
| Crewing Database - Struktur Menu & Permission
|--------------------------------------------------------------------------
| Setiap item menu punya "module". Permission dibentuk dari
| "{module}.{action}", misal: users.view, assignments.approve.
| Sidebar hanya menampilkan item yang user punya permission "{module}.view".
| Item yang route-nya belum dibuat (tahap berikutnya) tampil sebagai "segera".
*/

return [

    // Bahasa default aplikasi: 'id' (Indonesia) atau 'en' (English)
    'default_locale' => env('APP_DEFAULT_LANGUAGE', 'id'),

    'actions' => ['view', 'create', 'edit', 'delete'],

    // Modul yang punya aksi tambahan selain CRUD standar
    'extra_actions' => [
        'crews' => ['verify'],
        'assignments' => ['approve'],
        'payrolls' => ['approve'],
    ],

    // Modul yang hanya punya aksi tertentu (tidak CRUD penuh)
    'only_actions' => [
        'dashboard' => ['view'],
        'activity-logs' => ['view'],
        'settings' => ['view', 'edit'],
        'eligible-search' => ['view'],
        'expiry' => ['view'],
        'vessel-crew' => ['view'],
        'crew-change' => ['view'],
        'payslips' => ['view'],
        'payroll-reports' => ['view'],
        'travel-reports' => ['view'],
        'fleet' => ['view', 'view_all'],
        'vessel-pics' => ['view', 'edit'],
    ],

    'menu' => [
        [
            'key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2',
            'route' => 'dashboard', 'module' => 'dashboard', 'desc' => 'Ringkasan pekerjaan hari ini: apa yang perlu segera ditindaklanjuti.',
        ],
        [
            'key' => 'fleet', 'label' => 'Fleet Management', 'icon' => 'bi-diagram-3',
            'items' => [
                ['label' => 'Kapal Saya / Fleet', 'route' => 'fleet.index', 'active' => ['fleet.index', 'fleet.vessel', 'fleet.crew'], 'module' => 'fleet', 'desc' => 'Pantau kapal yang menjadi tanggung jawab Anda: crew onboard, posisi kosong, sertifikat bermasalah, dan rencana crew change.'],
                ['label' => 'Fleet / Vessel Group', 'route' => 'fleet.groups.index', 'active' => 'fleet.groups.*', 'module' => 'fleets', 'desc' => 'Kelompokkan kapal ke dalam fleet dan tentukan Fleet Manager untuk tiap fleet.'],
                ['label' => 'PIC Kapal', 'route' => 'fleet.pics.index', 'active' => 'fleet.pics.*', 'module' => 'vessel-pics', 'desc' => 'Tentukan siapa yang memegang tiap kapal: Crew Operator, Crewing Manager, atau Superintendent.'],
            ],
        ],
        [
            'key' => 'system', 'label' => 'System', 'icon' => 'bi-gear',
            'items' => [
                ['label' => 'Users', 'route' => 'system.users.index', 'active' => 'system.users.*', 'module' => 'users', 'desc' => 'Kelola akun yang bisa masuk ke aplikasi dan role masing-masing.'],
                ['label' => 'Roles & Permissions', 'route' => 'system.roles.index', 'active' => 'system.roles.*', 'module' => 'roles', 'desc' => 'Atur menu dan aksi apa saja yang boleh dipakai setiap role.'],
                ['label' => 'Company Settings', 'route' => 'system.settings.edit', 'active' => 'system.settings.*', 'module' => 'settings', 'desc' => 'Data perusahaan, logo, dan batas hari pengingat dokumen kedaluwarsa.'],
                ['label' => 'Activity Log', 'route' => 'system.activity-logs.index', 'active' => 'system.activity-logs.*', 'module' => 'activity-logs', 'desc' => 'Riwayat siapa mengubah data apa dan kapan.'],
            ],
        ],
        [
            'key' => 'crew', 'label' => 'Crew', 'icon' => 'bi-people',
            'items' => [
                ['label' => 'Applicants', 'route' => 'crew.applicants.index', 'active' => 'crew.applicants.*', 'module' => 'applicants', 'desc' => 'Calon crew yang melamar. Proses seleksi lalu jadikan crew bila diterima.'],
                ['label' => 'Crew List', 'route' => 'crew.crews.index', 'active' => 'crew.crews.*', 'module' => 'crews', 'desc' => 'Semua crew perusahaan. Klik nama untuk melihat profil, dokumen, sertifikat, dan riwayat.'],
                ['label' => 'Search Eligible Crew', 'route' => 'crew.eligible.index', 'active' => 'crew.eligible.*', 'module' => 'eligible-search', 'desc' => 'Cari crew yang memenuhi syarat untuk rank dan jenis kapal tertentu pada tanggal join.'],
                ['label' => 'Expiry Monitoring', 'route' => 'crew.expiry.index', 'active' => 'crew.expiry.*', 'module' => 'expiry', 'desc' => 'Dokumen, sertifikat, dan medical yang sudah atau akan kedaluwarsa.'],
                ['label' => 'Appraisal', 'route' => 'crew.appraisals.index', 'active' => 'crew.appraisals.*', 'module' => 'appraisals', 'desc' => 'Penilaian kinerja crew setelah selesai kontrak.'],
                ['label' => 'Blacklist', 'route' => 'crew.blacklist.index', 'active' => 'crew.blacklist.*', 'module' => 'blacklist', 'desc' => 'Crew yang tidak boleh ditempatkan lagi beserta alasannya.'],
            ],
        ],
        [
            'key' => 'payroll', 'label' => 'Payroll', 'icon' => 'bi-cash-stack',
            'items' => [
                ['label' => 'Wage Scale', 'route' => 'payroll.wage-scales.index', 'active' => 'payroll.wage-scales.*', 'module' => 'wage-scales', 'desc' => 'Standar gaji per rank, principal, dan jenis kapal.'],
                ['label' => 'Monthly Payroll', 'route' => 'payroll.payrolls.index', 'active' => 'payroll.payrolls.*', 'module' => 'payrolls', 'desc' => 'Buat, periksa, dan setujui payroll bulanan crew onboard.'],
                ['label' => 'Allotment', 'route' => 'payroll.allotments.index', 'active' => 'payroll.allotments.*', 'module' => 'allotments', 'desc' => 'Potongan gaji yang dikirim rutin ke keluarga crew.'],
                ['label' => 'Cash Advance', 'route' => 'payroll.cash-advances.index', 'active' => 'payroll.cash-advances.*', 'module' => 'cash-advances', 'desc' => 'Kasbon crew dan cicilan pelunasannya.'],
                ['label' => 'Payslip', 'route' => 'payroll.payslips.index', 'active' => 'payroll.payslips.*', 'module' => 'payslips', 'desc' => 'Cetak slip gaji per crew atau per periode.'],
                ['label' => 'Laporan Payroll', 'route' => 'payroll.reports.index', 'active' => 'payroll.reports.*', 'module' => 'payroll-reports', 'desc' => 'Rekap biaya payroll per periode, kapal, dan principal.'],
            ],
        ],
        [
            'key' => 'travel', 'label' => 'Travel Ticketing', 'icon' => 'bi-airplane',
            'items' => [
                ['label' => 'Travel Request', 'route' => 'travel.requests.index', 'active' => 'travel.requests.*', 'module' => 'travel-requests', 'desc' => 'Permintaan perjalanan crew untuk join atau pulang dari kapal.'],
                ['label' => 'Tickets', 'route' => 'travel.tickets.index', 'active' => 'travel.tickets.*', 'module' => 'tickets', 'desc' => 'Tiket pesawat, kapal, dan kereta yang sudah dipesan.'],
                ['label' => 'Hotel', 'route' => 'travel.hotels.index', 'active' => 'travel.hotels.*', 'module' => 'hotels', 'desc' => 'Pemesanan hotel selama crew transit.'],
                ['label' => 'Visa', 'route' => 'travel.visas.index', 'active' => 'travel.visas.*', 'module' => 'visas', 'desc' => 'Visa yang diurus untuk crew.'],
                ['label' => 'Laporan Biaya', 'route' => 'travel.reports.index', 'active' => 'travel.reports.*', 'module' => 'travel-reports', 'desc' => 'Rekap biaya perjalanan crew.'],
            ],
        ],
        [
            'key' => 'directories', 'label' => 'Directories', 'icon' => 'bi-journal-bookmark',
            'items' => [
                ['label' => 'Ranks', 'route' => 'directories.ranks.index', 'active' => 'directories.ranks.*', 'module' => 'ranks', 'desc' => 'Daftar jabatan di kapal (Master, Chief Officer, dst).'],
                ['label' => 'Vessel Types', 'route' => 'directories.vessel-types.index', 'active' => 'directories.vessel-types.*', 'module' => 'vessel-types', 'desc' => 'Jenis kapal yang dikelola perusahaan.'],
                ['label' => 'Certificate Types', 'route' => 'directories.certificate-types.index', 'active' => 'directories.certificate-types.*', 'module' => 'certificate-types', 'desc' => 'Jenis sertifikat crew (CoC, CoP, endorsement).'],
                ['label' => 'Document Types', 'route' => 'directories.document-types.index', 'active' => 'directories.document-types.*', 'module' => 'document-types', 'desc' => 'Jenis dokumen crew dan mana yang wajib.'],
                ['label' => 'Certificate Matrix', 'route' => 'directories.certificate-matrix.index', 'active' => 'directories.certificate-matrix.*', 'module' => 'certificate-matrix', 'desc' => 'Sertifikat wajib per rank dan jenis kapal. Dipakai untuk cek kelayakan dan Training Matrix.'],
                ['label' => 'Principals', 'route' => 'directories.principals.index', 'active' => 'directories.principals.*', 'module' => 'principals', 'desc' => 'Pemilik kapal / klien perusahaan.'],
                ['label' => 'Countries', 'route' => 'directories.countries.index', 'active' => 'directories.countries.*', 'module' => 'countries', 'desc' => 'Negara dan kebangsaan.'],
                ['label' => 'Ports', 'route' => 'directories.ports.index', 'active' => 'directories.ports.*', 'module' => 'ports', 'desc' => 'Pelabuhan untuk sign on dan sign off.'],
                ['label' => 'Vendors', 'route' => 'directories.vendors.index', 'active' => 'directories.vendors.*', 'module' => 'vendors', 'desc' => 'Klinik, travel agent, hotel, dan training center.'],
                ['label' => 'Banks', 'route' => 'directories.banks.index', 'active' => 'directories.banks.*', 'module' => 'banks', 'desc' => 'Daftar bank untuk rekening crew.'],
                ['label' => 'Currencies', 'route' => 'directories.currencies.index', 'active' => 'directories.currencies.*', 'module' => 'currencies', 'desc' => 'Mata uang dan kurs.'],
            ],
        ],
        [
            'key' => 'training', 'label' => 'Training', 'icon' => 'bi-mortarboard',
            'items' => [
                ['label' => 'Courses', 'route' => 'training.courses.index', 'active' => 'training.courses.*', 'module' => 'courses', 'desc' => 'Daftar training/kursus yang tersedia.'],
                ['label' => 'Schedules', 'route' => 'training.schedules.index', 'active' => 'training.schedules.*', 'module' => 'training-schedules', 'desc' => 'Jadwal training dan pesertanya.'],
                ['label' => 'Participants', 'route' => 'training.participants.index', 'active' => 'training.participants.*', 'module' => 'training-participants', 'desc' => 'Hasil training setiap crew dan penerbitan sertifikat.'],
            ],
        ],
        [
            'key' => 'services', 'label' => 'Services', 'icon' => 'bi-briefcase',
            'items' => [
                ['label' => 'Assignments', 'route' => 'services.assignments.index', 'active' => 'services.assignments.*', 'module' => 'assignments', 'desc' => 'Penempatan crew ke kapal: diajukan, disetujui, onboard, dan selesai.'],
                ['label' => 'Sign On / Sign Off', 'route' => 'services.sign.index', 'active' => 'services.sign.*', 'module' => 'sign-on-off', 'desc' => 'Catat crew yang naik (sign on) dan turun (sign off) kapal.'],
                ['label' => 'Contracts', 'route' => 'services.contracts.index', 'active' => 'services.contracts.*', 'module' => 'contracts', 'desc' => 'Kontrak kerja crew dan masa berlakunya.'],
                ['label' => 'Sea Service Records', 'route' => 'services.sea-services.index', 'active' => 'services.sea-services.*', 'module' => 'sea-services', 'desc' => 'Riwayat berlayar crew, internal maupun dari perusahaan lain.'],
                ['label' => 'Crew Change Planning', 'route' => 'services.crew-change.index', 'active' => 'services.crew-change.*', 'module' => 'crew-change', 'desc' => 'Crew yang kontraknya segera berakhir dan perlu pengganti.'],
            ],
        ],
        [
            'key' => 'vessels', 'label' => 'Vessels', 'icon' => 'bi-water',
            'items' => [
                ['label' => 'Vessel List', 'route' => 'vessels.vessels.index', 'active' => 'vessels.vessels.*', 'module' => 'vessels', 'desc' => 'Data semua kapal. Tambah kapal baru di sini.'],
                ['label' => 'Manning Scale', 'route' => 'vessels.manning-scales.index', 'active' => 'vessels.manning-scales.*', 'module' => 'manning-scales', 'desc' => 'Jumlah crew yang dibutuhkan per rank di setiap kapal.'],
                ['label' => 'Crew per Kapal', 'route' => 'vessels.crew.index', 'active' => 'vessels.crew.*', 'module' => 'vessel-crew', 'desc' => 'Susunan crew onboard tiap kapal dibanding manning scale.'],
            ],
        ],
    ],

    /*
    | Hak akses default per role (dipakai seeder). "*" = semua aksi modul.
    | Super Admin tidak perlu didaftarkan karena di-bypass via Gate::before.
    */
    'roles' => [
        'Super Admin' => [],

        'Staff Crewing' => [
            'groups' => ['crew' => '*', 'services' => '*', 'vessels' => '*', 'training' => '*', 'directories' => '*'],
            'modules' => ['dashboard' => ['view'], 'fleet' => ['view', 'view_all'], 'fleets' => ['view'], 'vessel-pics' => ['view']],
        ],

        'Staff Payroll' => [
            'groups' => ['payroll' => '*'],
            'modules' => ['dashboard' => ['view'], 'crews' => ['view']],
        ],

        'Staff Travel' => [
            'groups' => ['travel' => '*', 'services' => ['view']],
            'modules' => ['dashboard' => ['view'], 'crews' => ['view']],
        ],

        'Manager' => [
            'groups' => ['*' => ['view']],
            'modules' => ['assignments' => ['view', 'approve'], 'payrolls' => ['view', 'approve'], 'crews' => ['view', 'verify']],
        ],

        // Staf crewing yang memegang kapal tertentu (hanya melihat kapal yang menjadi tanggung jawabnya)
        'Crew Operator' => [
            'groups' => ['crew' => '*', 'services' => '*', 'training' => ['view'], 'vessels' => ['view'], 'fleet' => ['view']],
            'modules' => ['dashboard' => ['view']],
        ],
    ],

    // Aksi yang TIDAK otomatis diberikan oleh "*" (harus eksplisit)
    // view_all = melihat semua kapal di modul Fleet (tanpa itu hanya kapal yang dikelola)
    'restricted_actions' => ['approve', 'view_all', 'verify'],
];
