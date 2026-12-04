<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Mou;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PengajuanAlurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['super_admin', 'admin', 'keuangan', 'instansi'] as $r) {
            Role::findOrCreate($r, 'web');
        }
        Storage::fake('local');
        config(['pengajuan.disk' => 'local']);
    }

    private function akun(string $role, ?Instansi $instansi = null): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        if ($instansi) {
            Pegawai::create(['user_id' => $user->id, 'instansi_id' => $instansi->id]);
        }

        return $user;
    }

    private function instansiDenganMou(string $nama = 'Universitas A'): Instansi
    {
        $i = Instansi::create(['nama' => $nama]);
        Mou::create([
            'instansi_id' => $i->id, 'nomor' => 'MOU/1',
            'tgl_mulai' => today()->subMonth(), 'tgl_berakhir' => today()->addYear(),
        ]);

        return $i;
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf');
    }

    public function test_alur_lengkap_dari_draft_sampai_pembayaran_direkonsiliasi(): void
    {
        $instansi = $this->instansiDenganMou();
        $pemohon = $this->akun('instansi', $instansi);
        $admin = $this->akun('admin');
        $super = $this->akun('super_admin');
        $keuangan = $this->akun('keuangan');

        // 1. Instansi membuat draft
        Sanctum::actingAs($pemohon);
        $id = $this->postJson('/api/v1/pengajuan', [
            'jenis' => 'magang', 'judul' => 'Magang Keperawatan',
            'tgl_mulai' => now()->addDays(10)->toDateString(),
            'tgl_selesai' => now()->addDays(40)->toDateString(),
        ])->assertCreated()->assertJsonPath('data.status.value', 'draft')->json('data.id');

        // Submit sebelum lengkap → 422
        $this->postJson("/api/v1/pengajuan/$id/submit")->assertStatus(422);

        // 2. Lengkapi dokumen & peserta
        foreach (['surat_permohonan', 'proposal', 'bukti_mou', 'akreditasi'] as $jenis) {
            $this->post("/api/v1/pengajuan/$id/dokumen", ['jenis' => $jenis, 'file' => $this->pdf()], ['Accept' => 'application/json'])
                ->assertCreated();
        }
        $this->postJson("/api/v1/pengajuan/$id/peserta", ['nama' => 'Budi', 'nim' => '2024001'])->assertCreated();

        // 3. Submit
        $this->postJson("/api/v1/pengajuan/$id/submit")->assertOk()->assertJsonPath('data.status.value', 'diajukan');

        // Instansi tidak boleh verifikasi / memutuskan sendiri
        $this->postJson("/api/v1/pengajuan/$id/verifikasi", ['hasil' => 'lengkap'])->assertForbidden();

        // 4. Admin minta revisi, instansi memperbaiki
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/pengajuan/$id/verifikasi", ['hasil' => 'perlu_revisi'])->assertStatus(422); // catatan wajib
        $this->postJson("/api/v1/pengajuan/$id/verifikasi", [
            'hasil' => 'perlu_revisi', 'catatan' => 'Proposal kurang jelas', 'batas_revisi' => now()->addDays(3)->toDateString(),
        ])->assertOk()->assertJsonPath('data.status.value', 'perlu_revisi');

        Sanctum::actingAs($pemohon);
        $this->post("/api/v1/pengajuan/$id/dokumen", ['jenis' => 'proposal', 'file' => $this->pdf()], ['Accept' => 'application/json'])->assertCreated();
        $this->postJson("/api/v1/pengajuan/$id/revisi")->assertOk()
            ->assertJsonPath('data.status.value', 'diajukan')->assertJsonPath('data.versi', 2);

        // 5. Admin lengkap → Super Admin setuju
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/pengajuan/$id/verifikasi", ['hasil' => 'lengkap'])
            ->assertOk()->assertJsonPath('data.status.value', 'menunggu_persetujuan');

        Sanctum::actingAs($super);
        $this->postJson("/api/v1/pengajuan/$id/keputusan", ['keputusan' => 'setuju'])
            ->assertOk()->assertJsonPath('data.status.value', 'disetujui');

        // 6. Tagihan → bukti bayar → verifikasi → rekonsiliasi
        Sanctum::actingAs($admin);
        $tagihanId = $this->postJson("/api/v1/pengajuan/$id/tagihan", [
            'nominal' => 1500000, 'rekening_tujuan' => 'BANK X 123456',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($pemohon);
        $bayarId = $this->post("/api/v1/tagihan/$tagihanId/bukti-bayar", [
            'nominal' => 1500000, 'tgl_transfer' => today()->toDateString(), 'bukti' => $this->pdf(),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/pembayaran/$bayarId/verifikasi", ['hasil' => 'valid'])
            ->assertOk()->assertJsonPath('data.status', 'valid');

        Sanctum::actingAs($pemohon);
        $this->getJson("/api/v1/pengajuan/$id")->assertOk()->assertJsonPath('data.pembayaran_valid', true);

        Sanctum::actingAs($keuangan);
        $this->postJson("/api/v1/pembayaran/$bayarId/rekonsiliasi", ['catatan' => 'Dana masuk'])->assertOk();

        // Riwayat tercatat
        $this->getJson("/api/v1/pengajuan/$id/riwayat")->assertOk()->assertJsonCount(6, 'data');
    }

    public function test_instansi_lain_tidak_boleh_melihat_pengajuan(): void
    {
        $a = $this->instansiDenganMou('Univ A');
        $b = $this->instansiDenganMou('Univ B');

        Sanctum::actingAs($this->akun('instansi', $a));
        $id = $this->postJson('/api/v1/pengajuan', [
            'jenis' => 'magang', 'judul' => 'X',
            'tgl_mulai' => now()->addDays(5)->toDateString(), 'tgl_selesai' => now()->addDays(20)->toDateString(),
        ])->json('data.id');

        Sanctum::actingAs($this->akun('instansi', $b));
        $this->getJson("/api/v1/pengajuan/$id")->assertForbidden();
        $this->getJson('/api/v1/pengajuan')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_adendum_ubah_waktu_diterapkan_setelah_disetujui(): void
    {
        $instansi = $this->instansiDenganMou();
        $pemohon = $this->akun('instansi', $instansi);
        $admin = $this->akun('admin');
        $super = $this->akun('super_admin');

        Sanctum::actingAs($pemohon);
        $id = $this->postJson('/api/v1/pengajuan', [
            'jenis' => 'magang', 'judul' => 'Y',
            'tgl_mulai' => now()->addDays(10)->toDateString(), 'tgl_selesai' => now()->addDays(40)->toDateString(),
        ])->json('data.id');
        foreach (['surat_permohonan', 'proposal', 'bukti_mou', 'akreditasi'] as $j) {
            $this->post("/api/v1/pengajuan/$id/dokumen", ['jenis' => $j, 'file' => $this->pdf()], ['Accept' => 'application/json']);
        }
        $this->postJson("/api/v1/pengajuan/$id/peserta", ['nama' => 'Sari', 'nim' => '1']);
        $this->postJson("/api/v1/pengajuan/$id/submit")->assertOk();

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/pengajuan/$id/verifikasi", ['hasil' => 'lengkap']);
        Sanctum::actingAs($super);
        $this->postJson("/api/v1/pengajuan/$id/keputusan", ['keputusan' => 'setuju']);

        Sanctum::actingAs($pemohon);
        $baru = now()->addDays(15)->toDateString();
        $adendumId = $this->post("/api/v1/pengajuan/$id/adendum", [
            'jenis_perubahan' => 'ubah_waktu', 'keterangan' => 'Mundur jadwal',
            'tgl_mulai_baru' => $baru, 'tgl_selesai_baru' => now()->addDays(50)->toDateString(),
            'surat' => $this->pdf(),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/adendum/$adendumId/verifikasi", ['hasil' => 'lengkap'])->assertOk();
        Sanctum::actingAs($super);
        $this->postJson("/api/v1/adendum/$adendumId/keputusan", ['keputusan' => 'setuju'])->assertOk();

        $this->getJson("/api/v1/pengajuan/$id")
            ->assertJsonPath('data.tgl_mulai', $baru)
            ->assertJsonPath('data.versi', 2);
    }
}
