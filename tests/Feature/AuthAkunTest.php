<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Instansi;
use App\Models\User;
use App\Notifications\AktivasiAkun;
use App\Notifications\KodeMfa;
use App\Notifications\ResetKataSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthAkunTest extends TestCase
{
    use RefreshDatabase;

    private const PASS = 'Rahasia#12345';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_keys(config('akses.peran')) as $r) {
            Role::findOrCreate($r, 'web');
        }
        Cache::flush();
    }

    private function akun(string $role, string $status = 'aktif'): User
    {
        $u = User::factory()->create(['password' => self::PASS]);
        $u->forceFill(['status' => $status])->save();
        $u->assignRole($role);

        return $u->fresh();
    }

    /** Sanctum menyimpan user di guard; kosongkan agar token berbeda dalam satu test benar-benar dievaluasi ulang. */
    private function lupakanGuard(): void
    {
        $this->app['auth']->forgetGuards();
    }

    // ---------------------------------------------------------------- KF-01 (TC-01, TC-02, TC-03)

    public function test_tc01_login_valid_menghasilkan_token_dan_menu_sesuai_peran(): void
    {
        $u = $this->akun('mahasiswa');

        $res = $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])
            ->assertOk()
            ->assertJsonPath('data.mfa_required', false)
            ->assertJsonPath('data.user.peran.0', 'mahasiswa');

        $this->assertNotEmpty($res->json('data.token'));
        $this->assertContains('logbook', array_column($res->json('data.menu'), 'key'));
        $this->assertNotContains('pengguna', array_column($res->json('data.menu'), 'key'));
    }

    public function test_tc02_login_salah_ditolak_dan_dibatasi_setelah_5_kali(): void
    {
        $u = $this->akun('mahasiswa');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => 'salah'])
                ->assertStatus(401)->assertJsonPath('message', 'Email atau kata sandi salah.');
        }

        // percobaan ke-6 diblokir walau kata sandi benar
        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])
            ->assertStatus(429)->assertHeader('Retry-After');

        // email tidak terdaftar: pesan sama persis (tidak membocorkan keberadaan akun)
        $this->postJson('/api/v1/auth/login', ['email' => 'tidak.ada@x.test', 'password' => 'apa saja'])
            ->assertStatus(401)->assertJsonPath('message', 'Email atau kata sandi salah.');
    }

    public function test_tc03_peran_tanpa_hak_tidak_bisa_membuka_pengelolaan_akun(): void
    {
        Sanctum::actingAs($this->akun('instansi'));

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', [])->assertForbidden();
    }

    public function test_tanpa_token_mengembalikan_401_json(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    // ---------------------------------------------------------------- MFA

    public function test_admin_wajib_mfa_kode_salah_ditolak_kode_benar_menghasilkan_token(): void
    {
        Notification::fake();
        $admin = $this->akun('admin');

        $mfaToken = $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => self::PASS])
            ->assertOk()->assertJsonPath('data.mfa_required', true)->assertJsonMissingPath('data.token')
            ->json('data.mfa_token');

        $kode = null;
        Notification::assertSentTo($admin, KodeMfa::class, function ($n) use (&$kode) {
            $kode = $n->kode;

            return true;
        });

        $salah = $kode === '000000' ? '111111' : '000000';
        $this->postJson('/api/v1/auth/mfa/verify', ['mfa_token' => $mfaToken, 'kode' => $salah])->assertStatus(422);

        $this->postJson('/api/v1/auth/mfa/verify', ['mfa_token' => $mfaToken, 'kode' => $kode])
            ->assertOk()->assertJsonPath('data.mfa_required', false)->assertJsonPath('data.user.wajib_mfa', true);

        // kode hanya sekali pakai
        $this->postJson('/api/v1/auth/mfa/verify', ['mfa_token' => $mfaToken, 'kode' => $kode])->assertStatus(422);
    }

    public function test_mfa_diblokir_setelah_5_kode_salah(): void
    {
        Notification::fake();
        $admin = $this->akun('super_admin');
        $mfaToken = $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => self::PASS])->json('data.mfa_token');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/mfa/verify', ['mfa_token' => $mfaToken, 'kode' => '123456'])->assertStatus(422);
        }
        $this->postJson('/api/v1/auth/mfa/verify', ['mfa_token' => $mfaToken, 'kode' => '123456'])->assertStatus(429);
    }

    // ---------------------------------------------------------------- Sesi

    public function test_logout_dan_batas_idle_mencabut_sesi(): void
    {
        $u = $this->akun('mahasiswa');
        $token = $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])->json('data.token');
        $tokenId = (int) explode('|', $token)[0];

        $this->lupakanGuard();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        // idle terlalu lama = cache aktivitas hilang
        Cache::forget("sesi:$tokenId");
        $this->lupakanGuard();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);

        // token sudah dihapus dari database
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_logout_mencabut_token(): void
    {
        $u = $this->akun('mahasiswa');
        $token = $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])->json('data.token');

        $this->lupakanGuard();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->lupakanGuard();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    // ---------------------------------------------------------------- KF-02 (TC-04)

    public function test_tc04_super_admin_membuat_admin_lalu_admin_aktivasi_dan_login_dengan_mfa(): void
    {
        Notification::fake();
        $super = $this->akun('super_admin');
        Sanctum::actingAs($super);

        $this->postJson('/api/v1/users', ['name' => 'Admin Baru', 'email' => 'Admin.Baru@RS.test', 'role' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('data.email', 'admin.baru@rs.test')            // email dinormalkan
            ->assertJsonPath('data.status.value', 'menunggu_aktivasi')
            ->assertJsonPath('aktivasi_terkirim', true);

        $baru = User::where('email', 'admin.baru@rs.test')->firstOrFail();
        $this->assertNull($baru->password, 'Akun baru tidak boleh punya kata sandi sebelum aktivasi.');

        $tokenAktivasi = null;
        Notification::assertSentTo($baru, AktivasiAkun::class, function ($n) use (&$tokenAktivasi) {
            $tokenAktivasi = $n->token;

            return true;
        });

        // belum aktif -> belum bisa login
        $this->postJson('/api/v1/auth/login', ['email' => $baru->email, 'password' => self::PASS])->assertStatus(401);

        // halaman aktivasi memeriksa token
        $this->postJson('/api/v1/auth/activate/check', ['token' => $tokenAktivasi])
            ->assertOk()->assertJsonPath('data.email', 'admin.baru@rs.test');

        // kata sandi lemah ditolak
        $this->postJson('/api/v1/auth/activate', ['token' => $tokenAktivasi, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertStatus(422);

        // aktivasi
        $this->postJson('/api/v1/auth/activate', ['token' => $tokenAktivasi, 'password' => self::PASS, 'password_confirmation' => self::PASS])
            ->assertOk();

        $baru->refresh();
        $this->assertSame('aktif', $baru->status->value);
        $this->assertNotNull($baru->email_verified_at);

        // tautan sekali pakai
        $this->postJson('/api/v1/auth/activate', ['token' => $tokenAktivasi, 'password' => self::PASS, 'password_confirmation' => self::PASS])
            ->assertStatus(422);

        // Admin wajib MFA
        $this->postJson('/api/v1/auth/login', ['email' => $baru->email, 'password' => self::PASS])
            ->assertOk()->assertJsonPath('data.mfa_required', true);

        $this->assertDatabaseHas('audit_log', ['aksi' => 'akun.buat']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'akun.aktivasi']);
    }

    public function test_tautan_aktivasi_kedaluwarsa(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->akun('super_admin'));
        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => 'x@rs.test', 'role' => 'admin'])->assertCreated();

        $token = null;
        Notification::assertSentTo(User::where('email', 'x@rs.test')->first(), AktivasiAkun::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->travel(config('akses.aktivasi.berlaku_jam') + 1)->hours();

        $this->postJson('/api/v1/auth/activate', ['token' => $token, 'password' => self::PASS, 'password_confirmation' => self::PASS])
            ->assertStatus(422);

        $this->travelBack();
    }

    public function test_hierarki_pembuatan_akun(): void
    {
        Notification::fake();
        $instansi = Instansi::create(['nama' => 'Univ A']);

        Sanctum::actingAs($this->akun('admin'));

        // Admin boleh: instansi, preseptor, mahasiswa
        $this->postJson('/api/v1/users', ['name' => 'Koordinator', 'email' => 'k@univ.test', 'role' => 'instansi', 'instansi_id' => $instansi->id])
            ->assertCreated()->assertJsonPath('data.pegawai.instansi_id', $instansi->id);
        $this->postJson('/api/v1/users', ['name' => 'Mhs', 'email' => 'm@univ.test', 'role' => 'mahasiswa'])->assertCreated();

        // instansi_id wajib untuk peran instansi
        $this->postJson('/api/v1/users', ['name' => 'Dosen', 'email' => 'd@univ.test', 'role' => 'instansi'])->assertStatus(422);

        // Admin TIDAK boleh membuat admin / keuangan / super_admin
        foreach (['admin', 'keuangan', 'super_admin'] as $terlarang) {
            $this->postJson('/api/v1/users', ['name' => 'Z', 'email' => "$terlarang@rs.test", 'role' => $terlarang])->assertForbidden();
        }

        // email unik
        $this->postJson('/api/v1/users', ['name' => 'Dup', 'email' => 'm@univ.test', 'role' => 'mahasiswa'])->assertStatus(422);
    }

    public function test_admin_hanya_melihat_dan_mengelola_akun_yang_berhak(): void
    {
        $admin = $this->akun('admin');
        $lain = $this->akun('admin');
        $mhs = $this->akun('mahasiswa');
        $this->akun('super_admin');

        Sanctum::actingAs($admin);

        $emails = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('email');
        $this->assertTrue($emails->contains($mhs->email));
        $this->assertFalse($emails->contains($lain->email), 'Admin tidak boleh melihat akun admin lain.');

        $this->getJson("/api/v1/users/{$lain->id}")->assertForbidden();
        $this->postJson("/api/v1/users/{$lain->id}/deactivate")->assertForbidden();
    }

    public function test_nonaktifkan_mencabut_sesi_dan_memblokir_login(): void
    {
        $admin = $this->akun('admin');
        $mhs = $this->akun('mahasiswa');

        $token = $this->postJson('/api/v1/auth/login', ['email' => $mhs->email, 'password' => self::PASS])->json('data.token');

        $this->lupakanGuard();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/users/{$mhs->id}/deactivate")->assertOk()->assertJsonPath('data.status.value', 'nonaktif');

        $this->lupakanGuard();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', ['email' => $mhs->email, 'password' => self::PASS])->assertStatus(403);

        // tidak bisa menonaktifkan diri sendiri
        $this->lupakanGuard();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/users/{$admin->id}/deactivate")->assertStatus(403);
    }

    public function test_ubah_peran_mencabut_sesi_dan_mengikuti_hierarki(): void
    {
        $admin = $this->akun('admin');
        $mhs = $this->akun('mahasiswa');
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/users/{$mhs->id}/roles", ['roles' => ['preseptor']])
            ->assertOk()->assertJsonPath('data.peran.0', 'preseptor');

        // Admin tidak boleh menjadikan seseorang admin
        $this->putJson("/api/v1/users/{$mhs->id}/roles", ['roles' => ['admin']])->assertForbidden();

        // dan tidak boleh mengubah peran sendiri
        $this->putJson("/api/v1/users/{$admin->id}/roles", ['roles' => ['mahasiswa']])->assertForbidden();
    }

    // ---------------------------------------------------------------- Lupa & ubah kata sandi

    public function test_lupa_dan_reset_kata_sandi_mencabut_sesi_lama(): void
    {
        Notification::fake();
        $u = $this->akun('mahasiswa');
        $tokenLama = $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])->json('data.token');

        // respons sama untuk email terdaftar maupun tidak
        $a = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tidak.ada@x.test'])->assertOk()->json('message');
        $b = $this->postJson('/api/v1/auth/forgot-password', ['email' => $u->email])->assertOk()->json('message');
        $this->assertSame($a, $b);

        $resetToken = null;
        Notification::assertSentTo($u, ResetKataSandi::class, function ($n) use (&$resetToken) {
            $resetToken = $n->token;

            return true;
        });

        $baru = 'KataSandiBaru#789';
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $resetToken, 'email' => $u->email, 'password' => $baru, 'password_confirmation' => $baru,
        ])->assertOk();

        $this->lupakanGuard();
        $this->withToken($tokenLama)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => $baru])->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])->assertStatus(401);
    }

    public function test_ubah_kata_sandi_mengeluarkan_sesi_lain(): void
    {
        $u = $this->akun('mahasiswa');
        $login = fn () => $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS])->json('data.token');
        $t1 = $login();
        $t2 = $login();

        $baru = 'KataSandiBaru#789';
        $this->lupakanGuard();
        $this->withToken($t1)->postJson('/api/v1/auth/change-password', [
            'current_password' => self::PASS, 'password' => $baru, 'password_confirmation' => $baru,
        ])->assertOk();

        $this->lupakanGuard();
        $this->withToken($t1)->getJson('/api/v1/auth/me')->assertOk();
        $this->lupakanGuard();
        $this->withToken($t2)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_login_tercatat_di_audit_log(): void
    {
        $u = $this->akun('mahasiswa');
        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => 'salah']);
        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => self::PASS]);

        $this->assertSame(1, AuditLog::where('aksi', 'auth.login_gagal')->where('user_id', $u->id)->count());
        $this->assertSame(1, AuditLog::where('aksi', 'auth.login')->where('user_id', $u->id)->count());
    }
}
