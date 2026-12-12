<?php

namespace Tests\Feature;

use App\Models\BarangTitipan;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\PeriodePerhitungan;
use App\Models\Pengguna;
use App\Models\TransaksiPenjualan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature Test alur inti sistem penitipan barang mitra (REST API /api/v1).
 *
 * Pemetaan ke Traceability Matrix (Bab 5):
 *  F-01, NF-01, NF-02  -> test_login_*, test_me_*, test_logout_*, test_akses_tanpa_token_*,
 *                         test_login_dibatasi_*, test_peran_*, test_admin_dan_mitra_ditolak_*
 *  NF-03 (+F-15)       -> test_mitra_hanya_*, test_mitra_menerima_404_*, test_admin_dan_pemilik_*
 *  F-03, F-04, F-16    -> test_penitipan_*, test_retur_*, test_daftar_dipaginasi_*
 *  F-05 s.d. F-08      -> test_penjualan_*, test_snapshot_*, test_stok_habis_*, test_pembatalan_*
 *  F-09 s.d. F-12      -> test_periode_*, test_hitung_ulang_*, test_finalisasi_*
 *  F-13, F-14, NF-04   -> test_pembayaran_*, test_pemilik_mencatat_cicilan_*, test_periode_lunas_*
 *
 * Catatan: lockForUpdate (konkurensi nyata) tidak dapat dibuktikan pada satu proses uji;
 * NF-04 diuji melalui batas stok, batas sisa tagihan, dan aritmetika nominal dalam sen.
 */
class KonsinyasiAlurIntiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1';

    private Mitra $mitraA;
    private Mitra $mitraB;
    private Pengguna $admin;
    private Pengguna $pemilik;
    private Pengguna $userA;
    private Pengguna $userB;
    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mitraA = $this->buatMitra('MTR-A', 'Toko A', 15);
        $this->mitraB = $this->buatMitra('MTR-B', 'Toko B', 10);

        $this->admin   = $this->buatPengguna('admin', null, 'admin@uji.test');
        $this->pemilik = $this->buatPengguna('pemilik', null, 'pemilik@uji.test');
        $this->userA   = $this->buatPengguna('mitra', $this->mitraA, 'mitra.a@uji.test');
        $this->userB   = $this->buatPengguna('mitra', $this->mitraB, 'mitra.b@uji.test');
    }

    // =====================================================================
    // 1. AUTENTIKASI, PROFIL, PEMBATASAN PERAN (F-01, NF-01, NF-02)
    // =====================================================================

    public function test_login_berhasil_mengembalikan_token_sanctum(): void
    {
        $res = $this->postJson(self::API . '/auth/login', ['email' => 'admin@uji.test', 'password' => 'password']);

        $res->assertOk()
            ->assertJsonStructure(['token', 'pengguna' => ['id', 'nama', 'email', 'peran']])
            ->assertJsonPath('pengguna.peran', 'admin')
            ->assertJsonMissingPath('pengguna.password');
        $this->assertNotEmpty($res->json('token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_gagal_dengan_kredensial_salah_dan_input_tidak_valid(): void
    {
        $salah = $this->postJson(self::API . '/auth/login', ['email' => 'admin@uji.test', 'password' => 'salah']);
        $salah->assertStatus(401);
        $this->pesan($salah, 'Email atau password salah');

        $this->postJson(self::API . '/auth/login', ['email' => 'tidak-ada@uji.test', 'password' => 'password'])->assertStatus(401);
        $this->postJson(self::API . '/auth/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_dengan_token_asli_mengembalikan_profil_dan_mitra(): void
    {
        $token = $this->postJson(self::API . '/auth/login', ['email' => 'mitra.a@uji.test', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson(self::API . '/auth/me')
            ->assertOk()
            ->assertJsonPath('data.peran', 'mitra')
            ->assertJsonPath('data.mitra.id', $this->mitraA->id)
            ->assertJsonPath('data.mitra.nama_mitra', 'Toko A');
    }

    public function test_logout_mencabut_token(): void
    {
        $token = $this->postJson(self::API . '/auth/login', ['email' => 'admin@uji.test', 'password' => 'password'])
            ->assertOk()->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson(self::API . '/auth/logout')
            ->assertOk()
            ->assertJsonPath('pesan', 'Logout berhasil.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_akses_tanpa_token_atau_token_salah_ditolak_401(): void
    {
        $this->getJson(self::API . '/auth/me')->assertUnauthorized();
        $this->getJson(self::API . '/barang-titipan')->assertUnauthorized();
        $this->getJson(self::API . '/periode-perhitungan')->assertUnauthorized();
        $this->postJson(self::API . '/auth/logout')->assertUnauthorized();
        $this->postJson(self::API . '/pembayaran', [])->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer 999|token-palsu')
            ->getJson(self::API . '/auth/me')
            ->assertUnauthorized();
    }

    public function test_login_dibatasi_10_percobaan_per_menit(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson(self::API . '/auth/login', ['email' => 'admin@uji.test', 'password' => 'salah'])
                ->assertStatus(401);
        }

        // Percobaan ke-11 pada menit yang sama diblokir oleh throttle:10,1
        $this->postJson(self::API . '/auth/login', ['email' => 'admin@uji.test', 'password' => 'password'])
            ->assertStatus(429);
    }

    public function test_peran_non_admin_ditolak_403_pada_fitur_tulis_admin(): void
    {
        $fiturAdmin = [
            ['POST', '/mitra'],
            ['PUT', '/mitra/' . $this->mitraA->id],
            ['POST', '/barang-titipan'],
            ['POST', '/barang-titipan/1/retur'],
            ['POST', '/transaksi-penjualan'],
            ['DELETE', '/transaksi-penjualan/1'],
            ['POST', '/periode-perhitungan'],
            ['POST', '/periode-perhitungan/1/hitung-ulang'],
            ['POST', '/periode-perhitungan/1/finalisasi'],
        ];

        foreach ([$this->userA, $this->pemilik] as $pengguna) {
            $this->masuk($pengguna);
            foreach ($fiturAdmin as [$metode, $path]) {
                $res = $this->json($metode, self::API . $path, []);
                $res->assertForbidden();
                $this->assertNotEmpty($res->json('pesan'), "$metode $path harus membawa pesan 403");
            }
        }

        // Tidak ada data yang sempat terbentuk
        $this->assertDatabaseCount('mitra', 2);
        $this->assertDatabaseCount('barang_titipan', 0);
        $this->assertDatabaseCount('transaksi_penjualan', 0);
        $this->assertDatabaseCount('periode_perhitungan', 0);
    }

    public function test_admin_dan_mitra_ditolak_403_mencatat_pembayaran(): void
    {
        $this->masuk($this->admin);
        $periode = $this->siapkanPeriodeFinal();

        $payload = ['periode_perhitungan_id' => $periode->id, 'jumlah_bayar' => 1000, 'tanggal_bayar' => $this->hari(0)];

        foreach ([$this->admin, $this->userA] as $pengguna) {
            $this->masuk($pengguna);
            $this->postJson(self::API . '/pembayaran', $payload)->assertForbidden();
        }

        $this->assertDatabaseCount('pembayaran', 0);
        $this->uang(0, $periode->fresh()->total_terbayar);
    }

    // =====================================================================
    // 2. ISOLASI DATA MITRA / DATA SCOPING (NF-03)
    // =====================================================================

    public function test_mitra_hanya_melihat_data_miliknya_pada_daftar(): void
    {
        $id = $this->fixtureDuaMitra();
        $this->masuk($this->userA);

        foreach ($id as $sumber => [$idA, $idB]) {
            $res = $this->getJson(self::API . '/' . $sumber);
            $res->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $idA);
            $this->assertNotContains($idB, array_column($res->json('data'), 'id'), "$sumber memuat data mitra lain");
        }

        // Filter ke mitra lain tidak dapat menembus scoping
        $this->getJson(self::API . '/barang-titipan?mitra_id=' . $this->mitraB->id)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::API . '/periode-perhitungan?mitra_id=' . $this->mitraB->id)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_mitra_menerima_404_untuk_data_milik_mitra_lain(): void
    {
        $id = $this->fixtureDuaMitra();
        $this->masuk($this->userA);

        foreach ($id as $sumber => [$idA, $idB]) {
            $this->getJson(self::API . "/$sumber/$idA")->assertOk()->assertJsonPath('data.id', $idA);
            $this->getJson(self::API . "/$sumber/$idB")->assertNotFound();
        }

        // Sebaliknya, mitra B tidak dapat membuka data mitra A
        $this->masuk($this->userB);
        $this->getJson(self::API . '/periode-perhitungan/' . $id['periode-perhitungan'][0])->assertNotFound();
        $this->getJson(self::API . '/pembayaran/' . $id['pembayaran'][0])->assertNotFound();
    }

    public function test_admin_dan_pemilik_melihat_seluruh_data(): void
    {
        $id = $this->fixtureDuaMitra();

        foreach ([$this->admin, $this->pemilik] as $pengguna) {
            $this->masuk($pengguna);
            foreach ($id as $sumber => [$idA, $idB]) {
                $this->getJson(self::API . '/' . $sumber)->assertOk()->assertJsonCount(2, 'data');
                $this->getJson(self::API . "/$sumber/$idB")->assertOk();
            }
        }

        // Rincian periode memuat sisa_tagihan
        $this->getJson(self::API . '/periode-perhitungan/' . $id['periode-perhitungan'][0])
            ->assertOk()->assertJsonStructure(['data' => ['sisa_tagihan', 'transaksi_penjualan', 'pembayaran']]);
    }

    // =====================================================================
    // 3. PENITIPAN, RETUR, VALIDASI INPUT (F-03, F-04, F-16)
    // =====================================================================

    public function test_penitipan_mencatat_barang_titipan_baru(): void
    {
        $this->masuk($this->admin);

        $res = $this->postJson(self::API . '/barang-titipan', [
            'mitra_id' => $this->mitraA->id, 'nama_barang' => 'Kopi 200g', 'harga_satuan' => 25000,
            'jumlah_titip' => 50, 'tanggal_titip' => $this->hari(0),
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.kode_titipan', 'TTP-MTR-A-001')
            ->assertJsonPath('data.stok_tersedia', 50)
            ->assertJsonPath('data.jumlah_retur', 0)
            ->assertJsonPath('data.status', 'aktif');
        $this->uang(15, $res->json('data.tarif_komisi')); // default dari mitra

        // Tarif boleh ditentukan lain; urutan kode bertambah
        $res2 = $this->postJson(self::API . '/barang-titipan', [
            'mitra_id' => $this->mitraA->id, 'nama_barang' => 'Teh', 'harga_satuan' => 10000,
            'jumlah_titip' => 5, 'tanggal_titip' => $this->hari(0), 'tarif_komisi' => 20,
        ])->assertCreated()->assertJsonPath('data.kode_titipan', 'TTP-MTR-A-002');
        $this->uang(20, $res2->json('data.tarif_komisi'));
    }

    public function test_penitipan_ditolak_untuk_mitra_nonaktif_dan_input_tidak_valid(): void
    {
        $this->masuk($this->admin);
        $nonaktif = $this->buatMitra('MTR-N', 'Toko Nonaktif', 10, 'nonaktif');

        $res = $this->postJson(self::API . '/barang-titipan', [
            'mitra_id' => $nonaktif->id, 'nama_barang' => 'X', 'harga_satuan' => 1000,
            'jumlah_titip' => 5, 'tanggal_titip' => $this->hari(0),
        ]);
        $res->assertStatus(422);
        $this->pesan($res, 'nonaktif');

        $this->postJson(self::API . '/barang-titipan', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mitra_id', 'nama_barang', 'harga_satuan', 'jumlah_titip', 'tanggal_titip']);

        $this->postJson(self::API . '/barang-titipan', [
            'mitra_id' => 99999, 'nama_barang' => 'X', 'harga_satuan' => -5,
            'jumlah_titip' => 0, 'tanggal_titip' => 'bukan-tanggal', 'tarif_komisi' => 150,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['mitra_id', 'harga_satuan', 'jumlah_titip', 'tanggal_titip', 'tarif_komisi']);

        $this->assertDatabaseCount('barang_titipan', 0);
    }

    public function test_retur_mengurangi_stok_dan_menandai_ditarik_saat_habis(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA); // stok 30

        $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 10])
            ->assertOk()
            ->assertJsonPath('data.stok_tersedia', 20)
            ->assertJsonPath('data.jumlah_retur', 10)
            ->assertJsonPath('data.status', 'aktif');

        $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 20])
            ->assertOk()
            ->assertJsonPath('data.stok_tersedia', 0)
            ->assertJsonPath('data.jumlah_retur', 30)
            ->assertJsonPath('data.status', 'ditarik');

        // Barang yang sudah ditarik tidak dapat diretur lagi
        $res = $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 1]);
        $res->assertStatus(422);
        $this->pesan($res, 'barang aktif');
    }

    public function test_retur_melebihi_stok_atau_tidak_valid_ditolak_422(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA); // stok 30

        $res = $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 31]);
        $res->assertStatus(422);
        $this->pesan($res, 'melebihi stok');

        $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['jumlah_retur']);
        $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", ['jumlah_retur' => 'abc'])
            ->assertStatus(422)->assertJsonValidationErrors(['jumlah_retur']);
        $this->postJson(self::API . "/barang-titipan/{$barang->id}/retur", [])
            ->assertStatus(422)->assertJsonValidationErrors(['jumlah_retur']);

        $barang->refresh();
        $this->assertSame(30, $barang->stok_tersedia);
        $this->assertSame(0, $barang->jumlah_retur);
    }

    public function test_daftar_dipaginasi_15_dan_dapat_difilter(): void
    {
        for ($i = 0; $i < 16; $i++) {
            $this->barang($this->mitraA);
        }
        BarangTitipan::query()->limit(3)->get()->each->update(['status' => 'selesai', 'stok_tersedia' => 0]);

        $this->masuk($this->admin);
        $hal1 = $this->getJson(self::API . '/barang-titipan')->assertOk();
        $this->assertCount(15, $hal1->json('data'));
        $this->assertSame(16, $hal1->json('total'));
        $this->assertSame(2, $hal1->json('last_page'));

        $this->getJson(self::API . '/barang-titipan?page=2')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::API . '/barang-titipan?status=selesai')->assertOk()->assertJsonPath('total', 3);
        $this->getJson(self::API . '/barang-titipan?status=aktif')->assertOk()->assertJsonPath('total', 13);
    }

    // =====================================================================
    // 4. PENJUALAN, SNAPSHOT, STOK HABIS, PEMBATALAN (F-05 s.d. F-08)
    // =====================================================================

    public function test_penjualan_mengurangi_stok_dan_menyimpan_snapshot(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA, ['harga_satuan' => 10000, 'tarif_komisi' => 15]);

        $this->jual($barang, 4, -5, ['catatan' => 'uji'])
            ->assertCreated()
            ->assertJsonPath('data.jumlah_terjual', 4);

        $t = TransaksiPenjualan::firstOrFail();
        $this->uang(10000, $t->harga_satuan);
        $this->uang(15, $t->tarif_komisi_snapshot);
        $this->uang(40000, $t->subtotal);
        $this->assertSame($this->admin->id, $t->dicatat_oleh);
        $this->assertNull($t->periode_perhitungan_id); // belum direkap
        $this->assertSame(26, $barang->fresh()->stok_tersedia);
        $this->assertSame('aktif', $barang->fresh()->status);
    }

    public function test_snapshot_tidak_berubah_saat_harga_dan_tarif_master_diubah(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA, ['harga_satuan' => 10000, 'tarif_komisi' => 15]);

        $this->jual($barang, 4, -5)->assertCreated();
        $lama = TransaksiPenjualan::firstOrFail();

        // Master diubah: harga dan tarif barang, serta tarif default mitra melalui API
        $barang->update(['harga_satuan' => 99999, 'tarif_komisi' => 50]);
        $this->putJson(self::API . '/mitra/' . $this->mitraA->id, [
            'kode_mitra' => 'MTR-A', 'nama_mitra' => 'Toko A', 'tarif_komisi_default' => 40, 'status' => 'aktif',
        ])->assertOk();

        // Transaksi lama tetap memakai nilai saat kejadian
        $lama->refresh();
        $this->uang(10000, $lama->harga_satuan);
        $this->uang(15, $lama->tarif_komisi_snapshot);
        $this->uang(40000, $lama->subtotal);

        // Transaksi baru memakai nilai master yang baru
        $this->jual($barang, 2, -4)->assertCreated();
        $baru = TransaksiPenjualan::where('id', '!=', $lama->id)->firstOrFail();
        $this->uang(99999, $baru->harga_satuan);
        $this->uang(50, $baru->tarif_komisi_snapshot);
        $this->uang(199998, $baru->subtotal);
    }

    public function test_stok_habis_mengubah_status_selesai_dan_menolak_penjualan_berikutnya(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA, ['jumlah_titip' => 5, 'stok_tersedia' => 5]);

        $this->jual($barang, 5, -2)->assertCreated();
        $barang->refresh();
        $this->assertSame(0, $barang->stok_tersedia);
        $this->assertSame('selesai', $barang->status);

        $res = $this->jual($barang, 1, -1);
        $res->assertStatus(422);
        $this->pesan($res, 'berstatus selesai');
        $this->assertDatabaseCount('transaksi_penjualan', 1);
    }

    public function test_penjualan_ditolak_bila_melebihi_stok_atau_input_tidak_valid(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA, ['jumlah_titip' => 5, 'stok_tersedia' => 5, 'tanggal_titip' => $this->hari(-3)]);

        $res = $this->jual($barang, 6, -1);
        $res->assertStatus(422);
        $this->pesan($res, 'melebihi stok');

        $res = $this->jual($barang, 1, -10); // sebelum tanggal_titip
        $res->assertStatus(422);
        $this->pesan($res, 'tidak boleh lebih awal');

        $this->jual($barang, 1, 2)->assertStatus(422)->assertJsonValidationErrors(['tanggal_transaksi']); // masa depan
        $this->jual($barang, 0, -1)->assertStatus(422)->assertJsonValidationErrors(['jumlah_terjual']);
        $this->postJson(self::API . '/transaksi-penjualan', [
            'barang_titipan_id' => 99999, 'jumlah_terjual' => 1, 'tanggal_transaksi' => $this->hari(-1),
        ])->assertStatus(422)->assertJsonValidationErrors(['barang_titipan_id']);

        $this->assertSame(5, $barang->fresh()->stok_tersedia);
        $this->assertDatabaseCount('transaksi_penjualan', 0);
    }

    public function test_pembatalan_mengembalikan_stok_dan_status_aktif(): void
    {
        $this->masuk($this->admin);
        $barang = $this->barang($this->mitraA, ['jumlah_titip' => 5, 'stok_tersedia' => 5]);

        // Pembatalan sebagian
        $id = $this->jual($barang, 2, -3)->assertCreated()->json('data.id');
        $this->assertSame(3, $barang->fresh()->stok_tersedia);
        $this->deleteJson(self::API . "/transaksi-penjualan/$id")->assertNoContent();
        $this->assertSame(5, $barang->fresh()->stok_tersedia);
        $this->assertDatabaseMissing('transaksi_penjualan', ['id' => $id]);

        // Pembatalan setelah stok habis (status selesai) mengembalikan status aktif
        $id2 = $this->jual($barang, 5, -2)->assertCreated()->json('data.id');
        $this->assertSame('selesai', $barang->fresh()->status);
        $this->deleteJson(self::API . "/transaksi-penjualan/$id2")->assertNoContent();
        $barang->refresh();
        $this->assertSame(5, $barang->stok_tersedia);
        $this->assertSame('aktif', $barang->status);
    }

    // =====================================================================
    // 5. PERIODE DRAF, HITUNG ULANG, FINALISASI, PENGUNCIAN (F-09 s.d. F-12)
    // =====================================================================

    public function test_periode_draf_dibuat_dan_hanya_menautkan_transaksi_yang_tepat(): void
    {
        $this->masuk($this->admin);
        $this->penjualanDasar();

        $res = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.status', 'draf')
            ->assertJsonPath('data.kode_periode', sprintf('PRD-MTR-A-%s-%s', now()->addDays(-20)->format('Ymd'), now()->addDays(-1)->format('Ymd')))
            ->assertJsonPath('data.total_terjual', 10);

        $p = PeriodePerhitungan::findOrFail($res->json('data.id'));
        $this->uang(100000, $p->penjualan_kotor); // 4x10.000 + 6x10.000
        $this->uang(15000, $p->komisi_mitra);     // 15% x 100.000
        $this->uang(85000, $p->hak_pemilik);      // kotor - komisi
        $this->uang(0, $p->total_terbayar);
        $this->assertNull($p->difinalkan_pada);

        // Hanya 2 transaksi mitra A dalam rentang yang tertaut; di luar rentang dan milik mitra B tidak
        $this->assertSame(2, TransaksiPenjualan::where('periode_perhitungan_id', $p->id)->count());
        $this->assertSame(2, TransaksiPenjualan::whereNull('periode_perhitungan_id')->count());
    }

    public function test_hitung_ulang_menjumlahkan_transaksi_baru_dengan_tepat(): void
    {
        $this->masuk($this->admin);
        [$bA] = $this->penjualanDasar();
        $id = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ])->assertCreated()->json('data.id');

        // Penjualan baru pada rentang periode draf: total belum berubah sebelum dihitung ulang
        $this->jual($bA, 2, -3)->assertCreated();
        $this->uang(100000, PeriodePerhitungan::findOrFail($id)->penjualan_kotor);

        $this->postJson(self::API . "/periode-perhitungan/$id/hitung-ulang")
            ->assertOk()
            ->assertJsonPath('data.total_terjual', 12)
            ->assertJsonPath('data.status', 'draf');

        $p = PeriodePerhitungan::findOrFail($id);
        $this->uang(120000, $p->penjualan_kotor);
        $this->uang(18000, $p->komisi_mitra);
        $this->uang(102000, $p->hak_pemilik);
        $this->assertSame(3, TransaksiPenjualan::where('periode_perhitungan_id', $id)->count());
    }

    public function test_periode_tidak_boleh_tumpang_tindih_dan_periode_kosong_tidak_dapat_difinalkan(): void
    {
        $this->masuk($this->admin);
        $this->penjualanDasar();
        $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ])->assertCreated();

        $res = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-10), 'tanggal_selesai' => $this->hari(5),
        ]);
        $res->assertStatus(422);
        $this->pesan($res, 'bertumpang tindih');

        $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-5), 'tanggal_selesai' => $this->hari(-10),
        ])->assertStatus(422)->assertJsonValidationErrors(['tanggal_selesai']);

        // Rentang tanpa transaksi: boleh dibuat (draf), tetapi tidak dapat difinalkan
        $kosongId = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-35), 'tanggal_selesai' => $this->hari(-31),
        ])->assertCreated()->assertJsonPath('data.total_terjual', 0)->json('data.id');

        $res = $this->postJson(self::API . "/periode-perhitungan/$kosongId/finalisasi");
        $res->assertStatus(422);
        $this->pesan($res, 'belum memiliki transaksi');
        $this->assertSame('draf', PeriodePerhitungan::findOrFail($kosongId)->status);
    }

    public function test_finalisasi_mengubah_status_dan_mengunci_periode(): void
    {
        $this->masuk($this->admin);
        [$bA, $bB] = $this->penjualanDasar();
        $id = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ])->assertCreated()->json('data.id');

        $this->postJson(self::API . "/periode-perhitungan/$id/finalisasi")
            ->assertOk()->assertJsonPath('data.status', 'final');
        $p = PeriodePerhitungan::findOrFail($id);
        $this->assertNotNull($p->difinalkan_pada);

        // Hitung ulang dan finalisasi ulang ditolak
        $res = $this->postJson(self::API . "/periode-perhitungan/$id/hitung-ulang");
        $res->assertStatus(422);
        $this->pesan($res, 'berstatus final');
        $this->postJson(self::API . "/periode-perhitungan/$id/finalisasi")->assertStatus(422);

        // Penambahan penjualan pada rentang periode final ditolak, stok tidak berubah
        $stokSebelum = $bA->fresh()->stok_tersedia;
        $res = $this->jual($bA, 1, -7);
        $res->assertStatus(422);
        $this->pesan($res, 'sudah final');
        $this->assertSame($stokSebelum, $bA->fresh()->stok_tersedia);

        // Pembatalan transaksi dalam periode final ditolak
        $terkunci = TransaksiPenjualan::where('periode_perhitungan_id', $id)->firstOrFail();
        $res = $this->deleteJson(self::API . "/transaksi-penjualan/{$terkunci->id}");
        $res->assertStatus(422);
        $this->pesan($res, 'sudah final');
        $this->assertDatabaseHas('transaksi_penjualan', ['id' => $terkunci->id]);

        // Penguncian hanya berlaku pada rentang dan mitra yang bersangkutan
        $this->jual($bA, 1, 0)->assertCreated(); // hari ini berada di luar rentang
        $this->jual($bB, 1, -7)->assertCreated(); // mitra B tidak terkunci
    }

    // =====================================================================
    // 6. PEMBAYARAN BERTAHAP, BATAS SISA TAGIHAN, LUNAS (F-13, F-14, NF-04)
    // =====================================================================

    public function test_pembayaran_pada_periode_draf_ditolak(): void
    {
        $this->masuk($this->admin);
        $this->penjualanDasar();
        $id = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ])->assertCreated()->json('data.id');

        $this->masuk($this->pemilik);
        $res = $this->postJson(self::API . '/pembayaran', [
            'periode_perhitungan_id' => $id, 'jumlah_bayar' => 1000, 'tanggal_bayar' => $this->hari(0),
        ]);
        $res->assertStatus(422);
        $this->pesan($res, 'masih draf');
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_pemilik_mencatat_cicilan_hingga_lunas_secara_otomatis(): void
    {
        $periode = $this->siapkanPeriodeFinal(); // hak_pemilik = 85.000,00
        $this->masuk($this->pemilik);

        // Cicilan 1 dan 2: 28.333,33 (status tetap final)
        for ($ke = 1; $ke <= 2; $ke++) {
            $this->bayar($periode, 28333.33)
                ->assertCreated()
                ->assertJsonPath('data.kode_pembayaran', sprintf('BYR-%s-%02d', $periode->kode_periode, $ke))
                ->assertJsonPath('data.periode_perhitungan.status', 'final');
        }
        $periode->refresh();
        $this->uang(56666.66, $periode->total_terbayar);
        $this->assertSame('final', $periode->status);
        $this->uang(28333.34, $this->getJson(self::API . "/periode-perhitungan/{$periode->id}")->json('data.sisa_tagihan'));

        // 1 sen di atas sisa ditolak; total_terbayar tidak berubah
        $res = $this->bayar($periode, 28333.35);
        $res->assertStatus(422);
        $this->pesan($res, 'melebihi sisa tagihan');
        $this->uang(56666.66, $periode->fresh()->total_terbayar);

        // Cicilan terakhir tepat sebesar sisa -> lunas otomatis (tanpa selisih pembulatan)
        $this->bayar($periode, 28333.34)
            ->assertCreated()
            ->assertJsonPath('data.kode_pembayaran', sprintf('BYR-%s-03', $periode->kode_periode))
            ->assertJsonPath('data.periode_perhitungan.status', 'lunas');

        $periode->refresh();
        $this->assertSame('lunas', $periode->status);
        $this->uang(85000, $periode->total_terbayar);
        $this->uang(0, $periode->sisa_tagihan);
        $this->assertSame(3, Pembayaran::where('periode_perhitungan_id', $periode->id)->count());
        $this->assertSame(3, Pembayaran::where('dicatat_oleh', $this->pemilik->id)->count());
    }

    public function test_pembayaran_melebihi_sisa_tagihan_atau_tidak_valid_ditolak_422(): void
    {
        $periode = $this->siapkanPeriodeFinal();
        $this->masuk($this->pemilik);

        $res = $this->bayar($periode, 85000.01);
        $res->assertStatus(422);
        $this->pesan($res, 'melebihi sisa tagihan');

        $this->bayar($periode, 0)->assertStatus(422)->assertJsonValidationErrors(['jumlah_bayar']);
        $this->bayar($periode, -100)->assertStatus(422)->assertJsonValidationErrors(['jumlah_bayar']);
        $this->postJson(self::API . '/pembayaran', [
            'periode_perhitungan_id' => $periode->id, 'jumlah_bayar' => 1000, 'tanggal_bayar' => $this->hari(3),
        ])->assertStatus(422)->assertJsonValidationErrors(['tanggal_bayar']);
        $this->postJson(self::API . '/pembayaran', [
            'periode_perhitungan_id' => 99999, 'jumlah_bayar' => 1000, 'tanggal_bayar' => $this->hari(0),
        ])->assertStatus(422)->assertJsonValidationErrors(['periode_perhitungan_id']);

        $this->assertDatabaseCount('pembayaran', 0);
        $this->uang(0, $periode->fresh()->total_terbayar);
        $this->assertSame('final', $periode->fresh()->status);
    }

    public function test_periode_lunas_menolak_pembayaran_dan_semua_perubahan(): void
    {
        $periode = $this->siapkanPeriodeFinal();
        $this->masuk($this->pemilik);
        $this->bayar($periode, 85000)->assertCreated()->assertJsonPath('data.periode_perhitungan.status', 'lunas');

        $res = $this->bayar($periode, 1);
        $res->assertStatus(422);
        $this->pesan($res, 'sudah lunas');

        $this->masuk($this->admin);
        $res = $this->postJson(self::API . "/periode-perhitungan/{$periode->id}/hitung-ulang");
        $res->assertStatus(422);
        $this->pesan($res, 'berstatus lunas');

        $barang = BarangTitipan::where('mitra_id', $this->mitraA->id)->firstOrFail();
        $res = $this->jual($barang, 1, -7);
        $res->assertStatus(422);
        $this->pesan($res, 'sudah lunas');

        $this->assertDatabaseCount('pembayaran', 1);
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    private function buatMitra(string $kode, string $nama, float $tarif, string $status = 'aktif'): Mitra
    {
        return Mitra::create(['kode_mitra' => $kode, 'nama_mitra' => $nama, 'tarif_komisi_default' => $tarif, 'status' => $status]);
    }

    private function buatPengguna(string $peran, ?Mitra $mitra, string $email): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran) . ' Uji', 'email' => $email, 'password' => 'password',
            'peran' => $peran, 'mitra_id' => $mitra?->id,
        ]);
    }

    private function barang(Mitra $mitra, array $o = []): BarangTitipan
    {
        return BarangTitipan::create(array_merge([
            'mitra_id'      => $mitra->id,
            'kode_titipan'  => 'TTP-UJI-' . str_pad((string) ++$this->urut, 3, '0', STR_PAD_LEFT),
            'nama_barang'   => 'Barang Uji ' . $this->urut,
            'harga_satuan'  => 10000,
            'tarif_komisi'  => $mitra->tarif_komisi_default,
            'jumlah_titip'  => 30,
            'stok_tersedia' => 30,
            'jumlah_retur'  => 0,
            'tanggal_titip' => $this->hari(-40),
            'status'        => 'aktif',
        ], $o));
    }

    private function masuk(Pengguna $pengguna): void
    {
        Sanctum::actingAs($pengguna, ['*']);
    }

    /** Tanggal relatif terhadap hari ini (format Y-m-d). */
    private function hari(int $selisih): string
    {
        return now()->addDays($selisih)->toDateString();
    }

    /** Perbandingan nominal desimal. */
    private function uang(float|int|string $harapan, float|int|string|null $aktual): void
    {
        $this->assertEqualsWithDelta((float) $harapan, (float) $aktual, 0.001);
    }

    private function pesan(TestResponse $res, string $potongan): void
    {
        $this->assertStringContainsString($potongan, (string) $res->json('pesan'));
    }

    /** Catat penjualan lewat API (pengguna aktif harus admin). */
    private function jual(BarangTitipan $barang, int $jumlah, int $hariRelatif, array $tambahan = []): TestResponse
    {
        return $this->postJson(self::API . '/transaksi-penjualan', array_merge([
            'barang_titipan_id' => $barang->id,
            'jumlah_terjual'    => $jumlah,
            'tanggal_transaksi' => $this->hari($hariRelatif),
        ], $tambahan));
    }

    private function bayar(PeriodePerhitungan $periode, float|int $jumlah): TestResponse
    {
        return $this->postJson(self::API . '/pembayaran', [
            'periode_perhitungan_id' => $periode->id,
            'jumlah_bayar'           => $jumlah,
            'tanggal_bayar'          => $this->hari(0),
            'metode_bayar'           => 'transfer',
        ]);
    }

    /**
     * Data penjualan dasar (pengguna aktif harus admin):
     *  - Mitra A, 10.000/unit, komisi 15%: 4 unit (-10 hari) dan 6 unit (-5 hari) -> dalam rentang periode
     *  - Mitra A, 1 unit pada -30 hari -> di luar rentang periode
     *  - Mitra B, 3 unit pada -8 hari -> milik mitra lain
     * Periode uji: hari(-20) s.d. hari(-1) -> terjual 10, kotor 100.000, komisi 15.000, hak 85.000.
     *
     * @return array{0: BarangTitipan, 1: BarangTitipan}
     */
    private function penjualanDasar(): array
    {
        $bA = $this->barang($this->mitraA, ['harga_satuan' => 10000, 'tarif_komisi' => 15]);
        $bB = $this->barang($this->mitraB, ['harga_satuan' => 5000, 'tarif_komisi' => 10]);

        $this->jual($bA, 4, -10)->assertCreated();
        $this->jual($bA, 6, -5)->assertCreated();
        $this->jual($bA, 1, -30)->assertCreated();
        $this->jual($bB, 3, -8)->assertCreated();

        return [$bA, $bB];
    }

    /** Periode mitra A berstatus final (hak_pemilik 85.000), dibuat sebagai admin. */
    private function siapkanPeriodeFinal(): PeriodePerhitungan
    {
        $this->masuk($this->admin);
        $this->penjualanDasar();

        $id = $this->postJson(self::API . '/periode-perhitungan', [
            'mitra_id' => $this->mitraA->id, 'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
        ])->assertCreated()->json('data.id');
        $this->postJson(self::API . "/periode-perhitungan/$id/finalisasi")->assertOk();

        $periode = PeriodePerhitungan::findOrFail($id);
        $this->uang(85000, $periode->hak_pemilik);

        return $periode;
    }

    /**
     * Data lengkap untuk mitra A dan B (dibuat langsung via Eloquent).
     *
     * @return array<string, array{0:int,1:int}> sumber => [id milik A, id milik B]
     */
    private function fixtureDuaMitra(): array
    {
        $hasil = ['mitra' => [$this->mitraA->id, $this->mitraB->id]];

        foreach (['A' => $this->mitraA, 'B' => $this->mitraB] as $kunci => $mitra) {
            $barang  = $this->barang($mitra);
            $periode = PeriodePerhitungan::create([
                'mitra_id' => $mitra->id, 'kode_periode' => 'PRD-UJI-' . $kunci,
                'tanggal_mulai' => $this->hari(-20), 'tanggal_selesai' => $this->hari(-1),
                'total_terjual' => 2, 'penjualan_kotor' => 20000, 'komisi_mitra' => 3000,
                'hak_pemilik' => 17000, 'total_terbayar' => 1000, 'status' => 'final',
                'difinalkan_pada' => now(),
            ]);
            $transaksi = TransaksiPenjualan::create([
                'barang_titipan_id' => $barang->id, 'periode_perhitungan_id' => $periode->id,
                'dicatat_oleh' => $this->admin->id, 'jumlah_terjual' => 2, 'harga_satuan' => 10000,
                'tarif_komisi_snapshot' => 15, 'subtotal' => 20000, 'tanggal_transaksi' => $this->hari(-5),
            ]);
            $pembayaran = Pembayaran::create([
                'periode_perhitungan_id' => $periode->id, 'dicatat_oleh' => $this->pemilik->id,
                'kode_pembayaran' => 'BYR-UJI-' . $kunci, 'jumlah_bayar' => 1000, 'tanggal_bayar' => $this->hari(-1),
            ]);

            $hasil['barang-titipan'][]       = $barang->id;
            $hasil['transaksi-penjualan'][]  = $transaksi->id;
            $hasil['periode-perhitungan'][]  = $periode->id;
            $hasil['pembayaran'][]           = $pembayaran->id;
        }

        return $hasil;
    }
}