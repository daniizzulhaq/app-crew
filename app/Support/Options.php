<?php

namespace App\Support;

/**
 * Label (bahasa Indonesia) dan warna badge untuk semua nilai enum di aplikasi.
 * Pemakaian:  Options::get('crew_status')            -> ['standby' => 'Standby', ...]
 *             Options::label('crew_status', 'onboard') -> 'Onboard'
 *             Options::color('crew_status', 'onboard') -> 'primary'
 */
class Options
{
    public const LIST = [
        'department' => [
            'deck' => 'Deck', 'engine' => 'Engine', 'catering' => 'Catering',
        ],
        'certificate_category' => [
            'coc' => 'CoC (Kompetensi)', 'cop' => 'CoP (Keterampilan)', 'endorsement' => 'Endorsement', 'other' => 'Lainnya',
        ],
        'vendor_type' => [
            'medical_clinic' => 'Klinik Medical', 'travel_agent' => 'Travel Agent', 'hotel' => 'Hotel',
            'training_center' => 'Training Center', 'other' => 'Lainnya',
        ],
        'vessel_status' => [
            'active' => 'Aktif', 'docking' => 'Docking', 'laid_up' => 'Laid Up', 'sold' => 'Dijual', 'inactive' => 'Nonaktif',
        ],
        'crew_status' => [
            'standby' => 'Standby', 'onboard' => 'Onboard', 'leave' => 'Cuti', 'inactive' => 'Nonaktif', 'blacklisted' => 'Blacklist',
        ],
        'gender' => ['male' => 'Laki-laki', 'female' => 'Perempuan'],
        'marital_status' => [
            'single' => 'Belum Menikah', 'married' => 'Menikah', 'divorced' => 'Cerai', 'widowed' => 'Duda/Janda',
        ],
        'religion' => [
            'Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu',
            'Buddha' => 'Buddha', 'Konghucu' => 'Konghucu', 'Lainnya' => 'Lainnya',
        ],
        'relationship' => [
            'spouse' => 'Suami/Istri', 'father' => 'Ayah', 'mother' => 'Ibu', 'child' => 'Anak',
            'sibling' => 'Saudara Kandung', 'other' => 'Lainnya',
        ],
        'applicant_status' => [
            'new' => 'Baru', 'selection' => 'Seleksi', 'interview' => 'Interview', 'accepted' => 'Diterima', 'rejected' => 'Ditolak',
        ],
        'medical_result' => [
            'fit' => 'Fit', 'fit_with_restriction' => 'Fit dengan Catatan', 'unfit' => 'Unfit',
        ],
        'assignment_status' => [
            'proposed' => 'Diajukan', 'approved' => 'Disetujui', 'onboard' => 'Onboard', 'completed' => 'Selesai', 'cancelled' => 'Batal',
        ],
        'sign_off_reason' => [
            'contract_end' => 'Kontrak Selesai', 'medical' => 'Alasan Medis', 'family' => 'Alasan Keluarga',
            'dismissal' => 'Diberhentikan', 'transfer' => 'Pindah Kapal', 'other' => 'Lainnya',
        ],
        'sea_service_source' => ['internal' => 'Internal', 'external' => 'Eksternal'],
        'appraiser_rank' => [
            'master' => 'Master', 'chief_officer' => 'Chief Officer', 'chief_engineer' => 'Chief Engineer',
            'second_engineer' => '2nd Engineer', 'other' => 'Lainnya',
        ],
        'appraisal_aspects' => [
            'competence' => 'Kompetensi Teknis', 'safety' => 'Kesadaran Keselamatan', 'teamwork' => 'Kerja Sama Tim',
            'discipline' => 'Disiplin', 'leadership' => 'Kepemimpinan', 'communication' => 'Komunikasi',
            'conduct' => 'Sikap & Perilaku',
        ],
        'training_status' => [
            'planned' => 'Direncanakan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'cancelled' => 'Batal',
        ],
        'training_result' => ['pending' => 'Belum Dinilai', 'passed' => 'Lulus', 'failed' => 'Tidak Lulus'],
        'travel_purpose' => [
            'join' => 'Join Kapal', 'sign_off' => 'Pulang (Sign Off)', 'training' => 'Training', 'medical' => 'Medical', 'other' => 'Lainnya',
        ],
        'travel_status' => [
            'submitted' => 'Diajukan', 'booked' => 'Dipesan', 'completed' => 'Selesai', 'cancelled' => 'Batal',
        ],
        'transport_type' => [
            'flight' => 'Pesawat', 'ship' => 'Kapal Laut', 'train' => 'Kereta', 'bus' => 'Bus', 'other' => 'Lainnya',
        ],
        'allotment_type' => ['fixed' => 'Nominal Tetap', 'percentage' => 'Persentase'],
        'cash_advance_status' => ['unpaid' => 'Belum Lunas', 'partial' => 'Sebagian', 'settled' => 'Lunas'],
        'payroll_status' => ['draft' => 'Draft', 'approved' => 'Disetujui', 'paid' => 'Dibayar'],
        'pic_role' => [
            'crewing_manager' => 'Crewing Manager', 'crew_operator' => 'Crew Operator',
            'technical_superintendent' => 'Technical Superintendent', 'marine_superintendent' => 'Marine Superintendent', 'other' => 'Lainnya',
        ],
        'expiry_level' => [
            'expired' => 'Expired', 'critical' => 'Segera Expired', 'warning' => 'Akan Expired', 'valid' => 'Berlaku', 'none' => 'Seumur Hidup',
        ],
    ];

    public const COLORS = [
        'vessel_status'      => ['active' => 'success', 'docking' => 'warning', 'laid_up' => 'secondary', 'sold' => 'dark', 'inactive' => 'secondary'],
        'crew_status'        => ['standby' => 'success', 'onboard' => 'primary', 'leave' => 'info', 'inactive' => 'secondary', 'blacklisted' => 'danger'],
        'applicant_status'   => ['new' => 'secondary', 'selection' => 'info', 'interview' => 'primary', 'accepted' => 'success', 'rejected' => 'danger'],
        'medical_result'     => ['fit' => 'success', 'fit_with_restriction' => 'warning', 'unfit' => 'danger'],
        'assignment_status'  => ['proposed' => 'warning', 'approved' => 'info', 'onboard' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'],
        'training_status'    => ['planned' => 'secondary', 'ongoing' => 'primary', 'completed' => 'success', 'cancelled' => 'dark'],
        'training_result'    => ['pending' => 'secondary', 'passed' => 'success', 'failed' => 'danger'],
        'travel_status'      => ['submitted' => 'warning', 'booked' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'],
        'cash_advance_status' => ['unpaid' => 'danger', 'partial' => 'warning', 'settled' => 'success'],
        'payroll_status'     => ['draft' => 'secondary', 'approved' => 'info', 'paid' => 'success'],
        'expiry_level'       => ['expired' => 'danger', 'critical' => 'orange', 'warning' => 'warning', 'valid' => 'success', 'none' => 'light'],
    ];

    public static function get(string $key): array
    {
        return array_map(fn ($label) => __($label), self::LIST[$key] ?? []);
    }

    public static function keys(string $key): array
    {
        return array_keys(self::get($key));
    }

    /** Translate known display values while preserving names and custom data. */
    public static function translateValue(mixed $value): mixed
    {
        return is_string($value) && app('translator')->hasForLocale($value, app()->getLocale())
            ? __($value) : $value;
    }

    public static function label(string $key, ?string $value): string
    {
        return $value === null ? '—' : __(self::LIST[$key][$value] ?? ucfirst(str_replace('_', ' ', $value)));
    }

    public static function color(string $key, ?string $value): string
    {
        return self::COLORS[$key][$value] ?? 'secondary';
    }

    /** HTML badge siap pakai untuk status. */
    public static function badge(string $key, ?string $value): string
    {
        if ($value === null) {
            return '<span class="text-muted">—</span>';
        }

        return sprintf('<span class="badge badge-%s">%s</span>', e(self::color($key, $value)), e(self::label($key, $value)));
    }
}
