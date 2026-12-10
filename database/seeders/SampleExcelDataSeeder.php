<?php

namespace Database\Seeders;

use App\Models\BankBranch;
use App\Models\DelayReason;
use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimHealthRecord;
use App\Models\PilgrimMutation;
use App\Models\PilgrimPayment;
use App\Models\Subdistrict;
use App\Services\Imports\DataSanitizerService;
use App\Services\Mitigation\MitigationEngineService;
use Illuminate\Database\Seeder;

class SampleExcelDataSeeder extends Seeder
{
    public function run(): void
    {
        $season = HajjSeason::where('hijri_year', 1448)->firstOrFail();
        $sanitizer = app(DataSanitizerService::class);
        $engine = app(MitigationEngineService::class);

        $districts = District::pluck('id', 'name');
        $subdistricts = Subdistrict::all()->keyBy(fn ($s) => strtoupper($s->name));
        $kbihus = Kbihu::pluck('id', 'code');
        $branches = BankBranch::pluck('id', 'user_code');
        $delayReasons = DelayReason::pluck('id', 'code');

        // Data representatif langsung dari Excel operasional Kota Pasuruan
        $rows = [
            // --- BERANGKAT + LUNAS + ISTITHAAH + TERIMA (Siap Berangkat) ---
            [
                'no_porsi' => '1300578259', 'no_spph' => '130400616', 'nik' => '3575035003740002',
                'full_name' => 'YULMINA', 'father_name' => 'NASAR', 'gender' => 'P',
                'birth_place' => 'PROBOLINGGO', 'birth_date' => '1974-03-10', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SLTA',
                'address' => 'JELAKREJO RT.004/005', 'desa' => 'BLANDONGAN', 'kec' => 'BUGUL KIDUL', 'phone' => '81331567197',
                'registered_at' => '2011-11-30', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ASSALAM', 'branch' => 'Z054S3', 'rek' => '1005180925',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-12', 'repayment' => 29728465, 'benefit' => 3417814,
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935567', 'passport_exp' => '2036-08-20',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40675703', 'verif' => 'TERIMA', 'verif_at' => '2026-11-09', 'verif_by' => 'EKI',
            ],
            [
                'no_porsi' => '1300617284', 'no_spph' => '130400188', 'nik' => '3575021808700003',
                'full_name' => 'BUDIMAN AGUS SANTOSO', 'father_name' => 'ABDUR RACHMAN FADALI', 'gender' => 'L',
                'birth_place' => 'SUMENEP', 'birth_date' => '1970-08-18', 'occupation' => 'Swasta', 'education' => 'S1',
                'address' => 'GRIYA PERMATA TEMBOK F-3 RT.004/004', 'desa' => 'TEMBOKREJO', 'kec' => 'PURWOREJO', 'phone' => '81217352990',
                'registered_at' => '2012-03-07', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ASSALAM', 'branch' => 'Z054S3', 'rek' => '1006047118',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-11', 'repayment' => 29728466, 'benefit' => 3417813,
                'passport_status' => 'SUDAH', 'passport_no' => 'X7414020', 'passport_exp' => '2030-10-15',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40509702', 'verif' => 'TERIMA', 'verif_at' => '2026-11-11', 'verif_by' => 'EKI',
            ],
            [
                'no_porsi' => '1300605343', 'no_spph' => '130400639', 'nik' => '3575016808680001',
                'full_name' => 'RUKAIYATI', 'father_name' => 'SAFII', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1968-08-28', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SD',
                'address' => 'KRAPYAKREJO RT.003/004', 'desa' => 'KRAPYAKREJO', 'kec' => 'GADINGREJO', 'phone' => '85731294550',
                'registered_at' => '2012-01-27', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'F047K1', 'rek' => '470159859',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-19', 'repayment' => 29728466, 'benefit' => 3417813,
                'passport_status' => 'SUDAH', 'passport_no' => 'E8718815', 'passport_exp' => '2034-10-17',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40903111', 'verif' => 'TERIMA', 'verif_at' => '2026-11-17', 'verif_by' => 'Bimo Aryo',
            ],
            [
                'no_porsi' => '1300706737', 'no_spph' => '130400844', 'nik' => '3575022702760001',
                'full_name' => 'BIMA FINANTO', 'father_name' => 'SOEDIJANTO', 'gender' => 'L',
                'birth_place' => 'KEDIRI', 'birth_date' => '1976-02-27', 'occupation' => 'Swasta', 'education' => 'S1',
                'address' => 'PERUM TEMBOK MAS PERMAI II-A 08 RT5/RW5', 'desa' => 'TEMBOKREJO', 'kec' => 'PURWOREJO', 'phone' => '8113183222',
                'registered_at' => '2012-12-07', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ROSANA', 'branch' => 'Z054S3', 'rek' => '1008900001',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-20', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'X8207005', 'passport_exp' => '2030-12-11',
                'biovisa' => 'SUDAH', 'biovisa_no' => '41381538', 'verif' => 'TERIMA', 'verif_at' => '2026-11-13', 'verif_by' => 'Nadya Lubis',
            ],
            [
                'no_porsi' => '1300683603', 'no_spph' => '130400692', 'nik' => '3575034409720002',
                'full_name' => 'FATHIYATURROHMAH', 'father_name' => 'KUSMAN', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1972-09-04', 'occupation' => 'Swasta', 'education' => 'S1',
                'address' => 'JL SEKARGADUNG RT.3/RW.2', 'desa' => 'SEKARGADUNG', 'kec' => 'PURWOREJO', 'phone' => '85105670067',
                'registered_at' => '2012-10-31', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'AL_KAUTSAR', 'branch' => 'L023D7', 'rek' => '235089840',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-17', 'repayment' => 29728466, 'benefit' => 3417813,
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935936', 'passport_exp' => '2031-09-02',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40988777', 'verif' => 'TERIMA', 'verif_at' => '2026-11-17', 'verif_by' => 'Dhimas Rais',
            ],
            [
                'no_porsi' => '1300727215', 'no_spph' => '130400012', 'nik' => '3575012706650003',
                'full_name' => 'JUNIADI', 'father_name' => 'SUNARSO', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1965-06-27', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'JL. URIP SUMOHARJO RT.002/002', 'desa' => 'BUKIR', 'kec' => 'GADINGREJO', 'phone' => '8123385620',
                'registered_at' => '2013-01-04', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NURUL_ANWAR', 'branch' => 'F047K1', 'rek' => '7048030909',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-11', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935067', 'passport_exp' => '2031-08-05',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40577862', 'verif' => 'TERIMA', 'verif_at' => '2026-11-09', 'verif_by' => 'EKI',
            ],
            [
                'no_porsi' => '1300719358', 'no_spph' => '130400901', 'nik' => '3575025510760003',
                'full_name' => 'ERLINDA ISTIKHATIN', 'father_name' => 'HASANAN (ALM)', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1976-10-15', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'PERUM TAMBAK UDAN M 19/20 RT3/RW8', 'desa' => 'KEBONAGUNG', 'kec' => 'PURWOREJO', 'phone' => '85336297632',
                'registered_at' => '2012-12-21', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'Z054S3', 'rek' => '1009990001',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-13', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935486', 'passport_exp' => '2031-08-18',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40676295', 'verif' => 'TERIMA', 'verif_at' => '2026-11-16', 'verif_by' => 'Hafni Zahra',
            ],
            [
                'no_porsi' => '1300700789', 'no_spph' => '130400796', 'nik' => '3575036210010001',
                'full_name' => 'YASINTA NURIL AL MAS', 'father_name' => 'CAHYONO', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '2001-10-22', 'occupation' => 'Lainnya', 'education' => 'S1',
                'address' => 'KEL. KEPEL RT.002/003 NO.37', 'desa' => 'KEPEL', 'kec' => 'BUGUL KIDUL', 'phone' => '82257719225',
                'registered_at' => '2012-11-29', 'quota_category' => 'LUNAS_TUNDA', 'kbihu' => 'ASSALAM', 'branch' => 'N926S7', 'rek' => '7362550429',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-23', 'repayment' => 0, 'benefit' => 3821112, 'delayed_paid_year' => '1447',
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935042', 'passport_exp' => '2031-08-05',
                'biovisa' => 'SUDAH', 'biovisa_no' => '41404353', 'verif' => 'TERIMA', 'verif_at' => '2026-11-17', 'verif_by' => 'HESTY',
            ],

            // --- KASUS KRITIS: TIDAK MEMENUHI ISTITHAAH (MIT-KES-01) ---
            [
                'no_porsi' => '1300703269', 'no_spph' => '130400812', 'nik' => '3575034307610001',
                'full_name' => 'DEWI DJULAIHAH MUNIR', 'father_name' => 'KH. M. MUNIR MU\'MIN', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1961-07-03', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SLTP',
                'address' => 'JL. VETERAN RT.002/001 NO.105', 'desa' => 'BUGUL KIDUL', 'kec' => 'BUGUL KIDUL', 'phone' => '85336044755',
                'registered_at' => '2012-12-04', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ASSALAM', 'branch' => 'N926S7', 'rek' => '369272261',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'TIDAK_MEMENUHI',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'SUDAH', 'passport_no' => 'F0146555', 'passport_exp' => '2031-09-09',
                'biovisa' => 'SUDAH', 'verif' => 'TERIMA', 'verif_at' => '2026-11-23', 'verif_by' => 'Achmad Fauzan',
            ],
            [
                'no_porsi' => '1300721457', 'no_spph' => '130400908', 'nik' => '3575031901640001',
                'full_name' => 'ACHMAD SUDARTO', 'father_name' => 'SUPRAPTO', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1964-01-19', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S2',
                'address' => 'JL. MANGGIS 6 BLOK C9/13 RT.02/05', 'desa' => 'BUGUL KIDUL', 'kec' => 'BUGUL KIDUL', 'phone' => '85707631920',
                'registered_at' => '2012-12-26', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ASSALAM', 'branch' => 'Z054S3', 'rek' => '0',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'TIDAK_MEMENUHI',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'SUDAH', 'passport_no' => 'X8961718', 'passport_exp' => '2031-06-11',
                'biovisa' => 'SUDAH', 'biovisa_no' => '40517347', 'verif' => 'TERIMA', 'verif_at' => '2026-11-09', 'verif_by' => 'Dhimas Rais',
            ],
            [
                'no_porsi' => '1300713177', 'no_spph' => '130400836', 'nik' => '3575034705710001',
                'full_name' => 'SALAMAH', 'father_name' => 'H ABDUL AZIZ', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1971-05-07', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SD',
                'address' => 'JL KH HASYIM ASYARI RT.2/RW.09', 'desa' => 'BAKALAN', 'kec' => 'BUGUL KIDUL', 'phone' => '82143232054',
                'registered_at' => '2012-12-14', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'AL_ABRAR', 'branch' => 'F047K1', 'rek' => '7046760918',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'TIDAK_MEMENUHI',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],

            // --- KASUS KRITIS: VERIFIKASI DOKUMEN TOLAK / DIPERBAIKI (MIT-DOK-01) ---
            [
                'no_porsi' => '1300723374', 'no_spph' => '130400925', 'nik' => '3575034108610002',
                'full_name' => 'YULIATI', 'father_name' => 'SYAFII', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1961-08-01', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'SEKARGADUNG RT.002/002 NO.40', 'desa' => 'SEKARGADUNG', 'kec' => 'PURWOREJO', 'phone' => '82264149016',
                'registered_at' => '2012-12-27', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'AL_ABRAR', 'branch' => 'M782D4', 'rek' => '198197230',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-11', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'E5625509', 'passport_exp' => '2033-11-16',
                'biovisa' => 'SUDAH', 'biovisa_no' => '41575483', 'verif' => 'TOLAK', 'verif_at' => '2026-11-09',
                'verif_by' => 'NIZAR SUDRAJAT', 'verif_note' => 'Nama ke 2/nama ayah tidak sesuai (suket kanwil)',
            ],
            [
                'no_porsi' => '1300704206', 'no_spph' => '130400807', 'nik' => '3575033008650001',
                'full_name' => 'SUGIYANTO', 'father_name' => 'TOKARMO', 'gender' => 'L',
                'birth_place' => 'GUNUNG KIDUL', 'birth_date' => '1965-08-30', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'SEMANGKA 15 BLOK G8 NO.4 RT.008/006', 'desa' => 'BUGUL KIDUL', 'kec' => 'BUGUL KIDUL', 'phone' => '81330033362',
                'registered_at' => '2012-12-05', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'Z054S3', 'rek' => '1008766181',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-24', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'E5619757', 'passport_exp' => '2033-11-02',
                'biovisa' => 'SUDAH', 'verif' => 'DIPERBAIKI', 'verif_at' => '2026-12-03',
                'verif_by' => 'Dyna', 'verif_note' => 'Nama 1 suku kata pada halaman ID paspor (sertakan endorsement). Foto terlihat berbeda.',
            ],
            [
                'no_porsi' => '1300708575', 'no_spph' => null, 'nik' => '3575020607020001',
                'full_name' => 'AKHMAD SYAUQY', 'father_name' => 'JASWADI', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '2003-07-06', 'occupation' => 'Pelajar / Mahasiswa', 'education' => 'SLTA',
                'address' => 'JL. MARGO TARUNO RT.004/001 NO.33', 'desa' => 'KEBONAGUNG', 'kec' => 'PURWOREJO', 'phone' => '85706439758',
                'registered_at' => '2012-12-10', 'quota_category' => 'LUNAS_TUNDA', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'Z054S3', 'rek' => '7203272337',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-11', 'repayment' => 0, 'benefit' => 3810047, 'delayed_paid_year' => '1447',
                'passport_status' => 'SUDAH', 'passport_no' => 'X9935039', 'passport_exp' => '2031-08-05',
                'biovisa' => 'SUDAH', 'verif' => 'TOLAK', 'verif_at' => '2026-12-03',
                'verif_by' => 'Muhamad Iqbal', 'verif_note' => 'Paspor buram (upload ulang paspor)',
            ],
            [
                'no_porsi' => '1300729238', 'no_spph' => '130400020', 'nik' => '3575031503760005',
                'full_name' => 'ARIK MEGANTORO', 'father_name' => 'ISKAK (ALM)', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1976-03-15', 'occupation' => 'BUMN / BUMD', 'education' => 'S1',
                'address' => 'JL CEMARA XII/27 RT. 3/RW.1', 'desa' => 'BUGUL LOR', 'kec' => 'PANGGUNGREJO', 'phone' => '81559532222',
                'registered_at' => '2013-01-07', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ASSALAM', 'branch' => 'Z054S3', 'rek' => '0',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-12', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'SUDAH', 'passport_no' => 'Y2046294', 'passport_exp' => '2031-09-22',
                'biovisa' => 'SUDAH', 'biovisa_no' => 'Y2046294', 'verif' => 'DIPERBAIKI', 'verif_at' => '2026-12-03',
                'verif_by' => 'Rizky A', 'verif_note' => 'Nama pada entry data paspor sesuaikan dengan halaman pertama paspor, foto terlalu jauh',
            ],

            // --- KASUS TINGGI: BEDA TGL LAHIR + BELUM PASPOR (MIT-DOK-02 & MIT-DAT-02) ---
            [
                'no_porsi' => '1300712574', 'no_spph' => '130400876', 'nik' => '3575010506690003',
                'full_name' => 'AMINUDDIN', 'father_name' => 'ABDULLAH', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1969-06-05', 'occupation' => 'Dagang', 'education' => 'SLTA',
                'address' => 'JL. BANDA RT.004/002', 'desa' => 'GADINGREJO', 'kec' => 'GADINGREJO', 'phone' => '82332534121',
                'registered_at' => '2012-12-13', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'F419K1', 'rek' => '7079328997',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-19', 'repayment' => 29723516, 'benefit' => 3422763,
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR', 'doc_upload_note' => 'BEDA TGL LAHIR',
            ],

            // --- KASUS TINGGI: SUDAH ISTITHAAH TAPI BELUM LUNAS (MIT-FIN-01) ---
            [
                'no_porsi' => '1300704041', 'no_spph' => '130400809', 'nik' => '3575025009780001',
                'full_name' => 'NINIK HARIYANI', 'father_name' => 'SUEB', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1978-09-10', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'JL. MARGOTARUNO RT.001/001', 'desa' => 'KEBONAGUNG', 'kec' => 'PURWOREJO', 'phone' => '85735336798',
                'registered_at' => '2012-12-05', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'L023D7', 'rek' => '235058685',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300733541', 'no_spph' => '130400046', 'nik' => '3575024312740002',
                'full_name' => 'SHOFIYAH', 'father_name' => 'H.M. BULAN', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1974-12-03', 'occupation' => 'Swasta', 'education' => 'D1/D2/D3/SM',
                'address' => 'JL. LAKS. MARTADINATA XA RT.03 RW.06', 'desa' => 'NGEMPLAKREJO', 'kec' => 'PANGGUNGREJO', 'phone' => '87859484174',
                'registered_at' => '2013-01-14', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'MAKKAH_MADINAH', 'branch' => 'F047K1', 'rek' => '7048158336',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],

            // --- KASUS LANSIA (MIT-LAN-01 + MIT-DOK-02) ---
            [
                'no_porsi' => '1301147815', 'no_spph' => null, 'nik' => '3575010104420001',
                'full_name' => 'GINOTO', 'father_name' => 'RATMONO', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1941-07-01', 'occupation' => 'Swasta', 'education' => 'SD',
                'address' => 'KARANGKETUG RT. 004/003', 'desa' => 'KARANGKETUG', 'kec' => 'GADINGREJO', 'phone' => '081233642086',
                'registered_at' => '2017-05-31', 'quota_category' => 'LANSIA', 'kbihu' => 'NURUL_ANWAR', 'branch' => 'Z054S3', 'rek' => '1034903375',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-11', 'repayment' => 29723517, 'benefit' => 3422762,
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1301651841', 'no_spph' => null, 'nik' => '3522244607390001',
                'full_name' => 'SUKIMAH', 'father_name' => 'SINGO PAWIRO', 'gender' => 'P',
                'birth_place' => 'BOJONEGORO', 'birth_date' => '1939-07-06', 'occupation' => 'Tani / Nelayan', 'education' => 'SLTP',
                'address' => 'JL. HAYAM WURUK NO.14 RT. 002/010', 'desa' => 'KEBONSARI', 'kec' => 'PANGGUNGREJO', 'phone' => '085606883954',
                'registered_at' => '2022-01-03', 'quota_category' => 'LANSIA', 'kbihu' => 'NON_KBIHU', 'branch' => 'W010MS', 'rek' => '2009501465',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'MEMENUHI_DENGAN_PENDAMPINGAN',
                'pay_status' => 'LUNAS', 'paid_at' => '2026-11-19', 'repayment' => 31064545, 'benefit' => 2081734,
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],

            // --- KASUS ANOMALI DATA: NIK RUSAK & BELUM ISTITHAAH (MIT-DAT-01 & MIT-KES-02) ---
            [
                'no_porsi' => '1300735163', 'no_spph' => '130400048', 'nik' => '3575030406680005',
                'full_name' => 'HUSNI', 'father_name' => 'H. ABD. DJALIL', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1968-06-04', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'JL. JENDRAL S. PARMAN RT/RW:02/02', 'desa' => 'PANGGUNGREJO', 'kec' => 'PANGGUNGREJO', 'phone' => '0',
                'registered_at' => '2013-01-17', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'ROSANA', 'branch' => 'Z054S3', 'rek' => '0',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'BELUM_PERIKSA',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300749516', 'no_spph' => null, 'nik' => '3.57501410762009e+15',
                'full_name' => 'LULUK QOIDAH', 'father_name' => 'SAMAK', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1962-07-01', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SLTP',
                'address' => 'JL SLAMET RIADI NO 16 RT.1/RW.2', 'desa' => 'SEBANI', 'kec' => 'GADINGREJO', 'phone' => '085749643600',
                'registered_at' => '2013-03-08', 'quota_category' => 'CADANGAN', 'kbihu' => 'ASSALAM', 'branch' => 'N926S7', 'rek' => '289095981',
                'departure_status' => 'BERANGKAT', 'istithaah' => 'BELUM_PERIKSA',
                'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'SUDAH', 'passport_no' => 'X9933804', 'passport_exp' => '2031-07-02',
                'biovisa' => 'SUDAH', 'verif' => 'TOLAK', 'verif_at' => '2026-12-03',
                'verif_by' => 'MuhammadDaffa', 'verif_note' => 'Nama entry data tidak sesuai (tap ulang paspor buram) Q0IDAH',
            ],

            // --- STATUS TUNDA (Berbagai Alasan Tunda untuk Donut Chart) ---
            [
                'no_porsi' => '1300551104', 'no_spph' => '130400457', 'nik' => '3514066307720001',
                'full_name' => 'RIBUT SUGIARTI', 'father_name' => 'IMAM MUCHTAR', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1972-07-23', 'occupation' => 'Ibu Rumah Tangga', 'education' => 'SLTA',
                'address' => 'KARYA BHAKTI KENCANA ASRI C-4 RT.2/8', 'desa' => 'GENTONG', 'kec' => 'GADINGREJO', 'phone' => '82232570554',
                'registered_at' => '2011-09-23', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'F047K1', 'rek' => '470156154',
                'departure_status' => 'TUNDA', 'delay_code' => 'EKONOMI', 'delay_note' => 'Faktor Ekonomi',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300561516', 'no_spph' => '130400524', 'nik' => '3575014404610003',
                'full_name' => 'KASIYATI', 'father_name' => 'SAIMUN', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1961-04-04', 'occupation' => 'Swasta', 'education' => 'SD',
                'address' => 'JL. KALIMANTAN RT.001/011', 'desa' => 'TRAJENG', 'kec' => 'PANGGUNGREJO', 'phone' => '85961598543',
                'registered_at' => '2011-10-19', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'AL_ABRAR', 'branch' => 'F047K1', 'rek' => '470013628',
                'departure_status' => 'TUNDA', 'delay_code' => 'EKONOMI', 'delay_note' => 'Belum ada rejeki buat pelunasan haji',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300575479', 'no_spph' => '130400600', 'nik' => '3575032608760008',
                'full_name' => 'ZAINAL ABIDIN', 'father_name' => 'MOCHAMMAD KHOSIM', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1976-08-26', 'occupation' => 'Swasta', 'education' => 'SD',
                'address' => 'JL. TRUNOJOYO RT.004/001', 'desa' => 'TAPAAN', 'kec' => 'BUGUL KIDUL', 'phone' => '85100483097',
                'registered_at' => '2011-11-23', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'Z054S3', 'rek' => '7225495577',
                'departure_status' => 'TUNDA', 'delay_code' => 'MENUNGGU_PASANGAN', 'delay_note' => 'Menunggu istri',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300658660', 'no_spph' => '130400505', 'nik' => '3575034407700002',
                'full_name' => 'ROSULLIYAH', 'father_name' => 'M SUUD HB', 'gender' => 'P',
                'birth_place' => 'PASURUAN', 'birth_date' => '1970-07-04', 'occupation' => 'Pegawai Negeri Sipil', 'education' => 'S1',
                'address' => 'JL. KH. ABD. KHAMID NO 21 RT.003/001', 'desa' => 'KEBONSARI', 'kec' => 'PANGGUNGREJO', 'phone' => '85100629170',
                'registered_at' => '2012-09-06', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'N926S7', 'rek' => '7272247457',
                'departure_status' => 'TUNDA', 'delay_code' => 'PENGGABUNGAN_MAHRAM', 'delay_note' => 'Menunggu Mahram',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300653282', 'no_spph' => '130400486', 'nik' => '3575011508740003',
                'full_name' => 'SUGENG SANTOSO', 'father_name' => 'SANIP', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1974-08-15', 'occupation' => 'Swasta', 'education' => 'SLTP',
                'address' => 'JL. GATOT SUBROTO 148 RT:01/03', 'desa' => 'PETAHUNAN', 'kec' => 'GADINGREJO', 'phone' => null,
                'registered_at' => '2012-08-14', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'Z054S3', 'rek' => '0',
                'departure_status' => 'TUNDA', 'delay_code' => 'SUDAH_HAJI', 'delay_note' => 'Terdeteksi Sudah Pernah Haji',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300697761', 'no_spph' => '130400763', 'nik' => '357502170558003',
                'full_name' => 'ACHMAD ANSHORI', 'father_name' => 'ABDUL RACHMAN', 'gender' => 'L',
                'birth_place' => 'SIDOARJO', 'birth_date' => '1958-05-17', 'occupation' => 'TNI / Polri', 'education' => 'S2',
                'address' => 'JL. PANGLIMA SUDIRMAN 11/5 RT.01 RW.04', 'desa' => 'PURWOREJO', 'kec' => 'PURWOREJO', 'phone' => '81332644431',
                'registered_at' => '2012-11-26', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'F047K1', 'rek' => '470163921',
                'departure_status' => 'TUNDA', 'delay_code' => 'KESEHATAN', 'delay_note' => 'Kondisi kesehatan tidak memungkinkan dikarenakan sakit',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300715849', 'no_spph' => '130400885', 'nik' => '3575022611700001',
                'full_name' => 'MOCH. FARICHIN', 'father_name' => 'M. IDRIS', 'gender' => 'L',
                'birth_place' => 'PASURUAN', 'birth_date' => '1970-11-26', 'occupation' => 'Swasta', 'education' => 'S1',
                'address' => 'JL. KH. ABDUL CHAMID NO.121 RT.04 RW.03', 'desa' => 'KEBONSARI', 'kec' => 'PANGGUNGREJO', 'phone' => '8123260273',
                'registered_at' => '2012-12-18', 'quota_category' => 'URUT_PORSI', 'kbihu' => 'NON_KBIHU', 'branch' => 'F419K1', 'rek' => '7078788307',
                'departure_status' => 'BATAL', 'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS',
                'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
            [
                'no_porsi' => '1300754875', 'no_spph' => null, 'nik' => '3575021009590004',
                'full_name' => 'KASIANTO', 'father_name' => 'SANIMAN', 'gender' => 'L',
                'birth_place' => 'MALANG', 'birth_date' => '1959-09-10', 'occupation' => 'Swasta', 'education' => 'SD',
                'address' => 'JL KEBON JAYA NO 163 RT.6/RW.6', 'desa' => 'KEBONAGUNG', 'kec' => 'PURWOREJO', 'phone' => null,
                'registered_at' => '2013-04-01', 'quota_category' => 'CADANGAN', 'kbihu' => 'NON_KBIHU', 'branch' => 'N926S7', 'rek' => '369277735',
                'departure_status' => 'WAFAT', 'delay_code' => 'WAFAT', 'delay_note' => 'Wafat (tercatat pada daftar cadangan)',
                'istithaah' => 'BELUM_PERIKSA', 'pay_status' => 'BELUM_LUNAS', 'passport_status' => 'BELUM', 'biovisa' => 'BELUM', 'verif' => 'BELUM_PASPOR',
            ],
        ];

        foreach ($rows as $row) {
            $nikData = $sanitizer->cleanNik($row['nik'] ?? null);
            $phoneData = $sanitizer->cleanPhone($row['phone'] ?? null);
            $sub = $subdistricts[strtoupper($row['desa'])] ?? null;

            $pilgrim = Pilgrim::updateOrCreate(
                ['no_porsi' => $row['no_porsi']],
                [
                    'no_spph' => $row['no_spph'] ?? null,
                    'nik' => $nikData['nik'],
                    'nik_is_valid' => $nikData['is_valid'],
                    'full_name' => $row['full_name'],
                    'father_name' => $row['father_name'] ?? null,
                    'gender' => $row['gender'] ?? null,
                    'birth_place' => $row['birth_place'] ?? null,
                    'birth_date' => $row['birth_date'] ?? null,
                    'occupation' => $row['occupation'] ?? null,
                    'education' => $row['education'] ?? null,
                    'address' => $row['address'] ?? null,
                    'subdistrict_id' => $sub?->id,
                    'district_id' => $districts[$row['kec']] ?? $sub?->district_id,
                    'postal_code' => $sub?->postal_code,
                    'phone_mobile' => $phoneData['phone'],
                    'phone_is_valid' => $phoneData['is_valid'],
                    'registered_at' => $row['registered_at'] ?? null,
                ]
            );

            $enrollment = PilgrimEnrollment::updateOrCreate(
                ['hajj_season_id' => $season->id, 'pilgrim_id' => $pilgrim->id],
                [
                    'quota_category' => $row['quota_category'],
                    'estimated_departure_year' => $row['quota_category'] === 'CADANGAN' ? 2028 : 2027,
                    'embarkation_code' => 'SUB',
                    'kbihu_id' => $kbihus[$row['kbihu']] ?? null,
                    'bank_branch_id' => $branches[$row['branch']] ?? null,
                    'bank_account_no' => $row['rek'] ?? null,
                    'departure_status' => $row['departure_status'],
                    'delay_reason_id' => isset($row['delay_code']) ? ($delayReasons[$row['delay_code']] ?? null) : null,
                    'delay_reason_note' => $row['delay_note'] ?? null,
                    'last_monitored_at' => now(),
                ]
            );

            PilgrimHealthRecord::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'istithaah_status' => $row['istithaah'],
                    'needs_companion' => $row['istithaah'] === 'MEMENUHI_DENGAN_PENDAMPINGAN',
                    'synced_at' => now(),
                ]
            );

            PilgrimPayment::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'payment_status' => $row['pay_status'],
                    'siskohat_pay_code' => $row['pay_status'] === 'LUNAS' ? 'L' : 'C',
                    'initial_deposit' => 25000000,
                    'bpih_cost' => 58146279,
                    'repayment_amount' => $row['repayment'] ?? null,
                    'benefit_value' => $row['benefit'] ?? null,
                    'paid_at' => $row['paid_at'] ?? null,
                    'delayed_paid_year' => $row['delayed_paid_year'] ?? null,
                ]
            );

            PilgrimDocument::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'passport_status' => $row['passport_status'],
                    'passport_no' => $row['passport_no'] ?? null,
                    'passport_expired_at' => $row['passport_exp'] ?? null,
                    'biovisa_status' => $row['biovisa'],
                    'biovisa_no' => $row['biovisa_no'] ?? null,
                    'doc_uploaded' => $row['verif'] !== 'BELUM_PASPOR',
                    'doc_upload_note' => $row['doc_upload_note'] ?? null,
                    'verification_status' => $row['verif'],
                    'verified_at' => $row['verif_at'] ?? null,
                    'verified_by_name' => $row['verif_by'] ?? null,
                    'verification_note' => $row['verif_note'] ?? null,
                    'has_photo' => $row['verif'] !== 'BELUM_PASPOR',
                ]
            );
        }

        // Sampel Penggabungan Mahram / Pendamping Lansia (Sheet 9)
        $sukimah = Pilgrim::where('no_porsi', '1301651841')->first();
        $fathiyah = Pilgrim::where('no_porsi', '1300683603')->first();
        $mergers = [
            [
                'primary_no_porsi' => '1301651841', 'primary_pilgrim_id' => $sukimah?->id, 'primary_name' => 'SUKIMAH', 'primary_age' => 87,
                'primary_city' => 'KOTA PASURUAN', 'primary_address' => 'JL. HAYAM WURUK NO.14 RT. 002/010',
                'merged_no_porsi' => '1301526289', 'merged_name' => 'MARISAH', 'merged_city' => 'KOTA PASURUAN',
                'merged_address' => 'JL HAYAM WURUK NO 14 RT. 02 RW. 10', 'merged_registered_at' => '2020-02-28',
                'merger_type' => 'LANSIA_ANAK_KANDUNG', 'letter_no' => 'S-417/KK.16.09/2026', 'letter_date' => '2026-11-27',
                'entered_by' => 'ALI', 'proposed_at' => '2026-12-02', 'status' => 'DIUSULKAN',
            ],
            [
                'primary_no_porsi' => '1300683603', 'primary_pilgrim_id' => $fathiyah?->id, 'primary_name' => 'FATHIYATURROHMAH', 'primary_age' => 54,
                'primary_city' => 'KOTA PASURUAN', 'primary_address' => 'JL SEKARGADUNG RT.3/RW.2',
                'merged_no_porsi' => '1301637332', 'merged_name' => 'AMIRA MUMTAZ ZAKIYAH', 'merged_city' => 'KOTA PASURUAN',
                'merged_address' => 'SEKARGADUNG RT. 003/002', 'merged_registered_at' => '2021-10-04',
                'merger_type' => 'MAHRAM_ORTU_ANAK', 'letter_no' => 'S-431/KK.16.09/2026', 'letter_date' => '2026-12-02',
                'entered_by' => 'ALI', 'proposed_at' => '2026-12-02', 'status' => 'DIUSULKAN',
            ],
            [
                'primary_no_porsi' => '1300704999', 'primary_pilgrim_id' => null, 'primary_name' => 'SUSIATI', 'primary_age' => 67,
                'primary_city' => 'KAB. MALANG', 'primary_address' => 'DSN NGRANCAH RT/RW 23/08',
                'merged_no_porsi' => '1301433721', 'merged_name' => 'CHOIRUL MUSTOFA', 'merged_city' => 'KOTA PASURUAN',
                'merged_address' => 'PERUM PESONA CANDI 3 BLOK S-30 RT. 005/007', 'merged_registered_at' => '2019-08-19',
                'merger_type' => 'MAHRAM_ORTU_ANAK', 'letter_no' => 'S-622/KK.16.14/2026', 'letter_date' => '2026-11-25',
                'entered_by' => 'ROMDLONI S', 'proposed_at' => '2026-11-25', 'status' => 'DIUSULKAN',
            ],
        ];

        foreach ($mergers as $m) {
            MahramMerger::updateOrCreate(
                ['hajj_season_id' => $season->id, 'primary_no_porsi' => $m['primary_no_porsi'], 'merged_no_porsi' => $m['merged_no_porsi']],
                $m
            );
        }

        // Sampel Mutasi Pindah Domisili (Sheet 10)
        $erlinda = Pilgrim::where('no_porsi', '1300719358')->first();
        $mutations = [
            [
                'pilgrim_id' => $erlinda?->id, 'no_porsi' => '1300719358', 'pilgrim_name' => 'ERLINDA ISTIKHATIN',
                'origin_city' => 'KOTA PASURUAN', 'origin_province' => 'JAWA TIMUR', 'origin_embarkation' => 'SUB',
                'destination_city' => 'KAB. PASURUAN', 'destination_province' => 'JAWA TIMUR', 'destination_embarkation' => 'SUB',
                'bank_name' => 'BANK SYARIAH IND.', 'bank_branch_name' => 'KC PASURUAN SUDIRMAN',
                'reason' => 'PINDAH DOMISILI', 'input_date' => '2026-11-30', 'letter_no' => 'S-421/KK.16.09/2026', 'letter_date' => '2026-11-30',
                'status' => 'DIPROSES',
            ],
            [
                'pilgrim_id' => null, 'no_porsi' => '1300618848', 'pilgrim_name' => 'KASTURIYAH',
                'origin_city' => 'KOTA PASURUAN', 'origin_province' => 'JAWA TIMUR', 'origin_embarkation' => 'SUB',
                'destination_city' => 'KOTA SURABAYA', 'destination_province' => 'JAWA TIMUR', 'destination_embarkation' => 'SUB',
                'bank_name' => 'BANK SYARIAH IND.', 'bank_branch_name' => 'KCP PASURUAN SUDIRMAN 1',
                'reason' => 'PINDAH DOMISILI', 'input_date' => '2026-12-02', 'letter_no' => 'S-432/KK.16.09/2026', 'letter_date' => '2026-12-02',
                'status' => 'DIAJUKAN',
            ],
        ];

        foreach ($mutations as $mut) {
            PilgrimMutation::updateOrCreate(
                ['hajj_season_id' => $season->id, 'no_porsi' => $mut['no_porsi']],
                $mut
            );
        }

        // Jalankan Mesin Mitigasi Otomatis pada musim aktif
        $engine->evaluateSeason($season->id);
    }
}
