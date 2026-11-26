<?php

namespace Tests\Fixtures\Seeders;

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

/**
 * Master data Directories (negara, mata uang, bank, rank, jenis kapal, sertifikat STCW, dokumen,
 * certificate matrix, principal, pelabuhan, vendor).
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Countries ----------
        $countries = [
            ['ID', 'Indonesia', 'Indonesian', '+62'], ['SG', 'Singapore', 'Singaporean', '+65'], ['MY', 'Malaysia', 'Malaysian', '+60'],
            ['PH', 'Philippines', 'Filipino', '+63'], ['PA', 'Panama', 'Panamanian', '+507'], ['LR', 'Liberia', 'Liberian', '+231'],
            ['MH', 'Marshall Islands', 'Marshallese', '+692'], ['HK', 'Hong Kong', 'Hongkonger', '+852'], ['CN', 'China', 'Chinese', '+86'],
            ['JP', 'Japan', 'Japanese', '+81'], ['KR', 'South Korea', 'Korean', '+82'], ['NL', 'Netherlands', 'Dutch', '+31'],
            ['AE', 'United Arab Emirates', 'Emirati', '+971'], ['TH', 'Thailand', 'Thai', '+66'], ['VN', 'Vietnam', 'Vietnamese', '+84'],
            ['US', 'United States', 'American', '+1'],
        ];
        foreach ($countries as [$code, $name, $nat, $phone]) {
            Country::updateOrCreate(['code' => $code], ['name' => $name, 'nationality' => $nat, 'phone_code' => $phone]);
        }
        $c = Country::pluck('id', 'code');

        // ---------- Currencies ----------
        foreach ([['IDR', 'Rupiah', 'Rp', 1], ['USD', 'US Dollar', '$', 16200], ['SGD', 'Singapore Dollar', 'S$', 12100], ['EUR', 'Euro', '€', 17500]] as [$code, $name, $sym, $rate]) {
            Currency::updateOrCreate(['code' => $code], ['name' => $name, 'symbol' => $sym, 'rate_to_idr' => $rate, 'is_active' => true]);
        }

        // ---------- Banks ----------
        foreach ([['014', 'Bank Central Asia (BCA)', 'CENAIDJA', 'ID'], ['008', 'Bank Mandiri', 'BMRIIDJA', 'ID'], ['009', 'Bank Negara Indonesia (BNI)', 'BNINIDJA', 'ID'],
            ['002', 'Bank Rakyat Indonesia (BRI)', 'BRINIDJA', 'ID'], ['022', 'CIMB Niaga', 'BNIAIDJA', 'ID'], ['011', 'Bank Danamon', 'BDINIDJA', 'ID'],
            ['7171', 'DBS Bank', 'DBSSSGSG', 'SG']] as [$code, $name, $swift, $cc]) {
            Bank::updateOrCreate(['name' => $name], ['code' => $code, 'swift_code' => $swift, 'country_id' => $c[$cc], 'is_active' => true]);
        }

        // ---------- Ranks ----------
        $ranks = [
            ['MST', 'Master', 'deck', true, 1], ['C/O', 'Chief Officer', 'deck', true, 2], ['2/O', 'Second Officer', 'deck', true, 3],
            ['3/O', 'Third Officer', 'deck', true, 4], ['BSN', 'Bosun', 'deck', false, 5], ['AB', 'Able Seaman', 'deck', false, 6],
            ['OS', 'Ordinary Seaman', 'deck', false, 7], ['D/C', 'Deck Cadet', 'deck', false, 8],
            ['C/E', 'Chief Engineer', 'engine', true, 1], ['2/E', 'Second Engineer', 'engine', true, 2], ['3/E', 'Third Engineer', 'engine', true, 3],
            ['4/E', 'Fourth Engineer', 'engine', true, 4], ['ETO', 'Electro Technical Officer', 'engine', true, 5], ['FTR', 'Fitter', 'engine', false, 6],
            ['OLR', 'Oiler', 'engine', false, 7], ['WPR', 'Wiper', 'engine', false, 8], ['E/C', 'Engine Cadet', 'engine', false, 9],
            ['CCK', 'Chief Cook', 'catering', false, 1], ['MSM', 'Messman', 'catering', false, 2],
        ];
        foreach ($ranks as [$code, $name, $dept, $officer, $order]) {
            Rank::updateOrCreate(['code' => $code], ['name' => $name, 'department' => $dept, 'is_officer' => $officer, 'sort_order' => $order, 'is_active' => true]);
        }

        // ---------- Vessel Types ----------
        foreach ([['BC', 'Bulk Carrier', 'Kapal curah kering'], ['OT', 'Oil Tanker', 'Kapal tanker minyak'], ['CT', 'Chemical Tanker', 'Kapal tanker kimia'],
            ['CV', 'Container Vessel', 'Kapal peti kemas'], ['TUG', 'Tug Boat', 'Kapal tunda'], ['OSV', 'Offshore Supply Vessel', 'Kapal pendukung lepas pantai']] as [$code, $name, $desc]) {
            VesselType::updateOrCreate(['code' => $code], ['name' => $name, 'description' => $desc, 'is_active' => true]);
        }

        // ---------- Certificate Types (STCW) ----------
        $certs = [
            ['ANT-I', 'Ahli Nautika Tingkat I (CoC)', 'coc', true, 60], ['ANT-II', 'Ahli Nautika Tingkat II (CoC)', 'coc', true, 60],
            ['ANT-III', 'Ahli Nautika Tingkat III (CoC)', 'coc', true, 60], ['ATT-I', 'Ahli Teknika Tingkat I (CoC)', 'coc', true, 60],
            ['ATT-II', 'Ahli Teknika Tingkat II (CoC)', 'coc', true, 60], ['ATT-III', 'Ahli Teknika Tingkat III (CoC)', 'coc', true, 60],
            ['ETO', 'Electro Technical Officer (CoC)', 'coc', true, 60],
            ['BST', 'Basic Safety Training', 'cop', true, 60], ['SAT', 'Security Awareness Training', 'cop', false, null],
            ['SDSD', 'Seafarers with Designated Security Duties', 'cop', false, null], ['AFF', 'Advanced Fire Fighting', 'cop', true, 60],
            ['PSCRB', 'Proficiency in Survival Craft & Rescue Boat', 'cop', true, 60], ['MEFA', 'Medical First Aid', 'cop', true, 60],
            ['MC', 'Medical Care', 'cop', true, 60], ['GMDSS', 'GMDSS General Operator', 'endorsement', true, 60],
            ['ECDIS', 'ECDIS', 'cop', true, 60], ['BRM', 'Bridge Resource Management', 'cop', false, null], ['ERM', 'Engine Room Resource Management', 'cop', false, null],
            ['BOCT', 'Basic Oil & Chemical Tanker Cargo Operation', 'cop', true, 60], ['AOT', 'Advanced Oil Tanker Cargo Operation', 'cop', true, 60],
            ['ACT', 'Advanced Chemical Tanker Cargo Operation', 'cop', true, 60], ['RFPNW', 'Rating Forming Part of a Navigational Watch', 'cop', false, null],
            ['RFPEW', 'Rating Forming Part of an Engineering Watch', 'cop', false, null], ['SCK', 'Ship Cook Certificate', 'cop', false, null],
        ];
        foreach ($certs as [$code, $name, $cat, $exp, $months]) {
            CertificateType::updateOrCreate(['code' => $code], ['name' => $name, 'category' => $cat, 'has_expiry' => $exp, 'validity_months' => $months, 'is_active' => true]);
        }

        // ---------- Document Types ----------
        foreach ([['PASPOR', 'Paspor', true, true], ['BKPELAUT', 'Buku Pelaut (Seaman Book)', true, true], ['KODEPELAUT', 'Kode Pelaut', false, true],
            ['KTP', 'KTP', false, false], ['YELLOW', 'Yellow Fever Vaccination', true, false], ['USVISA', 'US C1/D Visa', true, false]] as [$code, $name, $exp, $mand]) {
            DocumentType::updateOrCreate(['code' => $code], ['name' => $name, 'has_expiry' => $exp, 'is_mandatory' => $mand, 'is_active' => true]);
        }

        $this->seedMatrix();

        // ---------- Principals ----------
        foreach ([['PBS', 'Pacific Bulk Shipping Pte Ltd', 'SG', 'Mr. Tan Wei Ming', 'crewing@pacificbulk.example'],
            ['NTL', 'Nusantara Tanker Lines', 'ID', 'Bpk. Agus Salim', 'crew@nusantaratanker.example'],
            ['OCS', 'Oceanic Container Services Ltd', 'HK', 'Ms. Chan Mei Ling', 'marine@oceanic.example'],
            ['MOS', 'Marina Offshore Sdn Bhd', 'MY', 'En. Rahman Yusof', 'ops@marinaoffshore.example']] as [$code, $name, $cc, $cp, $email]) {
            Principal::updateOrCreate(['code' => $code], ['name' => $name, 'country_id' => $c[$cc], 'contact_person' => $cp, 'email' => $email, 'is_active' => true]);
        }

        // ---------- Ports ----------
        foreach ([['IDTPP', 'Tanjung Priok', 'ID'], ['IDSUB', 'Tanjung Perak', 'ID'], ['IDBPN', 'Balikpapan', 'ID'], ['IDBTM', 'Batam', 'ID'],
            ['IDMAK', 'Makassar', 'ID'], ['SGSIN', 'Singapore', 'SG'], ['MYPKG', 'Port Klang', 'MY'], ['CNSHA', 'Shanghai', 'CN'],
            ['HKHKG', 'Hong Kong', 'HK'], ['NLRTM', 'Rotterdam', 'NL'], ['AEJEA', 'Jebel Ali', 'AE'], ['KRPUS', 'Busan', 'KR']] as [$code, $name, $cc]) {
            Port::updateOrCreate(['code' => $code], ['name' => $name, 'country_id' => $c[$cc]]);
        }

        // ---------- Vendors ----------
        foreach ([['Klinik Pelaut Sehat', 'medical_clinic', 'Jakarta'], ['RS Pelabuhan Medika', 'medical_clinic', 'Surabaya'],
            ['Samudra Tour & Travel', 'travel_agent', 'Jakarta'], ['Bahari Travel Service', 'travel_agent', 'Batam'],
            ['Hotel Pelabuhan Priok', 'hotel', 'Jakarta'], ['Harbour View Hotel Batam', 'hotel', 'Batam'],
            ['Maritime Training Center Jakarta', 'training_center', 'Jakarta'], ['Akademi Pelaut Nusantara', 'training_center', 'Semarang']] as [$name, $type, $city]) {
            Vendor::updateOrCreate(['name' => $name], ['type' => $type, 'country_id' => $c['ID'], 'city' => $city, 'phone' => '+62 21 '.rand(4000000, 4999999), 'is_active' => true]);
        }
    }

    /** Sertifikat wajib per rank x jenis kapal. */
    protected function seedMatrix(): void
    {
        $r = Rank::pluck('id', 'code');
        $ct = CertificateType::pluck('id', 'code');

        $base = ['BST', 'SAT'];
        $byRank = [
            'MST' => ['ANT-I', 'AFF', 'PSCRB', 'MC', 'GMDSS', 'ECDIS', 'BRM', 'SDSD'],
            'C/O' => ['ANT-II', 'AFF', 'PSCRB', 'MC', 'GMDSS', 'ECDIS', 'BRM', 'SDSD'],
            '2/O' => ['ANT-III', 'AFF', 'PSCRB', 'MEFA', 'GMDSS', 'ECDIS'],
            '3/O' => ['ANT-III', 'AFF', 'PSCRB', 'MEFA', 'GMDSS', 'ECDIS'],
            'BSN' => ['RFPNW', 'PSCRB', 'SDSD'], 'AB' => ['RFPNW', 'PSCRB'], 'OS' => ['RFPNW'], 'D/C' => [],
            'C/E' => ['ATT-I', 'AFF', 'PSCRB', 'MEFA', 'ERM'], '2/E' => ['ATT-II', 'AFF', 'PSCRB', 'MEFA', 'ERM'],
            '3/E' => ['ATT-III', 'AFF', 'PSCRB', 'MEFA'], '4/E' => ['ATT-III', 'AFF', 'PSCRB', 'MEFA'], 'ETO' => ['ETO', 'AFF', 'PSCRB'],
            'FTR' => ['RFPEW', 'PSCRB'], 'OLR' => ['RFPEW', 'PSCRB'], 'WPR' => ['RFPEW'], 'E/C' => [],
            'CCK' => ['SCK'], 'MSM' => [],
        ];
        $tankerSenior = ['MST', 'C/O', 'C/E', '2/E'];

        foreach (VesselType::all() as $vt) {
            foreach ($byRank as $rank => $list) {
                $codes = array_merge($base, $list);
                if (in_array($vt->code, ['OT', 'CT'])) {
                    $codes[] = 'BOCT';
                    if (in_array($rank, $tankerSenior)) {
                        $codes[] = $vt->code === 'OT' ? 'AOT' : 'ACT';
                    }
                }
                if ($vt->code === 'TUG') {   // kapal tunda tidak wajib ECDIS & GMDSS
                    $codes = array_diff($codes, ['ECDIS', 'GMDSS', 'BRM']);
                }
                foreach (array_unique($codes) as $code) {
                    CertificateMatrix::firstOrCreate(['rank_id' => $r[$rank], 'vessel_type_id' => $vt->id, 'certificate_type_id' => $ct[$code]]);
                }
            }
        }
    }
}
