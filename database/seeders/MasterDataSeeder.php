<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\CertificateMatrix;
use App\Models\CertificateType;
use App\Models\Country;
use App\Models\Currency;
use App\Models\DocumentType;
use App\Models\Port;
use App\Models\Principal;
use App\Models\Rank;
use App\Models\Vendor;
use App\Models\VesselType;
use Illuminate\Database\Seeder;

/** Satu contoh setiap direktori. Tidak menimpa data yang sudah diedit. */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $country = Country::firstOrCreate(['code' => 'ID'], [
            'name' => 'Indonesia', 'nationality' => 'Indonesian', 'phone_code' => '+62',
        ]);
        Currency::firstOrCreate(['code' => 'IDR'], [
            'name' => 'Rupiah', 'symbol' => 'Rp', 'rate_to_idr' => 1, 'is_active' => true,
        ]);
        Bank::firstOrCreate(['code' => '014'], [
            'name' => 'Bank Central Asia (BCA)', 'swift_code' => 'CENAIDJA',
            'country_id' => $country->id, 'is_active' => true,
        ]);
        $rank = Rank::firstOrCreate(['code' => 'AB'], [
            'name' => 'Able Seaman', 'department' => 'deck', 'is_officer' => false,
            'sort_order' => 1, 'is_active' => true,
        ]);
        $vesselType = VesselType::firstOrCreate(['code' => 'BC'], [
            'name' => 'Bulk Carrier', 'description' => 'Contoh kapal curah kering', 'is_active' => true,
        ]);
        $certificateType = CertificateType::firstOrCreate(['code' => 'BST'], [
            'name' => 'Basic Safety Training', 'category' => 'cop',
            'has_expiry' => true, 'validity_months' => 60, 'is_active' => true,
        ]);
        DocumentType::firstOrCreate(['code' => 'PASPOR'], [
            'name' => 'Paspor', 'has_expiry' => true, 'is_mandatory' => true, 'is_active' => true,
        ]);
        CertificateMatrix::firstOrCreate([
            'rank_id' => $rank->id, 'vessel_type_id' => $vesselType->id,
            'certificate_type_id' => $certificateType->id,
        ]);
        Principal::firstOrCreate(['code' => 'NTL'], [
            'name' => 'Nusantara Shipping (Contoh)', 'country_id' => $country->id,
            'contact_person' => 'Kontak Contoh', 'email' => 'principal@example.com', 'is_active' => true,
        ]);
        Port::firstOrCreate(['code' => 'IDTPP'], [
            'name' => 'Tanjung Priok', 'country_id' => $country->id,
        ]);
        Vendor::firstOrCreate(['name' => 'Klinik Pelaut (Contoh)'], [
            'type' => 'medical_clinic', 'country_id' => $country->id,
            'city' => 'Jakarta', 'phone' => '+62 21 4000000', 'is_active' => true,
        ]);
    }
}
