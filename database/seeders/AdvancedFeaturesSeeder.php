<?php

namespace Database\Seeders;

use App\Models\HajjSeason;
use App\Models\ImportColumnPreset;
use App\Models\Kloter;
use App\Models\MitigationRule;
use App\Models\OperationalTag;
use App\Models\Pilgrim;
use App\Models\PilgrimDelegation;
use App\Models\PilgrimEnrollment;
use App\Models\Subdistrict;
use App\Models\WhatsappSetting;
use Illuminate\Database\Seeder;

class AdvancedFeaturesSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 11 Aturan Mitigasi Dinamis (termasuk MIT-KEL-01 Risiko Pasangan/Keluarga)
        $rules = [
            [
                'rule_code' => 'MIT-KES-01', 'name' => 'Tidak Memenuhi Syarat Istithaah Kesehatan',
                'category' => 'KESEHATAN', 'severity' => 'CRITICAL', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah berstatus Berangkat namun hasil Siskohatkes Tidak Memenuhi Syarat Istithaah.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), mohon koordinasi terkait status Istithaah kesehatan haji dengan Dinkes/Kemenhaj Kota Pasuruan.",
            ],
            [
                'rule_code' => 'MIT-KES-02', 'name' => 'Belum Melakukan Pemeriksaan Istithaah',
                'category' => 'KESEHATAN', 'severity' => 'HIGH', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah konfirmasi Berangkat namun belum memiliki data hasil Istithaah.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), mohon segera melakukan pemeriksaan kesehatan Istithaah haji di Puskesmas/RS rujukan.",
            ],
            [
                'rule_code' => 'MIT-KES-03', 'name' => 'Memenuhi Istithaah Dengan Pendampingan',
                'category' => 'KESEHATAN', 'severity' => 'MEDIUM', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah membutuhkan pendampingan kesehatan / kursi roda selama ibadah haji.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), tercatat kebutuhan pendampingan kesehatan. Mohon konfirmasi data pendamping/obat rutin.",
            ],
            [
                'rule_code' => 'MIT-DOK-01', 'name' => 'Dokumen Paspor / BioVisa Ditolak atau Perlu Perbaikan',
                'category' => 'DOKUMEN_VISA', 'severity' => 'CRITICAL', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Hasil verifikasi paspor/BioVisa berstatus Tolak atau Diperbaiki oleh verifikator.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), dokumen Paspor/BioVisa Anda memerlukan perbaikan segera. Mohon hubungi Kemenhaj/KBIHU.",
            ],
            [
                'rule_code' => 'MIT-DOK-02', 'name' => 'Sudah Lunas Namun Paspor / BioVisa Belum Lengkap',
                'category' => 'DOKUMEN_VISA', 'severity' => 'HIGH', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah sudah Lunas BPIH namun paspor atau BioVisa belum selesai.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), Anda sudah Lunas BPIH. Mohon segera mengumpulkan Paspor & melakukan perekaman BioVisa.",
            ],
            [
                'rule_code' => 'MIT-DOK-03', 'name' => 'Masa Berlaku Paspor Hampir Habis',
                'category' => 'DOKUMEN_VISA', 'severity' => 'CRITICAL', 'is_active' => true, 'threshold_value' => 6,
                'description' => 'Masa berlaku paspor kurang dari ambang bulan (default 6 bulan) sebelum estimasi keberangkatan.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), masa berlaku paspor Anda mendekati habis. Mohon segera melakukan perpanjangan paspor.",
            ],
            [
                'rule_code' => 'MIT-FIN-01', 'name' => 'Sudah Istithaah Namun Belum Pelunasan BPIH',
                'category' => 'PELUNASAN', 'severity' => 'HIGH', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah sudah memenuhi syarat Istithaah namun belum melunasi BPIH di BPS.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), Anda sudah memenuhi Istithaah kesehatan. Mohon segera melakukan pelunasan BPIH di bank BPS.",
            ],
            [
                'rule_code' => 'MIT-DAT-01', 'name' => 'Anomali Data Identitas / Kontak (NIK / No. HP)',
                'category' => 'KUALITAS_DATA', 'severity' => 'MEDIUM', 'is_active' => true, 'threshold_value' => null,
                'description' => 'NIK tidak 16 digit / korup atau nomor WhatsApp aktif belum valid.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), mohon verifikasi data KTP/KK dan nomor WhatsApp aktif ke Kemenhaj Kota Pasuruan.",
            ],
            [
                'rule_code' => 'MIT-DAT-02', 'name' => 'Perbedaan Data Dokumen (Perlu Suket / Pembetulan)',
                'category' => 'KUALITAS_DATA', 'severity' => 'HIGH', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Terdapat catatan perbedaan data (misal beda tanggal lahir / nama 1 suku kata).',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), terdapat perbedaan data dokumen. Mohon segera melengkapi berkas pembetulan / Suket.",
            ],
            [
                'rule_code' => 'MIT-LAN-01', 'name' => 'Jamaah Lansia Belum Terhubung Pendamping',
                'category' => 'LANSIA_PENDAMPINGAN', 'severity' => 'MEDIUM', 'is_active' => true, 'threshold_value' => 65,
                'description' => 'Jamaah kategori Lansia atau usia >= ambang usia belum terhubung usulan penggabungan pendamping.',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), silakan koordinasikan rencana pendampingan lansia dengan Kemenhaj/KBIHU.",
            ],
            [
                'rule_code' => 'MIT-KEL-01', 'name' => 'Ketimpangan Kesiapan Pasangan / Keluarga',
                'category' => 'LANSIA_PENDAMPINGAN', 'severity' => 'HIGH', 'is_active' => true, 'threshold_value' => null,
                'description' => 'Jamaah siap/berangkat tetapi pasangan atau anggota kelompok keluarganya mengalami kendala (Tunda, Tidak Istithaah, Belum Lunas, atau Visa Tolak).',
                'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} ({no_porsi}), terdeteksi anggota keluarga/pasangan Anda masih memiliki kendala persyaratan keberangkatan. Mohon koordinasi segera.",
            ],
        ];

        foreach ($rules as $r) {
            MitigationRule::updateOrCreate(['rule_code' => $r['rule_code']], $r);
        }

        // 2. Master Operational Tags
        $tags = [
            ['name' => 'Kursi Roda', 'slug' => 'kursi-roda', 'color' => 'danger', 'description' => 'Membutuhkan fasilitas kursi roda di embarkasi & Arab Saudi'],
            ['name' => 'Butuh Obat Rutin', 'slug' => 'obat-rutin', 'color' => 'warning', 'description' => 'Membawa obat rutin (hipertensi/diabetes/jantung) dalam pengawasan TKHI'],
            ['name' => 'Pasangan Satu Kloter', 'slug' => 'pasangan-satu-kloter', 'color' => 'info', 'description' => 'Wajib ditempatkan pada kloter & rombongan yang sama'],
            ['name' => 'Perlu Jemput Bola KUA', 'slug' => 'jemput-bola-kua', 'color' => 'primary', 'description' => 'Perlu kunjungan lapangan oleh petugas KUA Kecamatan'],
            ['name' => 'Prioritas Risti', 'slug' => 'prioritas-risti', 'color' => 'danger', 'description' => 'Jamaah Risiko Tinggi kesehatan'],
            ['name' => 'Sudah Serah Koper', 'slug' => 'sudah-serah-koper', 'color' => 'success', 'description' => 'Koper besar & tas paspor sudah diterima jamaah'],
        ];

        foreach ($tags as $tag) {
            OperationalTag::updateOrCreate(['slug' => $tag['slug']], $tag);
        }

        // 3. Preset Pemetaan Kolom Import Kustom (contoh preset bawaan)
        ImportColumnPreset::updateOrCreate(
            ['name' => 'Standar Siskohat Reguler Kota Pasuruan'],
            [
                'source_type' => 'REGULER',
                'is_default' => true,
                'column_map' => [
                    'no_porsi' => 'No. Porsi',
                    'nama' => 'Nama',
                    'no_ktp' => 'No. KTP',
                    'no_hp' => 'No. HP',
                    'kbihu' => 'KBIHU',
                    'status_istithaah' => 'Status Istithaah',
                ],
            ]
        );

        // 4. Master Kloter Awal (Musim 1448 H / 2027 M)
        $season = HajjSeason::where('hijri_year', 1448)->first();
        if ($season) {
            $kloter = Kloter::updateOrCreate(
                ['hajj_season_id' => $season->id, 'code' => 'SUB-12'],
                [
                    'embarkation_code' => 'SUB',
                    'flight_no' => 'SV-5112',
                    'departure_at' => '2027-05-12 08:30:00',
                    'capacity' => 371,
                    'lead_officer_name' => 'H. Ahmad Fauzi, M.Ag (TPHI)',
                    'medical_officer_name' => 'dr. Siti Rahmawati (TKHI)',
                    'notes' => 'Kloter gabungan Kota Pasuruan — Embarkasi Surabaya (SUB)',
                ]
            );

            // Tempatkan sampel jamaah Ready-to-Fly ke Kloter SUB-12
            $readyEnrollments = PilgrimEnrollment::where('hajj_season_id', $season->id)
                ->where('departure_status', 'BERANGKAT')
                ->whereHas('payment', fn ($q) => $q->where('payment_status', 'LUNAS'))
                ->whereHas('document', fn ($q) => $q->where('verification_status', 'TERIMA'))
                ->get();

            foreach ($readyEnrollments as $idx => $enr) {
                $enr->update([
                    'kloter_id' => $kloter->id,
                    'kloter' => $kloter->code,
                    'rombongan' => (string) (intdiv($idx, 40) + 1),
                    'regu' => (string) (intdiv($idx, 10) + 1),
                    'has_suitcase' => true,
                    'has_manasik_book' => true,
                    'suitcase_status' => 'Sudah Diterima',
                ]);
            }
        }

        // 5. Koordinat GPS 34 Kelurahan Kota Pasuruan (untuk Peta GIS Leaflet)
        $coords = [
            // GADINGREJO
            'KARANGKETUG' => [-7.6485, 112.8780], 'GENTONG' => [-7.6562, 112.8810],
            'SEBANI' => [-7.6598, 112.8885], 'PETAHUNAN' => [-7.6512, 112.8895],
            'BUKIR' => [-7.6578, 112.8965], 'RANDUSARI' => [-7.6455, 112.8842],
            'KRAPYAKREJO' => [-7.6490, 112.8935], 'GADINGREJO' => [-7.6425, 112.8950],
            // PURWOREJO
            'POHJENTREK' => [-7.6690, 112.8960], 'WIROGUNAN' => [-7.6645, 112.9020],
            'TEMBOKREJO' => [-7.6680, 112.9090], 'PURUTREJO' => [-7.6580, 112.9095],
            'KEBONAGUNG' => [-7.6555, 112.9015], 'PURWOREJO' => [-7.6510, 112.9055],
            'SEKARGADUNG' => [-7.6625, 112.9155],
            // BUGUL KIDUL
            'KEPEL' => [-7.6570, 112.9325], 'BLANDONGAN' => [-7.6605, 112.9270],
            'TAPAAN' => [-7.6545, 112.9235], 'BAKALAN' => [-7.6650, 112.9225],
            'KRAMPYANGAN' => [-7.6590, 112.9190], 'BUGUL KIDUL' => [-7.6515, 112.9195],
            // PANGGUNGREJO
            'KARANGANYAR' => [-7.6435, 112.9010], 'TAMBAAN' => [-7.6380, 112.8990],
            'TRAJENG' => [-7.6410, 112.9045], 'BANGILAN' => [-7.6455, 112.9050],
            'KEBONSARI' => [-7.6470, 112.9095], 'MAYANGAN' => [-7.6395, 112.9090],
            'NGEMPLAKREJO' => [-7.6355, 112.9055], 'PETAMANAN' => [-7.6495, 112.9140],
            'PEKUNCEN' => [-7.6475, 112.9125], 'BUGUL LOR' => [-7.6465, 112.9185],
            'KANDANGSAPI' => [-7.6435, 112.9145], 'PANGGUNGREJO' => [-7.6385, 112.9150],
            'MANDARANREJO' => [-7.6375, 112.9195],
        ];

        foreach ($coords as $name => [$lat, $lng]) {
            Subdistrict::where('name', $name)->update([
                'latitude' => $lat,
                'longitude' => $lng,
            ]);
        }

        // 6. Sampel Riwayat Pelimpahan Porsi
        $pSample = Pilgrim::where('no_porsi', '1300708575')->first();
        if ($pSample) {
            PilgrimDelegation::firstOrCreate(
                ['pilgrim_id' => $pSample->id, 'previous_holder_name' => 'JASWADI'],
                [
                    'new_holder_name' => $pSample->full_name,
                    'reason' => 'WAFAT',
                    'relationship' => 'Anak Kandung',
                    'delegated_at' => '2025-08-15',
                    'letter_no' => 'B-214/KK.16.09/HJ.00/08/2025',
                    'notes' => 'Pelimpahan porsi dari ayah kandung yang wafat sebelum pelunasan.',
                ]
            );
        }

        // 7. Default WhatsApp Gateway Setting
        WhatsappSetting::current();
    }
}
