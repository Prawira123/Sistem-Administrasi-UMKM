<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\HppPeriode;
use App\Models\KartuStok;
use App\Models\KategoriPengeluaran;
use App\Models\StokOpname;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BarangMasukService;
use App\Services\PenjualanService;
use App\Services\StokOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Mode sederhana: semua flag di config/fitur.php false (default).
 * Test lama untuk fitur yang disembunyikan menyalakan flag-nya sendiri di setUp().
 */
class FiturTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        config(['fitur' => array_map(fn () => false, config('fitur'))]);

        $this->travelTo(Carbon::create(2026, 11, 24, 15, 0));
        $this->admin = User::factory()->administrator()->create();
        $this->kasir = User::factory()->kasir()->create();
    }

    public function test_route_tersembunyi_mengembalikan_404_saat_flag_false(): void
    {
        Barang::factory()->stok(3, 1000)->create();
        $opname = app(StokOpnameService::class)->buatDraft($this->admin);
        $this->actingAs($this->admin);

        foreach ([
            route('validasi-kas.index'), route('validasi-kas.create'),
            route('ai.riwayat'),
            route('kategori-pengeluaran.index'), route('kategori-pengeluaran.create'),
            route('hpp.index'),
            route('stok-opname.edit', $opname),
        ] as $url) {
            $this->get($url)->assertNotFound();
        }

        foreach ([
            route('validasi-kas.store'), route('hpp.hitung'), route('kategori-pengeluaran.store'),
            route('stok-opname.ajukan', $opname), route('stok-opname.setujui', $opname), route('stok-opname.tolak', $opname),
            route('notifikasi-stok.baca-semua'),
        ] as $url) {
            $this->post($url)->assertNotFound();
        }
        $this->put(route('stok-opname.update', $opname))->assertNotFound();

        // Route tetap terdaftar: menyalakan flag membuat halaman kembali bisa dibuka.
        config(['fitur.validasi_kas' => true, 'fitur.ai_riwayat' => true, 'fitur.hpp_manual' => true]);
        $this->get(route('validasi-kas.index'))->assertOk();
        $this->get(route('ai.riwayat'))->assertOk();
        $this->get(route('hpp.index'))->assertOk();
    }

    public function test_menu_disembunyikan_dan_dashboard_admin_empat_kartu(): void
    {
        $barang = Barang::factory()->stok(1, 3000)->create(['stok_minimum' => 5, 'harga_jual' => 5000]);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
            ->assertDontSee(route('validasi-kas.index'), false)
            ->assertDontSee(route('hpp.index'), false)
            ->assertDontSee(route('ai.riwayat'), false)
            ->assertDontSee(route('kategori-pengeluaran.index'), false)
            ->assertSeeInOrder(['Penjualan hari ini', 'Laba bulan ini', 'Saldo kas', 'Barang hampir habis'])
            ->assertDontSee('Barang aktif')
            // Header: cukup badge jumlah barang stok menipis, tanpa daftar notifikasi.
            ->assertSee('data-jumlah-stok-menipis', false)
            ->assertDontSee('Tandai semua dibaca');

        $this->get(route('ai.index'))->assertOk()->assertDontSee(route('ai.riwayat'), false);
        $this->get(route('pengeluaran.create'))->assertOk()->assertSee('+ Kategori baru');

        // Kartu stok tidak ada di menu, tetapi tetap bisa dibuka dari tombol di daftar stok.
        $this->get(route('stok.index'))->assertOk()->assertSee(route('stok.kartu', $barang), false);
        $this->get(route('stok.kartu', $barang))->assertOk();
    }

    public function test_stok_opname_satu_langkah_langsung_final(): void
    {
        $teh = Barang::factory()->stok(10, 3000)->create(['nama_barang' => 'Teh Botol', 'stok_minimum' => 2]);
        $kopi = Barang::factory()->stok(5, 2000)->create(['nama_barang' => 'Kopi Sachet', 'stok_minimum' => 2]);

        // Kasir tidak bisa menyesuaikan stok tanpa persetujuan.
        $this->actingAs($this->kasir)->get(route('stok-opname.create'))->assertForbidden();
        $this->post(route('stok-opname.store'), ['hitung' => [$teh->id_barang => ['stok_fisik' => 8]]])->assertForbidden();

        $this->actingAs($this->admin)->get(route('stok-opname.create'))->assertOk()
            ->assertSee('Teh Botol')->assertSee('Simpan Stok Opname');

        // Selisih tanpa keterangan ditolak.
        $this->post(route('stok-opname.store'), ['hitung' => [$teh->id_barang => ['stok_fisik' => 8]]])
            ->assertSessionHasErrors("hitung.{$teh->id_barang}.keterangan");
        $this->assertSame(0, StokOpname::count());

        $this->post(route('stok-opname.store'), ['hitung' => [
            $teh->id_barang => ['stok_fisik' => 8, 'keterangan' => 'Rusak'],
            $kopi->id_barang => ['stok_fisik' => 5],
        ]])->assertSessionHasNoErrors()->assertRedirect();

        $opname = StokOpname::sole();
        $this->assertSame('final', $opname->status);
        $this->assertSame($this->admin->id_user, $opname->disetujui_oleh);
        $this->assertSame(8, $teh->fresh()->stok);
        $this->assertSame(5, $kopi->fresh()->stok);
        $this->assertSame(2, KartuStok::where('id_stok_opname', $opname->id_stok_opname)
            ->where('id_barang', $teh->id_barang)->where('jenis_mutasi', 'penyesuaian')->value('jumlah_keluar'));

        // Tanpa tombol alur bertahap (Input Hitungan/Ajukan/Setujui).
        $this->get(route('stok-opname.index'))->assertOk()->assertDontSee(route('stok-opname.edit', $opname), false);
        $this->get(route('stok-opname.show', $opname))->assertOk()->assertDontSee(route('stok-opname.ajukan', $opname), false);
        $this->actingAs($this->kasir)->get(route('stok-opname.index'))->assertOk()->assertDontSee(route('stok-opname.create'), false);
    }

    public function test_tambah_cepat_kategori_pengeluaran(): void
    {
        $this->actingAs($this->admin)->postJson(route('kategori-pengeluaran.cepat'), ['nama_kategori' => 'Kebersihan'])
            ->assertCreated()->assertJson(['nama' => 'Kebersihan']);
        $this->assertTrue(KategoriPengeluaran::where('nama_kategori', 'Kebersihan')->exists());

        $this->postJson(route('kategori-pengeluaran.cepat'), ['nama_kategori' => 'Kebersihan'])
            ->assertUnprocessable()->assertJsonValidationErrors('nama_kategori');

        $this->actingAs($this->kasir)->postJson(route('kategori-pengeluaran.cepat'), ['nama_kategori' => 'Lain'])->assertForbidden();
    }

    public function test_laba_rugi_menghitung_hpp_otomatis_bila_belum_dihitung(): void
    {
        $barang = Barang::factory()->create(['harga_jual' => 5000, 'stok_minimum' => 2]);
        app(BarangMasukService::class)->simpan(['id_supplier' => Supplier::factory()->create()->id_supplier, 'tanggal_masuk' => '2026-11-05',
            'items' => [['id_barang' => $barang->id_barang, 'jumlah' => 10, 'harga_beli' => '3000']]], $this->admin);
        app(PenjualanService::class)->simpan([['id_barang' => $barang->id_barang, 'jumlah' => 4]], 'tunai', '20000', $this->kasir);
        $this->assertSame(0, HppPeriode::count());

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi', ['bulan' => '2026-11']))->assertOk()
            ->assertDontSee('HPP periodik bulan ini belum dihitung')
            ->assertSee('Rp20.000')->assertSee('Rp12.000')->assertSee('Rp8.000');     // pendapatan, HPP 4 × 3.000, laba kotor
        $this->assertSame(1, HppPeriode::count());

        // Mutasi baru setelah HPP dihitung: dihitung ulang otomatis saat laporan dibuka lagi.
        $this->travelTo(now()->addMinute());
        app(PenjualanService::class)->simpan([['id_barang' => $barang->id_barang, 'jumlah' => 1]], 'tunai', '5000', $this->kasir);
        $this->get(route('laporan.laba-rugi', ['bulan' => '2026-11']))->assertOk()
            ->assertSee('Rp25.000')->assertSee('Rp15.000')->assertDontSee('Hitung ulang HPP');
    }
}
