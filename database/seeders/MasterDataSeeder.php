<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\DelayReason;
use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\Subdistrict;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Musim Haji
        HajjSeason::updateOrCreate(
            ['hijri_year' => 1448],
            [
                'gregorian_year' => 2027,
                'name' => 'Musim Haji 1448 H / 2027 M',
                'default_bpih_amount' => 58146279.00,
                'repayment_deadline' => '2026-12-31',
                'passport_deadline' => '2027-01-31',
                'is_active' => true,
            ]
        );

        HajjSeason::updateOrCreate(
            ['hijri_year' => 1449],
            [
                'gregorian_year' => 2028,
                'name' => 'Musim Haji 1449 H / 2028 M',
                'default_bpih_amount' => 58146279.00,
                'repayment_deadline' => '2027-12-31',
                'passport_deadline' => '2028-01-31',
                'is_active' => false,
            ]
        );

        // 2. Master Wilayah (4 Kecamatan & 34 Kelurahan Kota Pasuruan - Sheet 1)
        $regions = [
            'GADINGREJO' => [
                ['name' => 'KARANGKETUG', 'postal_code' => '67135'],
                ['name' => 'GENTONG', 'postal_code' => '67139'],
                ['name' => 'SEBANI', 'postal_code' => '67139'],
                ['name' => 'PETAHUNAN', 'postal_code' => '67136'],
                ['name' => 'BUKIR', 'postal_code' => '67138'],
                ['name' => 'RANDUSARI', 'postal_code' => '67136'],
                ['name' => 'KRAPYAKREJO', 'postal_code' => '67137'],
                ['name' => 'GADINGREJO', 'postal_code' => '67134'],
            ],
            'PURWOREJO' => [
                ['name' => 'POHJENTREK', 'postal_code' => '67119'],
                ['name' => 'WIROGUNAN', 'postal_code' => '67118'],
                ['name' => 'TEMBOKREJO', 'postal_code' => '67118'],
                ['name' => 'PURUTREJO', 'postal_code' => '67117'],
                ['name' => 'KEBONAGUNG', 'postal_code' => '67116'],
                ['name' => 'PURWOREJO', 'postal_code' => '67115'],
                ['name' => 'SEKARGADUNG', 'postal_code' => '67127'],
            ],
            'BUGUL KIDUL' => [
                ['name' => 'KEPEL', 'postal_code' => '67129'],
                ['name' => 'BLANDONGAN', 'postal_code' => '67128'],
                ['name' => 'TAPAAN', 'postal_code' => '67129'],
                ['name' => 'BAKALAN', 'postal_code' => '67128'],
                ['name' => 'KRAMPYANGAN', 'postal_code' => '67127'],
                ['name' => 'BUGUL KIDUL', 'postal_code' => '67121'],
            ],
            'PANGGUNGREJO' => [
                ['name' => 'KARANGANYAR', 'postal_code' => '67131'],
                ['name' => 'TAMBAAN', 'postal_code' => '67133'],
                ['name' => 'TRAJENG', 'postal_code' => '67132'],
                ['name' => 'BANGILAN', 'postal_code' => '67111'],
                ['name' => 'KEBONSARI', 'postal_code' => '67114'],
                ['name' => 'MAYANGAN', 'postal_code' => '67112'],
                ['name' => 'NGEMPLAKREJO', 'postal_code' => '67113'],
                ['name' => 'PETAMANAN', 'postal_code' => '67126'],
                ['name' => 'PEKUNCEN', 'postal_code' => '67126'],
                ['name' => 'BUGUL LOR', 'postal_code' => '67122'],
                ['name' => 'KANDANGSAPI', 'postal_code' => '67125'],
                ['name' => 'PANGGUNGREJO', 'postal_code' => '67124'],
                ['name' => 'MANDARANREJO', 'postal_code' => '67123'],
            ],
        ];

        foreach ($regions as $districtName => $subdistricts) {
            $district = District::updateOrCreate(
                ['name' => $districtName],
                [
                    'province_code' => '1300',
                    'province_name' => 'JAWA TIMUR',
                    'city_code' => '1304',
                    'city_name' => 'KOTA PASURUAN',
                ]
            );

            foreach ($subdistricts as $sub) {
                Subdistrict::updateOrCreate(
                    ['district_id' => $district->id, 'name' => $sub['name']],
                    ['postal_code' => $sub['postal_code']]
                );
            }
        }

        // 3. Master KBIHU (Sheet 2)
        $kbihus = [
            ['code' => 'ASSALAM', 'name' => 'KBIHU ASSALAM', 'aliases' => ['ASSALAM', 'KBIHU ASSALAM'], 'is_non_kbihu' => false],
            ['code' => 'MAKKAH_MADINAH', 'name' => 'KBIHU MAKKAH MADINAH', 'aliases' => ['MAKKAH MADINAH', 'KBIHU MAKKAH MADINAH'], 'is_non_kbihu' => false],
            ['code' => 'AL_KAUTSAR', 'name' => 'KBIHU AL-KAUTSAR', 'aliases' => ['AL-KAUTSAR', 'AL KAUTSAR', 'KBIHU AL-KAUTSAR', 'KBIHU AL KAUTSAR'], 'is_non_kbihu' => false],
            ['code' => 'ROSANA', 'name' => 'KBIHU ROSANA', 'aliases' => ['ROSANA', 'KBIHU ROSANA'], 'is_non_kbihu' => false],
            ['code' => 'NURUL_ANWAR', 'name' => 'KBIHU NURUL ANWAR', 'aliases' => ['NURUL ANWAR', 'KBIHU NURUL ANWAR'], 'is_non_kbihu' => false],
            ['code' => 'AL_ABRAR', 'name' => 'KBIHU AL ABRAR', 'aliases' => ['AL ABRAR', 'AL-ABRAR', 'KBIHU AL ABRAR'], 'is_non_kbihu' => false],
            ['code' => 'NON_KBIHU', 'name' => 'NON KBIHU', 'aliases' => ['NON KBIHU', 'MANDIRI'], 'is_non_kbihu' => true],
        ];

        foreach ($kbihus as $k) {
            Kbihu::updateOrCreate(['code' => $k['code']], $k);
        }

        // 4. Master Bank & Cabang BPS-BPIH (Sheet 3, 5, 6)
        $banks = [
            [
                'code' => '451',
                'name' => 'BANK SYARIAH IND.',
                'branches' => [
                    ['user_code' => 'Z054S3', 'branch_name' => 'KC PASURUAN SUDIRMAN'],
                    ['user_code' => 'F047K1', 'branch_name' => 'KCP PASURUAN SUDIRMAN 1'],
                    ['user_code' => 'N926S7', 'branch_name' => 'KCP PASURUAN BALAIKOTA'],
                    ['user_code' => 'F419K1', 'branch_name' => 'KCP PANDAAN A YANI'],
                    ['user_code' => 'F429K1', 'branch_name' => 'KCP MALANG LAWANG'],
                    ['user_code' => 'F532K1', 'branch_name' => 'KCP BSI F532K1'],
                    ['user_code' => 'F032K1', 'branch_name' => 'KCP BSI F032K1'],
                ],
            ],
            [
                'code' => '147',
                'name' => 'BANK MUAMALAT IND.',
                'branches' => [
                    ['user_code' => 'M781D4', 'branch_name' => 'CAPEM PASURUAN'],
                    ['user_code' => 'M782D4', 'branch_name' => 'CAPEM PROBOLINGGO'],
                ],
            ],
            [
                'code' => '114',
                'name' => 'BANK JATIM',
                'branches' => [
                    ['user_code' => 'L023D7', 'branch_name' => 'CABANG PASURUAN'],
                ],
            ],
            [
                'code' => '506',
                'name' => 'MEGA SYARIAH',
                'branches' => [
                    ['user_code' => 'W010MS', 'branch_name' => 'KCP SURABAYA SEMUT'],
                ],
            ],
            [
                'code' => 'BSN',
                'name' => 'BSN',
                'branches' => [
                    ['user_code' => 'T00002', 'branch_name' => 'KC SURABAYA'],
                ],
            ],
        ];

        foreach ($banks as $bankData) {
            $bank = Bank::updateOrCreate(
                ['name' => $bankData['name']],
                ['code' => $bankData['code']]
            );

            foreach ($bankData['branches'] as $branch) {
                BankBranch::updateOrCreate(
                    ['user_code' => $branch['user_code']],
                    ['bank_id' => $bank->id, 'branch_name' => $branch['branch_name']]
                );
            }
        }

        // 5. Master Kategori Alasan Tunda (Sheet 4)
        $delayReasons = [
            ['code' => 'EKONOMI', 'name' => 'Faktor Ekonomi / Kendala Finansial'],
            ['code' => 'MENUNGGU_PASANGAN', 'name' => 'Menunggu Suami / Istri'],
            ['code' => 'PENGGABUNGAN_MAHRAM', 'name' => 'Menunggu Penggabungan Mahram / Keluarga'],
            ['code' => 'SUDAH_HAJI', 'name' => 'Terdeteksi Sudah Pernah Haji'],
            ['code' => 'KESEHATAN', 'name' => 'Kondisi Kesehatan Tidak Memungkinkan'],
            ['code' => 'PENDIDIKAN_PEKERJAAN', 'name' => 'Masih Kuliah / Bekerja'],
            ['code' => 'WAFAT', 'name' => 'Wafat'],
            ['code' => 'LAINNYA', 'name' => 'Lainnya'],
        ];

        foreach ($delayReasons as $reason) {
            DelayReason::updateOrCreate(['code' => $reason['code']], $reason);
        }
    }
}
