<?php

namespace Tests\Feature;

use App\Enums\StatusLaporan;
use App\Models\Fasilitas;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FasilitasSeeder::class]);
    }

    public function test_hanya_admin_yang_dapat_mengakses_halaman_dan_aksi_modul_4(): void
    {
        $pelapor = User::where('email', 'nadia@uho.ac.id')->firstOrFail();
        $teknisi = User::where('email', 'andi@uho.ac.id')->firstOrFail();
        $fasilitas = Fasilitas::firstOrFail();

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.fasilitas.index'))->assertRedirect(route('login'));

        foreach ([$pelapor, $teknisi] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.users.store'), [])->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.users.edit', $pelapor))->assertForbidden();
            $this->actingAs($nonAdmin)->put(route('admin.users.update', $pelapor), [])->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('admin.users.toggle-aktif', $pelapor))->assertForbidden();

            $this->actingAs($nonAdmin)->get(route('admin.fasilitas.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.fasilitas.store'), [])->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.fasilitas.edit', $fasilitas))->assertForbidden();
            $this->actingAs($nonAdmin)->put(route('admin.fasilitas.update', $fasilitas), [])->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('admin.fasilitas.destroy', $fasilitas))->assertForbidden();
        }
    }

    public function test_filter_peran_dan_status_serta_pencarian_pada_kelola_pengguna(): void
    {
        $admin = User::where('email', 'admin.fmipa@uho.ac.id')->firstOrFail();

        User::factory()->create([
            'name' => 'Teknisi Nonaktif',
            'email' => 'teknisi.off@uho.ac.id',
            'role' => 'teknisi',
            'aktif' => false,
        ]);

        // Filter peran teknisi
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'teknisi']))
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Teknisi Nonaktif')
            ->assertDontSee('Nadia Putri');

        // Filter status nonaktif
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Teknisi Nonaktif')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Nadia Putri');

        // Kombinasi filter peran + status + cari
        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'role' => 'teknisi',
                'status' => 'aktif',
                'cari' => 'siti',
            ]))
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Teknisi Nonaktif');
    }

    public function test_tambah_dan_ubah_pengguna_serta_toggle_aktif_dan_proteksi_akun_sendiri(): void
    {
        $admin = User::where('email', 'admin.fmipa@uho.ac.id')->firstOrFail();

        // Tambah pengguna baru
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Dewi Lestari',
                'email' => 'dewi@uho.ac.id',
                'role' => 'pelapor',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('sukses');

        $dewi = User::where('email', 'dewi@uho.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $dewi->password));
        $this->assertTrue($dewi->aktif);

        // Edit pengguna tanpa mengganti password dan mempertahankan email sendiri
        $hashLama = $dewi->password;
        $this->actingAs($admin)
            ->put(route('admin.users.update', $dewi), [
                'name' => 'Dewi Lestari, S.Si',
                'email' => 'dewi@uho.ac.id',
                'role' => 'teknisi',
                'password' => '',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('sukses');

        $dewi->refresh();
        $this->assertSame('Dewi Lestari, S.Si', $dewi->name);
        $this->assertSame('teknisi', $dewi->role);
        $this->assertSame($hashLama, $dewi->password);

        // Toggle nonaktifkan pengguna lain
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-aktif', $dewi))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('sukses');

        $dewi->refresh();
        $this->assertFalse($dewi->aktif);

        // Toggle aktifkan kembali pengguna lain
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-aktif', $dewi))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('sukses');

        $dewi->refresh();
        $this->assertTrue($dewi->aktif);

        // Proteksi: admin tidak boleh menonaktifkan akunnya sendiri
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-aktif', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('galat');

        $admin->refresh();
        $this->assertTrue($admin->aktif);
    }

    public function test_filter_gedung_jumlah_laporan_tambah_ubah_dan_hapus_aman_fasilitas(): void
    {
        $admin = User::where('email', 'admin.fmipa@uho.ac.id')->firstOrFail();
        $pelapor = User::where('email', 'nadia@uho.ac.id')->firstOrFail();

        $fasLabTerpadu = Fasilitas::create([
            'nama' => 'Mikroskop Digital',
            'gedung' => 'Gedung Lab Terpadu FMIPA',
            'ruang' => 'Lab. Biologi Molekuler',
            'keterangan' => 'Perangkat praktikum biologi',
        ]);

        // Buat laporan pada fasilitas pertama agar memiliki jumlah laporan > 0
        $fasDenganLaporan = Fasilitas::firstOrFail();
        Laporan::create([
            'pelapor_id' => $pelapor->id,
            'fasilitas_id' => $fasDenganLaporan->id,
            'judul' => 'AC bocor',
            'deskripsi' => 'Air menetes dari unit indoor AC.',
            'foto' => 'laporan-foto/test.png',
            'tanggal' => '2026-11-28',
            'status' => StatusLaporan::MenungguVerifikasi->value,
        ]);

        // Filter gedung + cek informasi jumlah laporan tampil
        $this->actingAs($admin)
            ->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('1 laporan');

        $this->actingAs($admin)
            ->get(route('admin.fasilitas.index', ['gedung' => 'Gedung Lab Terpadu FMIPA']))
            ->assertOk()
            ->assertSee('Mikroskop Digital')
            ->assertDontSee('F-001')
            ->assertDontSee('Lab. Kimia Dasar');

        // Tambah fasilitas baru via controller
        $this->actingAs($admin)
            ->post(route('admin.fasilitas.store'), [
                'nama' => 'Proyektor Laser',
                'lokasi' => 'Aula FMIPA',
                'gedung' => 'Gedung Aula FMIPA',
                'keterangan' => 'Untuk seminar fakultas',
            ])
            ->assertRedirect(route('admin.fasilitas.index'))
            ->assertSessionHas('sukses');

        $fasBaru = Fasilitas::where('ruang', 'Aula FMIPA')->firstOrFail();
        $kodeAwal = $fasBaru->kode;

        // Ubah fasilitas dan pastikan kode tetap terjaga
        $this->actingAs($admin)
            ->put(route('admin.fasilitas.update', $fasBaru), [
                'nama' => 'Proyektor Laser 4K',
                'lokasi' => 'Aula Utama FMIPA',
                'gedung' => 'Gedung Aula FMIPA',
                'keterangan' => 'Diperbarui admin',
            ])
            ->assertRedirect(route('admin.fasilitas.index'))
            ->assertSessionHas('sukses');

        $fasBaru->refresh();
        $this->assertSame($kodeAwal, $fasBaru->kode);
        $this->assertSame('Proyektor Laser 4K', $fasBaru->nama);

        // Hapus fasilitas yang sudah memiliki laporan -> ditolak dengan galat dan data tetap ada
        $this->actingAs($admin)
            ->delete(route('admin.fasilitas.destroy', $fasDenganLaporan))
            ->assertRedirect(route('admin.fasilitas.index'))
            ->assertSessionHas('galat');

        $this->assertDatabaseHas('fasilitas', ['id' => $fasDenganLaporan->id]);

        // Hapus fasilitas tanpa laporan -> berhasil terhapus
        $this->actingAs($admin)
            ->delete(route('admin.fasilitas.destroy', $fasLabTerpadu))
            ->assertRedirect(route('admin.fasilitas.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('fasilitas', ['id' => $fasLabTerpadu->id]);
    }
}
