<?php

namespace Database\Seeders;

use App\Models\BarangTitipan;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\PeriodePerhitungan;
use App\Models\Pengguna;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data SIMULASI untuk keperluan studi kasus akademik.
 * Seluruh nama mitra, barang, dan angka bersifat fiktif.
 * Semua akun memakai password: "password".
 */
class DatabaseSeeder extends Seeder
{
    private int $noTitipan = 0;
    private int $noBayar = 0;

    public function run(): void
    {
        DB::transaction(function () {
            // 1. Mitra
            $m1 = Mitra::create(['kode_mitra' => 'MTR-001', 'nama_mitra' => 'Toko Sumber Rejeki', 'alamat' => 'Jl. Melati No. 12', 'telepon' => '081200000001', 'tarif_komisi_default' => 15.00, 'status' => Mitra::STATUS_AKTIF]);
            $m2 = Mitra::create(['kode_mitra' => 'MTR-002', 'nama_mitra' => 'Kios Maju Jaya', 'alamat' => 'Jl. Kenanga No. 5', 'telepon' => '081200000002', 'tarif_komisi_default' => 12.50, 'status' => Mitra::STATUS_AKTIF]);
            $m3 = Mitra::create(['kode_mitra' => 'MTR-003', 'nama_mitra' => 'Warung Berkah', 'alamat' => 'Jl. Anggrek No. 8', 'telepon' => '081200000003', 'tarif_komisi_default' => 10.00, 'status' => Mitra::STATUS_AKTIF]);

            // 2. Pengguna
            $admin = Pengguna::create(['nama' => 'Admin Sistem', 'email' => 'admin@contoh.test', 'password' => 'password', 'peran' => Pengguna::PERAN_ADMIN]);
            $pemilik = Pengguna::create(['nama' => 'Pemilik Usaha', 'email' => 'pemilik@contoh.test', 'password' => 'password', 'peran' => Pengguna::PERAN_PEMILIK]);
            Pengguna::create(['nama' => 'Petugas Sumber Rejeki', 'email' => 'mitra1@contoh.test', 'password' => 'password', 'peran' => Pengguna::PERAN_MITRA, 'mitra_id' => $m1->id]);
            Pengguna::create(['nama' => 'Petugas Maju Jaya', 'email' => 'mitra2@contoh.test', 'password' => 'password', 'peran' => Pengguna::PERAN_MITRA, 'mitra_id' => $m2->id]);
            Pengguna::create(['nama' => 'Petugas Berkah', 'email' => 'mitra3@contoh.test', 'password' => 'password', 'peran' => Pengguna::PERAN_MITRA, 'mitra_id' => $m3->id]);

            // 3. Barang titipan
            $b1 = $this->buatBarang($m1, 'Kopi Bubuk Arabika 200g', 50, 2, 35000, '2026-10-01');
            $b2 = $this->buatBarang($m1, 'Keripik Singkong Original', 80, 0, 12000, '2026-10-01');
            $b3 = $this->buatBarang($m2, 'Madu Hutan 250ml', 40, 1, 65000, '2026-10-01');
            $b4 = $this->buatBarang($m2, 'Sambal Botol Pedas', 60, 3, 18000, '2026-10-01');
            $b5 = $this->buatBarang($m3, 'Teh Herbal Celup', 70, 0, 22000, '2026-11-01');
            $b6 = $this->buatBarang($m3, 'Kacang Sangrai 250g', 30, 0, 15000, '2026-11-01');

            // 4 & 5. Periode + transaksi penjualan

            // Mitra 1 - Oktober 2026 -> lunas
            $p1 = $this->buatPeriode($m1, '2026-10-01', '2026-10-31');
            $this->catatPenjualan($b1, 10, '2026-10-05', $admin, $p1);
            $this->catatPenjualan($b1, 12, '2026-10-12', $admin, $p1);
            $this->catatPenjualan($b2, 20, '2026-10-18', $admin, $p1);
            $this->catatPenjualan($b2, 15, '2026-10-25', $admin, $p1);
            $this->rekap($p1, PeriodePerhitungan::STATUS_FINAL, '2026-11-02 09:00:00');

            // Mitra 1 - penjualan November, belum masuk periode (periode_perhitungan_id = null)
            $this->catatPenjualan($b1, 8, '2026-11-03', $admin, null, 'Belum direkap');
            $this->catatPenjualan($b2, 10, '2026-11-10', $admin, null, 'Belum direkap');

            // Mitra 2 - Oktober 2026 -> final, dibayar sebagian
            $p2 = $this->buatPeriode($m2, '2026-10-01', '2026-10-31');
            $this->catatPenjualan($b3, 6, '2026-10-07', $admin, $p2);
            $this->catatPenjualan($b4, 14, '2026-10-15', $admin, $p2);
            $this->catatPenjualan($b4, 10, '2026-10-27', $admin, $p2);
            $this->rekap($p2, PeriodePerhitungan::STATUS_FINAL, '2026-11-02 10:00:00');

            // Mitra 3 - 1-15 November 2026 -> draf
            $p3 = $this->buatPeriode($m3, '2026-11-01', '2026-11-15');
            $this->catatPenjualan($b5, 18, '2026-11-04', $admin, $p3);
            $this->catatPenjualan($b6, 15, '2026-11-04', $admin, $p3);
            $this->catatPenjualan($b6, 15, '2026-11-09', $admin, $p3);
            $this->rekap($p3, PeriodePerhitungan::STATUS_DRAF);
            $b6->update(['status' => BarangTitipan::STATUS_SELESAI]); // stok habis

            // 6. Pembayaran
            // p1: sekali bayar langsung lunas
            $this->bayar($p1, (float) $p1->hak_pemilik, '2026-11-05', 'transfer', 'Pelunasan periode Oktober 2026', $pemilik);
            $p1->update(['status' => PeriodePerhitungan::STATUS_LUNAS]);

            // p2: baru dibayar 50% (masih berstatus final)
            $this->bayar($p2, round((float) $p2->hak_pemilik / 2, 2), '2026-11-08', 'transfer', 'Cicilan pertama', $pemilik);
        });
    }

    private function buatBarang(Mitra $mitra, string $nama, int $jumlahTitip, int $retur, float $harga, string $tanggal): BarangTitipan
    {
        return BarangTitipan::create([
            'mitra_id'      => $mitra->id,
            'kode_titipan'  => sprintf('TTP-%03d', ++$this->noTitipan),
            'nama_barang'   => $nama,
            'harga_satuan'  => $harga,
            'tarif_komisi'  => $mitra->tarif_komisi_default,
            'jumlah_titip'  => $jumlahTitip,
            'stok_tersedia' => $jumlahTitip - $retur,
            'jumlah_retur'  => $retur,
            'tanggal_titip' => $tanggal,
            'status'        => BarangTitipan::STATUS_AKTIF,
        ]);
    }

    private function buatPeriode(Mitra $mitra, string $mulai, string $selesai): PeriodePerhitungan
    {
        return PeriodePerhitungan::create([
            'mitra_id'        => $mitra->id,
            'kode_periode'    => sprintf('PRD-%s-%s', $mitra->kode_mitra, Carbon::parse($mulai)->format('Ym')),
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'total_terjual'   => 0,
            'penjualan_kotor' => 0,
            'komisi_mitra'    => 0,
            'hak_pemilik'     => 0,
            'total_terbayar'  => 0,
            'status'          => PeriodePerhitungan::STATUS_DRAF,
        ]);
    }

    private function catatPenjualan(BarangTitipan $barang, int $jumlah, string $tanggal, Pengguna $pencatat, ?PeriodePerhitungan $periode = null, ?string $catatan = null): TransaksiPenjualan
    {
        $transaksi = TransaksiPenjualan::create([
            'barang_titipan_id'      => $barang->id,
            'periode_perhitungan_id' => $periode?->id,
            'dicatat_oleh'           => $pencatat->id,
            'jumlah_terjual'         => $jumlah,
            'harga_satuan'           => $barang->harga_satuan,
            'tarif_komisi_snapshot'  => $barang->tarif_komisi,
            'subtotal'               => $jumlah * (float) $barang->harga_satuan,
            'tanggal_transaksi'      => $tanggal,
            'catatan'                => $catatan,
        ]);

        $barang->decrement('stok_tersedia', $jumlah);

        return $transaksi;
    }

    /** Menghitung ulang total periode dari transaksi yang terkait. */
    private function rekap(PeriodePerhitungan $periode, string $status, ?string $difinalkanPada = null): void
    {
        $transaksi = $periode->transaksiPenjualan()->get();

        $kotor  = (float) $transaksi->sum('subtotal');
        $komisi = round((float) $transaksi->sum(fn ($t) => $t->komisi), 2);

        $periode->update([
            'total_terjual'   => $transaksi->sum('jumlah_terjual'),
            'penjualan_kotor' => $kotor,
            'komisi_mitra'    => $komisi,
            'hak_pemilik'     => round($kotor - $komisi, 2),
            'status'          => $status,
            'difinalkan_pada' => $difinalkanPada ? Carbon::parse($difinalkanPada) : null,
        ]);
        $periode->refresh();
    }

    private function bayar(PeriodePerhitungan $periode, float $jumlah, string $tanggal, string $metode, string $catatan, Pengguna $pencatat): void
    {
        Pembayaran::create([
            'periode_perhitungan_id' => $periode->id,
            'dicatat_oleh'           => $pencatat->id,
            'kode_pembayaran'        => sprintf('BYR-%03d', ++$this->noBayar),
            'jumlah_bayar'           => $jumlah,
            'tanggal_bayar'          => $tanggal,
            'metode_bayar'           => $metode,
            'catatan'                => $catatan,
        ]);

        $periode->increment('total_terbayar', $jumlah);
        $periode->refresh();
    }
}