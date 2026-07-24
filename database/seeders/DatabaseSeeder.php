<?php

namespace Database\Seeders;

use App\Models\Broadcast;
use App\Models\Budget;
use App\Models\BudgetProgram;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\Gallery;
use App\Models\MapMarker;
use App\Models\News;
use App\Models\Report;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\VillageStatistic;
use App\Services\FeatureFlagService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic Indonesian village data.
     */
    public function run(): void
    {
        Model::unguard();

        DB::transaction(function () {
            $this->seedSuperAdmin();
            $tenants = $this->seedTenants();
            $this->seedUsersPerTenant($tenants);
            $this->seedNewsPerTenant($tenants);
            $this->seedMapMarkersPerTenant($tenants);
            $this->seedReportsPerTenant($tenants);
            $this->seedBudgetsPerTenant($tenants);
            $this->seedUmkmsPerTenant($tenants);
            $this->seedFaqsPerTenant($tenants);
            $this->seedGalleriesPerTenant($tenants);
            $this->seedFacilitiesPerTenant($tenants);
            $this->seedVillageStatisticsPerTenant($tenants);
            $this->seedSystemLogs($tenants);
            $this->seedBroadcasts();
        });

        Model::reguard();
    }

    private function seedSuperAdmin(): void
    {
        User::create([
            'name' => 'Super Admin DesaEtam',
            'email' => 'superadmin@desaetam.id',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function seedTenants(): array
    {
        $tenantsData = [
            [
                'name' => 'Desa Digital Sukamaju',
                'slug' => 'sukamaju',
                'domain' => 'sukamaju.desa.id',
                'primary_color' => '#2563EB',
                'secondary_color' => '#1E40AF',
                'is_active' => true,
                'phone' => '0541-123456',
                'email' => 'info@sukamaju.desa.id',
                'address' => 'Jl. Poros Desa No. 1, Sukamaju',
                'kecamatan' => 'Muara Badak',
                'kabupaten' => 'Kutai Kartanegara',
                'provinsi' => 'Kalimantan Timur',
                'latitude' => -0.3425,
                'longitude' => 117.1500,
                'subscription_plan' => 'free',
                'subscription_expires_at' => null,
                'features_enabled' => ['chatbot' => true],
            ],
            [
                'name' => 'Desa Mekar Sari',
                'slug' => 'mekarsari',
                'domain' => 'mekarsari.desa.id',
                'primary_color' => '#059669',
                'secondary_color' => '#047857',
                'is_active' => true,
                'phone' => '022-7654321',
                'email' => 'info@mekarsari.desa.id',
                'address' => 'Jl. Raya Bandung-Garut KM 12',
                'kecamatan' => 'Cimenyan',
                'kabupaten' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'latitude' => -6.8500,
                'longitude' => 107.6300,
                'subscription_plan' => 'starter',
                'subscription_expires_at' => now()->addMonths(6),
                'features_enabled' => ['chatbot' => true, 'marketplace_umkm' => true, 'advanced_analytics' => true],
            ],
            [
                'name' => 'Kampung Inovasi Maju',
                'slug' => 'inovasimaju',
                'domain' => 'inovasimaju.id',
                'primary_color' => '#7C3AED',
                'secondary_color' => '#6D28D9',
                'is_active' => true,
                'phone' => '021-5551234',
                'email' => 'info@inovasimaju.id',
                'address' => 'Jl. Kemang Raya No. 88',
                'kecamatan' => 'Mampang Prapatan',
                'kabupaten' => 'Jakarta Selatan',
                'provinsi' => 'DKI Jakarta',
                'latitude' => -6.2600,
                'longitude' => 106.8100,
                'subscription_plan' => 'enterprise',
                'subscription_expires_at' => now()->addYear(),
                'features_enabled' => [
                    'chatbot' => true,
                    'marketplace_umkm' => true,
                    'advanced_analytics' => true,
                    'custom_domain' => true,
                    'white_label_branding' => true,
                    'api_access' => true,
                ],
            ],
            [
                'name' => 'Desa Sumber Rejeki',
                'slug' => 'sumberrejeki',
                'domain' => 'sumberrejeki.desa.id',
                'primary_color' => '#DC2626',
                'secondary_color' => '#B91C1C',
                'is_active' => true,
                'phone' => '024-8765432',
                'email' => 'info@sumberrejeki.desa.id',
                'address' => 'Jl. Desa Sumber Rejeki RT 03/RW 01',
                'kecamatan' => 'Gunungpati',
                'kabupaten' => 'Semarang',
                'provinsi' => 'Jawa Tengah',
                'latitude' => -7.0500,
                'longitude' => 110.3500,
                'subscription_plan' => 'starter',
                'subscription_expires_at' => now()->addDays(7),
                'features_enabled' => ['chatbot' => true, 'marketplace_umkm' => true, 'advanced_analytics' => true],
            ],
            [
                'name' => 'Desa Tirta Makmur',
                'slug' => 'tirtamakmur',
                'domain' => 'tirtamakmur.desa.id',
                'primary_color' => '#EA580C',
                'secondary_color' => '#C2410C',
                'is_active' => false,
                'phone' => '0361-987654',
                'email' => 'info@tirtamakmur.desa.id',
                'address' => 'Jl. Raya Ubud No. 45',
                'kecamatan' => 'Ubud',
                'kabupaten' => 'Gianyar',
                'provinsi' => 'Bali',
                'latitude' => -8.5069,
                'longitude' => 115.2625,
                'subscription_plan' => 'free',
                'subscription_expires_at' => now()->subMonth(),
                'features_enabled' => ['chatbot' => true],
            ],
        ];

        $tenants = [];
        foreach ($tenantsData as $data) {
            $tenants[] = Tenant::create($data);
        }

        return $tenants;
    }

    private function seedUsersPerTenant(array $tenants): void
    {
        $wargaNames = [
            ['Budi Santoso', '081234567890', '3201010101010001'],
            ['Siti Rahayu', '082345678901', '3201010101010002'],
            ['Ahmad Hidayat', '083456789012', '3201010101010003'],
            ['Dewi Lestari', '084567890123', '3201010101010004'],
            ['Eko Prasetyo', '085678901234', '3201010101010005'],
        ];

        foreach ($tenants as $tenant) {
            // Admin desa
            User::create([
                'name' => 'Admin ' . $tenant->name,
                'email' => 'admin@' . $tenant->domain,
                'password' => Hash::make('password'),
                'role' => 'admin_desa',
                'tenant_id' => $tenant->id,
                'is_active' => true,
                'phone' => '08' . rand(1000000000, 9999999999),
                'email_verified_at' => now(),
            ]);

            // Warga users (3-5 per tenant)
            $count = rand(3, 5);
            for ($i = 0; $i < $count; $i++) {
                User::create([
                    'name' => $wargaNames[$i][0],
                    'email' => 'warga' . ($i + 1) . '@' . $tenant->domain,
                    'password' => Hash::make('password'),
                    'role' => 'warga',
                    'tenant_id' => $tenant->id,
                    'is_active' => true,
                    'phone' => $wargaNames[$i][1],
                    'nik' => $wargaNames[$i][2],
                    'rt' => str_pad(rand(1, 5), 3, '0', STR_PAD_LEFT),
                    'rw' => str_pad(rand(1, 3), 3, '0', STR_PAD_LEFT),
                    'email_verified_at' => now(),
                ]);
            }
        }
    }

    private function seedNewsPerTenant(array $tenants): void
    {
        $newsTemplates = [
            [
                'title' => 'Pembangunan Jalan Desa Tahap II Dimulai',
                'excerpt' => 'Proyek pembangunan jalan desa tahap kedua resmi dimulai minggu ini.',
                'content' => 'Pemerintah desa mengumumkan dimulainya proyek pembangunan jalan desa tahap kedua yang akan menghubungkan RT 03 dengan jalan utama kabupaten. Proyek ini diharapkan selesai dalam 3 bulan ke depan dengan anggaran dari Dana Desa 2024.',
                'category' => 'pembangunan',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Jadwal Posyandu Bulan Ini',
                'excerpt' => 'Posyandu balita dan lansia akan dilaksanakan minggu depan.',
                'content' => 'Kegiatan Posyandu untuk bulan ini akan dilaksanakan pada hari Rabu, tanggal 15 di Balai Desa. Warga diharapkan membawa KMS dan buku kesehatan. Pelayanan meliputi penimbangan balita, imunisasi, dan pemeriksaan tekanan darah lansia.',
                'category' => 'kesehatan',
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'Pelatihan Digital Marketing untuk UMKM Desa',
                'excerpt' => 'Pelatihan gratis bagi pelaku UMKM desa tentang pemasaran digital.',
                'content' => 'Bekerjasama dengan Dinas Koperasi dan UMKM, pemerintah desa menyelenggarakan pelatihan digital marketing selama 3 hari. Peserta akan belajar tentang penggunaan media sosial, marketplace, dan strategi pemasaran online.',
                'category' => 'ekonomi',
                'is_published' => true,
                'published_at' => now()->subWeek(),
            ],
            [
                'title' => 'Musyawarah Desa: Rencana Pembangunan 2025',
                'excerpt' => 'Musdes akan membahas prioritas pembangunan tahun depan.',
                'content' => 'Musyawarah Desa (Musdes) akan dilaksanakan pada akhir bulan ini untuk membahas Rencana Kerja Pemerintah Desa (RKPDes) tahun 2025. Seluruh elemen masyarakat diundang untuk berpartisipasi.',
                'category' => 'pemerintahan',
                'is_published' => false,
                'published_at' => null,
            ],
            [
                'title' => 'Festival Budaya Desa Sukses Digelar',
                'excerpt' => 'Ratusan warga antusias mengikuti festival budaya tahunan.',
                'content' => 'Festival budaya desa yang digelar selama dua hari berhasil menarik ratusan pengunjung. Acara ini menampilkan berbagai kesenian tradisional, kuliner khas daerah, dan pameran produk UMKM lokal.',
                'category' => 'budaya',
                'is_published' => true,
                'published_at' => now()->subDays(10),
            ],
        ];

        foreach ($tenants as $tenant) {
            $admin = User::where('tenant_id', $tenant->id)->where('role', 'admin_desa')->first();
            $count = rand(3, 5);

            for ($i = 0; $i < $count; $i++) {
                $template = $newsTemplates[$i];
                News::create([
                    'tenant_id' => $tenant->id,
                    'author_id' => $admin->id,
                    'title' => $template['title'],
                    'slug' => Str::slug($template['title']) . '-' . $tenant->slug,
                    'excerpt' => $template['excerpt'],
                    'content' => $template['content'],
                    'category' => $template['category'],
                    'is_published' => $template['is_published'],
                    'published_at' => $template['published_at'],
                    'views_count' => rand(10, 500),
                ]);
            }
        }
    }

    private function seedMapMarkersPerTenant(array $tenants): void
    {
        // Base coordinates per tenant region
        $regionCoords = [
            0 => ['lat' => -0.3425, 'lng' => 117.1500],  // Kaltim
            1 => ['lat' => -6.8500, 'lng' => 107.6300],  // Jabar
            2 => ['lat' => -6.2600, 'lng' => 106.8100],  // DKI Jakarta
            3 => ['lat' => -7.0500, 'lng' => 110.3500],  // Jateng
            4 => ['lat' => -8.5069, 'lng' => 115.2625],  // Bali
        ];

        $markerTemplates = [
            ['name' => 'Kantor RT 01/RW 01', 'category' => 'rt_rw', 'description' => 'Pos RT 01 RW 01'],
            ['name' => 'Kantor RT 02/RW 01', 'category' => 'rt_rw', 'description' => 'Pos RT 02 RW 01'],
            ['name' => 'SDN 01', 'category' => 'sekolah', 'description' => 'Sekolah Dasar Negeri 01'],
            ['name' => 'SMPN 01', 'category' => 'sekolah', 'description' => 'Sekolah Menengah Pertama Negeri 01'],
            ['name' => 'Puskesmas Desa', 'category' => 'fasilitas', 'description' => 'Pusat Kesehatan Masyarakat'],
            ['name' => 'Air Terjun Desa', 'category' => 'wisata', 'description' => 'Objek wisata alam air terjun'],
            ['name' => 'Warung Makan Bu Sari', 'category' => 'umkm', 'description' => 'Warung makan tradisional'],
            ['name' => 'Jalan Rusak RT 03', 'category' => 'laporan', 'description' => 'Laporan jalan berlubang'],
        ];

        foreach ($tenants as $idx => $tenant) {
            $base = $regionCoords[$idx];
            $count = rand(5, 8);

            for ($i = 0; $i < $count; $i++) {
                $template = $markerTemplates[$i];
                MapMarker::create([
                    'tenant_id' => $tenant->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'category' => $template['category'],
                    'latitude' => $base['lat'] + (rand(-100, 100) / 10000),
                    'longitude' => $base['lng'] + (rand(-100, 100) / 10000),
                    'icon' => null,
                    'color' => '#' . dechex(rand(0x100000, 0xFFFFFF)),
                    'is_active' => true,
                ]);
            }
        }
    }

    private function seedReportsPerTenant(array $tenants): void
    {
        $reportTemplates = [
            [
                'title' => 'Jalan berlubang di RT 03',
                'description' => 'Terdapat lubang besar di jalan utama RT 03 yang membahayakan pengendara motor. Sudah ada beberapa warga yang terjatuh.',
                'category' => 'infrastruktur',
                'status' => 'pending',
            ],
            [
                'title' => 'Sampah menumpuk di TPS',
                'description' => 'Tempat pembuangan sampah sementara di dekat pasar sudah penuh dan belum diangkut selama seminggu.',
                'category' => 'kebersihan',
                'status' => 'in_progress',
                'admin_note' => 'Sudah dikoordinasikan dengan Dinas Kebersihan. Pengangkutan dijadwalkan besok.',
            ],
            [
                'title' => 'Lampu jalan mati di gang 5',
                'description' => 'Lampu penerangan jalan di gang 5 RW 02 sudah mati selama 2 minggu. Warga merasa tidak aman di malam hari.',
                'category' => 'infrastruktur',
                'status' => 'resolved',
                'admin_note' => 'Lampu sudah diganti pada tanggal 10. Terima kasih atas laporannya.',
                'resolved_at' => now()->subDays(3),
            ],
            [
                'title' => 'Pencurian di area parkir masjid',
                'description' => 'Terjadi pencurian helm di area parkir masjid pada malam Jumat. Mohon peningkatan keamanan.',
                'category' => 'keamanan',
                'status' => 'rejected',
                'admin_note' => 'Laporan ini sudah ditangani oleh pihak kepolisian. Silakan lapor ke Polsek terdekat.',
            ],
            [
                'title' => 'Saluran air tersumbat',
                'description' => 'Saluran drainase di depan rumah warga RT 01 tersumbat sampah sehingga air meluap saat hujan.',
                'category' => 'infrastruktur',
                'status' => 'in_progress',
                'admin_note' => 'Tim gotong royong dijadwalkan hari Minggu.',
            ],
        ];

        foreach ($tenants as $idx => $tenant) {
            $warga = User::where('tenant_id', $tenant->id)->where('role', 'warga')->first();
            $count = rand(3, 5);

            $regionCoords = [
                0 => ['lat' => -0.3425, 'lng' => 117.1500],
                1 => ['lat' => -6.8500, 'lng' => 107.6300],
                2 => ['lat' => -6.2600, 'lng' => 106.8100],
                3 => ['lat' => -7.0500, 'lng' => 110.3500],
                4 => ['lat' => -8.5069, 'lng' => 115.2625],
            ];
            $base = $regionCoords[$idx];

            for ($i = 0; $i < $count; $i++) {
                $template = $reportTemplates[$i];
                Report::create([
                    'tenant_id' => $tenant->id,
                    'reporter_id' => $warga->id,
                    'title' => $template['title'],
                    'description' => $template['description'],
                    'category' => $template['category'],
                    'status' => $template['status'],
                    'latitude' => $base['lat'] + (rand(-50, 50) / 10000),
                    'longitude' => $base['lng'] + (rand(-50, 50) / 10000),
                    'address' => 'RT 0' . rand(1, 5) . '/RW 0' . rand(1, 3),
                    'admin_note' => $template['admin_note'] ?? null,
                    'resolved_at' => $template['resolved_at'] ?? null,
                ]);
            }
        }
    }

    private function seedBudgetsPerTenant(array $tenants): void
    {
        $programTemplates = [
            [
                'name' => 'Pembangunan Jalan Desa',
                'description' => 'Pembangunan dan perbaikan jalan desa sepanjang 2 km',
                'status' => 'in_progress',
                'progress_percentage' => 65.0,
            ],
            [
                'name' => 'Rehabilitasi Saluran Irigasi',
                'description' => 'Perbaikan saluran irigasi untuk lahan pertanian',
                'status' => 'completed',
                'progress_percentage' => 100.0,
            ],
            [
                'name' => 'Pemberdayaan UMKM',
                'description' => 'Pelatihan dan bantuan modal untuk pelaku UMKM desa',
                'status' => 'in_progress',
                'progress_percentage' => 40.0,
            ],
            [
                'name' => 'Pembangunan Posyandu',
                'description' => 'Renovasi gedung posyandu dan pengadaan alat kesehatan',
                'status' => 'planned',
                'progress_percentage' => 0.0,
            ],
            [
                'name' => 'Program PKK',
                'description' => 'Kegiatan pemberdayaan kesejahteraan keluarga',
                'status' => 'in_progress',
                'progress_percentage' => 55.0,
            ],
        ];

        foreach ($tenants as $tenant) {
            $totalIncome = rand(500000000, 2000000000);
            $totalExpense = (int) ($totalIncome * (rand(70, 95) / 100));

            $budget = Budget::create([
                'tenant_id' => $tenant->id,
                'year' => 2024,
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'income_breakdown' => [
                    'Dana Desa' => (int) ($totalIncome * 0.6),
                    'PADes' => (int) ($totalIncome * 0.15),
                    'Bagi Hasil Pajak' => (int) ($totalIncome * 0.1),
                    'Bantuan Provinsi' => (int) ($totalIncome * 0.1),
                    'Lain-lain' => (int) ($totalIncome * 0.05),
                ],
                'expense_breakdown' => [
                    'Pembangunan' => (int) ($totalExpense * 0.4),
                    'Pemerintahan' => (int) ($totalExpense * 0.25),
                    'Pembinaan Masyarakat' => (int) ($totalExpense * 0.15),
                    'Pemberdayaan' => (int) ($totalExpense * 0.12),
                    'Tak Terduga' => (int) ($totalExpense * 0.08),
                ],
                'is_published' => true,
            ]);

            $programCount = rand(3, 5);
            for ($i = 0; $i < $programCount; $i++) {
                $template = $programTemplates[$i];
                $allocated = rand(50000000, 400000000);
                $spent = (int) ($allocated * ($template['progress_percentage'] / 100));

                BudgetProgram::create([
                    'budget_id' => $budget->id,
                    'tenant_id' => $tenant->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'allocated_amount' => $allocated,
                    'spent_amount' => $spent,
                    'progress_percentage' => $template['progress_percentage'],
                    'status' => $template['status'],
                    'start_date' => '2024-01-15',
                    'end_date' => '2024-12-31',
                ]);
            }
        }
    }

    private function seedUmkmsPerTenant(array $tenants): void
    {
        $umkmTemplates = [
            [
                'name' => 'Warung Nasi Bu Tini',
                'description' => 'Warung makan tradisional dengan menu nasi rames, soto, dan aneka lauk pauk.',
                'owner_name' => 'Tini Sumarni',
                'category' => 'makanan',
                'products' => [
                    ['name' => 'Nasi Rames Komplit', 'price' => 15000, 'description' => 'Nasi dengan 3 lauk pilihan'],
                    ['name' => 'Soto Ayam', 'price' => 12000, 'description' => 'Soto ayam kampung dengan nasi'],
                    ['name' => 'Es Teh Manis', 'price' => 5000, 'description' => 'Es teh manis segar'],
                ],
            ],
            [
                'name' => 'Kerajinan Bambu Pak Darmo',
                'description' => 'Pengrajin bambu yang memproduksi berbagai perabot dan hiasan dari bambu.',
                'owner_name' => 'Darmo Sucipto',
                'category' => 'kerajinan',
                'products' => [
                    ['name' => 'Kursi Bambu', 'price' => 350000, 'description' => 'Kursi santai dari bambu pilihan'],
                    ['name' => 'Lampu Hias Bambu', 'price' => 150000, 'description' => 'Lampu hias dekoratif dari bambu'],
                ],
            ],
            [
                'name' => 'Bengkel Las Jaya',
                'description' => 'Bengkel las dan perbaikan pagar, kanopi, dan konstruksi besi ringan.',
                'owner_name' => 'Jaya Kusuma',
                'category' => 'jasa',
                'products' => [
                    ['name' => 'Pagar Minimalis (per meter)', 'price' => 450000, 'description' => 'Pagar besi minimalis'],
                    ['name' => 'Kanopi Galvalum (per meter)', 'price' => 350000, 'description' => 'Kanopi atap galvalum'],
                    ['name' => 'Teralis Jendela', 'price' => 250000, 'description' => 'Teralis pengaman jendela'],
                ],
            ],
            [
                'name' => 'Tani Organik Sejahtera',
                'description' => 'Kelompok tani yang memproduksi sayuran dan buah organik.',
                'owner_name' => 'Hadi Purnomo',
                'category' => 'pertanian',
                'products' => [
                    ['name' => 'Paket Sayur Organik', 'price' => 35000, 'description' => 'Paket sayuran segar organik 1 kg'],
                    ['name' => 'Beras Organik 5kg', 'price' => 85000, 'description' => 'Beras organik premium'],
                ],
            ],
        ];

        foreach ($tenants as $idx => $tenant) {
            $count = rand(2, 4);
            $regionCoords = [
                0 => ['lat' => -0.3425, 'lng' => 117.1500],
                1 => ['lat' => -6.8500, 'lng' => 107.6300],
                2 => ['lat' => -6.2600, 'lng' => 106.8100],
                3 => ['lat' => -7.0500, 'lng' => 110.3500],
                4 => ['lat' => -8.5069, 'lng' => 115.2625],
            ];
            $base = $regionCoords[$idx];

            for ($i = 0; $i < $count; $i++) {
                $template = $umkmTemplates[$i];
                $umkm = Umkm::create([
                    'tenant_id' => $tenant->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'owner_name' => $template['owner_name'],
                    'phone' => '08' . rand(1000000000, 9999999999),
                    'category' => $template['category'],
                    'address' => 'Jl. Desa RT 0' . rand(1, 5) . '/RW 0' . rand(1, 3),
                    'latitude' => $base['lat'] + (rand(-80, 80) / 10000),
                    'longitude' => $base['lng'] + (rand(-80, 80) / 10000),
                    'is_active' => true,
                ]);

                foreach ($template['products'] as $product) {
                    UmkmProduct::create([
                        'umkm_id' => $umkm->id,
                        'tenant_id' => $tenant->id,
                        'name' => $product['name'],
                        'description' => $product['description'],
                        'price' => $product['price'],
                        'is_available' => true,
                    ]);
                }
            }
        }
    }

    private function seedFaqsPerTenant(array $tenants): void
    {
        $faqTemplates = [
            [
                'question' => 'Bagaimana cara mengurus surat keterangan domisili?',
                'answer' => 'Untuk mengurus surat keterangan domisili, silakan datang ke kantor desa dengan membawa KTP, KK, dan surat pengantar dari RT/RW. Proses pengurusan memakan waktu 1-2 hari kerja.',
                'category' => 'administrasi',
                'keywords' => ['domisili', 'surat', 'keterangan', 'administrasi'],
            ],
            [
                'question' => 'Kapan jadwal pelayanan kantor desa?',
                'answer' => 'Kantor desa buka setiap hari Senin-Jumat pukul 08.00-15.00 WIB. Untuk hari Sabtu buka setengah hari pukul 08.00-12.00 WIB. Hari Minggu dan tanggal merah tutup.',
                'category' => 'layanan',
                'keywords' => ['jadwal', 'kantor', 'pelayanan', 'jam buka'],
            ],
            [
                'question' => 'Bagaimana cara melaporkan kerusakan infrastruktur?',
                'answer' => 'Anda dapat melaporkan kerusakan infrastruktur melalui fitur Laporan di aplikasi ini. Pilih kategori "Infrastruktur", isi deskripsi, dan lampirkan foto jika memungkinkan. Laporan akan ditindaklanjuti dalam 3x24 jam.',
                'category' => 'laporan',
                'keywords' => ['laporan', 'infrastruktur', 'kerusakan', 'jalan'],
            ],
            [
                'question' => 'Apa saja syarat untuk mendaftar UMKM desa?',
                'answer' => 'Syarat pendaftaran UMKM desa: 1) KTP warga desa, 2) Surat keterangan usaha dari RT/RW, 3) Foto produk/tempat usaha, 4) Nomor HP aktif. Pendaftaran gratis dan bisa dilakukan di kantor desa atau melalui aplikasi.',
                'category' => 'umkm',
                'keywords' => ['umkm', 'usaha', 'daftar', 'pendaftaran', 'syarat'],
            ],
            [
                'question' => 'Bagaimana cara mendapatkan bantuan sosial?',
                'answer' => 'Bantuan sosial disalurkan berdasarkan data DTKS (Data Terpadu Kesejahteraan Sosial). Pastikan data keluarga Anda sudah terdaftar di RT/RW. Untuk informasi lebih lanjut, hubungi kantor desa.',
                'category' => 'bantuan',
                'keywords' => ['bansos', 'bantuan', 'sosial', 'DTKS', 'kesejahteraan'],
            ],
        ];

        foreach ($tenants as $tenant) {
            $count = rand(3, 5);
            for ($i = 0; $i < $count; $i++) {
                $template = $faqTemplates[$i];
                Faq::create([
                    'tenant_id' => $tenant->id,
                    'question' => $template['question'],
                    'answer' => $template['answer'],
                    'category' => $template['category'],
                    'keywords' => $template['keywords'],
                    'hit_count' => rand(5, 100),
                    'is_active' => true,
                ]);
            }
        }
    }

    private function seedGalleriesPerTenant(array $tenants): void
    {
        $galleryTemplates = [
            [
                'title' => 'Suasana Kantor Desa',
                'description' => 'Foto kantor desa dan area pelayanan masyarakat',
                'category' => 'umum',
            ],
            [
                'title' => 'Gotong Royong Bersih Desa',
                'description' => 'Kegiatan gotong royong membersihkan lingkungan desa',
                'category' => 'kegiatan',
            ],
            [
                'title' => 'Pembangunan Jembatan Desa',
                'description' => 'Dokumentasi proses pembangunan jembatan penghubung antar RT',
                'category' => 'pembangunan',
            ],
        ];

        foreach ($tenants as $tenant) {
            $count = rand(2, 3);
            for ($i = 0; $i < $count; $i++) {
                $template = $galleryTemplates[$i];
                Gallery::create([
                    'tenant_id' => $tenant->id,
                    'title' => $template['title'],
                    'description' => $template['description'],
                    'image' => 'galleries/' . $tenant->slug . '-' . ($i + 1) . '.jpg',
                    'category' => $template['category'],
                    'sort_order' => $i + 1,
                    'is_published' => true,
                ]);
            }
        }
    }

    private function seedFacilitiesPerTenant(array $tenants): void
    {
        $facilityTemplates = [
            [
                'name' => 'SDN 01',
                'description' => 'Sekolah Dasar Negeri dengan 12 ruang kelas dan 1 perpustakaan',
                'type' => 'sekolah',
                'operating_hours' => ['senin-jumat' => '07:00-13:00', 'sabtu' => '07:00-11:00'],
            ],
            [
                'name' => 'Puskesmas Pembantu',
                'description' => 'Pusat kesehatan masyarakat pembantu dengan layanan umum dan KIA',
                'type' => 'puskesmas',
                'operating_hours' => ['senin-jumat' => '08:00-14:00', 'sabtu' => '08:00-12:00'],
            ],
            [
                'name' => 'Masjid Al-Ikhlas',
                'description' => 'Masjid utama desa dengan kapasitas 500 jamaah',
                'type' => 'masjid',
                'operating_hours' => ['setiap-hari' => '04:00-22:00'],
            ],
        ];

        foreach ($tenants as $idx => $tenant) {
            $regionCoords = [
                0 => ['lat' => -0.3425, 'lng' => 117.1500],
                1 => ['lat' => -6.8500, 'lng' => 107.6300],
                2 => ['lat' => -6.2600, 'lng' => 106.8100],
                3 => ['lat' => -7.0500, 'lng' => 110.3500],
                4 => ['lat' => -8.5069, 'lng' => 115.2625],
            ];
            $base = $regionCoords[$idx];
            $count = rand(2, 3);

            for ($i = 0; $i < $count; $i++) {
                $template = $facilityTemplates[$i];
                Facility::create([
                    'tenant_id' => $tenant->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'type' => $template['type'],
                    'address' => 'Jl. Desa No. ' . rand(1, 50),
                    'latitude' => $base['lat'] + (rand(-60, 60) / 10000),
                    'longitude' => $base['lng'] + (rand(-60, 60) / 10000),
                    'phone' => '08' . rand(1000000000, 9999999999),
                    'operating_hours' => $template['operating_hours'],
                    'is_active' => true,
                ]);
            }
        }
    }

    private function seedVillageStatisticsPerTenant(array $tenants): void
    {
        foreach ($tenants as $tenant) {
            $population = rand(1000, 5000);
            $families = (int) ($population / rand(3, 5));
            $male = (int) ($population * (rand(48, 52) / 100));
            $female = $population - $male;

            VillageStatistic::create([
                'tenant_id' => $tenant->id,
                'total_population' => $population,
                'total_families' => $families,
                'total_rt' => rand(8, 20),
                'total_rw' => rand(3, 6),
                'total_umkm' => rand(15, 50),
                'population_by_gender' => [
                    'laki_laki' => $male,
                    'perempuan' => $female,
                ],
                'population_by_age' => [
                    '0-14' => (int) ($population * 0.25),
                    '15-24' => (int) ($population * 0.18),
                    '25-44' => (int) ($population * 0.30),
                    '45-64' => (int) ($population * 0.18),
                    '65+' => (int) ($population * 0.09),
                ],
                'population_by_education' => [
                    'Tidak Sekolah' => (int) ($population * 0.05),
                    'SD' => (int) ($population * 0.25),
                    'SMP' => (int) ($population * 0.20),
                    'SMA' => (int) ($population * 0.30),
                    'D3' => (int) ($population * 0.08),
                    'S1' => (int) ($population * 0.10),
                    'S2/S3' => (int) ($population * 0.02),
                ],
                'population_by_occupation' => [
                    'Petani' => (int) ($population * 0.30),
                    'Pedagang' => (int) ($population * 0.15),
                    'PNS' => (int) ($population * 0.05),
                    'Wiraswasta' => (int) ($population * 0.20),
                    'Buruh' => (int) ($population * 0.15),
                    'Lainnya' => (int) ($population * 0.15),
                ],
                'year' => 2024,
            ]);
        }
    }

    private function seedSystemLogs(array $tenants): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();

        $logEntries = [
            ['level' => 'info', 'action' => 'auth.login.success', 'message' => 'Super admin logged in successfully', 'user_id' => $superAdmin->id, 'tenant_id' => null],
            ['level' => 'info', 'action' => 'tenant.created', 'message' => 'Tenant "Desa Digital Sukamaju" created', 'user_id' => $superAdmin->id, 'tenant_id' => $tenants[0]->id],
            ['level' => 'info', 'action' => 'tenant.created', 'message' => 'Tenant "Desa Mekar Sari" created', 'user_id' => $superAdmin->id, 'tenant_id' => $tenants[1]->id],
            ['level' => 'info', 'action' => 'tenant.created', 'message' => 'Tenant "Kampung Inovasi Maju" created', 'user_id' => $superAdmin->id, 'tenant_id' => $tenants[2]->id],
            ['level' => 'warning', 'action' => 'subscription.expiring', 'message' => 'Tenant "Desa Sumber Rejeki" subscription expiring in 7 days', 'user_id' => null, 'tenant_id' => $tenants[3]->id],
            ['level' => 'info', 'action' => 'report.created', 'message' => 'New report submitted: Jalan berlubang di RT 03', 'user_id' => null, 'tenant_id' => $tenants[0]->id],
            ['level' => 'error', 'action' => 'backup.failed', 'message' => 'Database backup failed: disk space insufficient', 'user_id' => null, 'tenant_id' => null],
            ['level' => 'info', 'action' => 'auth.login.success', 'message' => 'Admin desa logged in for Desa Mekar Sari', 'user_id' => null, 'tenant_id' => $tenants[1]->id],
            ['level' => 'warning', 'action' => 'storage.threshold', 'message' => 'Tenant "Kampung Inovasi Maju" storage usage at 80%', 'user_id' => null, 'tenant_id' => $tenants[2]->id],
            ['level' => 'info', 'action' => 'broadcast.sent', 'message' => 'Broadcast "Pengumuman Musdes" sent to 150 recipients', 'user_id' => $superAdmin->id, 'tenant_id' => null],
            ['level' => 'error', 'action' => 'auth.login.failed', 'message' => 'Failed login attempt from IP 192.168.1.100', 'user_id' => null, 'tenant_id' => null],
            ['level' => 'info', 'action' => 'tenant.updated', 'message' => 'Tenant "Desa Tirta Makmur" deactivated', 'user_id' => $superAdmin->id, 'tenant_id' => $tenants[4]->id],
            ['level' => 'info', 'action' => 'news.published', 'message' => 'News article "Pembangunan Jalan Desa Tahap II" published', 'user_id' => null, 'tenant_id' => $tenants[0]->id],
            ['level' => 'warning', 'action' => 'subscription.expired', 'message' => 'Tenant "Desa Tirta Makmur" subscription has expired', 'user_id' => null, 'tenant_id' => $tenants[4]->id],
            ['level' => 'info', 'action' => 'feature.toggled', 'message' => 'Feature "marketplace_umkm" enabled for Desa Mekar Sari', 'user_id' => $superAdmin->id, 'tenant_id' => $tenants[1]->id],
        ];

        foreach ($logEntries as $idx => $entry) {
            SystemLog::create([
                'level' => $entry['level'],
                'tenant_id' => $entry['tenant_id'],
                'user_id' => $entry['user_id'],
                'action' => $entry['action'],
                'message' => $entry['message'],
                'context' => null,
                'ip_address' => '192.168.1.' . rand(1, 254),
                'created_at' => now()->subHours(rand(1, 72))->subMinutes($idx * 15),
            ]);
        }
    }

    private function seedBroadcasts(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();

        Broadcast::create([
            'sender_id' => $superAdmin->id,
            'title' => 'Pengumuman Jadwal Musyawarah Desa',
            'content' => 'Kepada seluruh warga desa, diberitahukan bahwa Musyawarah Desa akan dilaksanakan pada hari Sabtu, 20 Januari 2024 pukul 09.00 di Balai Desa. Agenda: pembahasan RKPDes 2025. Kehadiran warga sangat diharapkan.',
            'target_type' => 'all',
            'target_filter' => null,
            'status' => 'sent',
            'scheduled_at' => now()->subDays(5),
            'sent_at' => now()->subDays(5),
            'reach_count' => 150,
            'read_count' => 98,
        ]);

        Broadcast::create([
            'sender_id' => $superAdmin->id,
            'title' => 'Reminder: Pembayaran PBB Tahun 2024',
            'content' => 'Mengingatkan kepada seluruh warga untuk segera melunasi Pajak Bumi dan Bangunan (PBB) tahun 2024 sebelum jatuh tempo tanggal 30 September 2024. Pembayaran dapat dilakukan di kantor desa atau melalui bank.',
            'target_type' => 'all',
            'target_filter' => null,
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3),
            'sent_at' => null,
            'reach_count' => 0,
            'read_count' => 0,
        ]);

        Broadcast::create([
            'sender_id' => $superAdmin->id,
            'title' => 'Info Bantuan Langsung Tunai (BLT)',
            'content' => 'Pemerintah desa akan menyalurkan BLT Dana Desa tahap II. Penerima manfaat diharapkan membawa KTP dan KK asli saat pengambilan di kantor desa.',
            'target_type' => 'selected_tenants',
            'target_filter' => ['plan' => 'free'],
            'status' => 'draft',
            'scheduled_at' => null,
            'sent_at' => null,
            'reach_count' => 0,
            'read_count' => 0,
        ]);
    }
}
