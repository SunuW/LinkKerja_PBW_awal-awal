<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Validasi dan keamanan: header, XSS, SQL injection, JavaScript inline (CSP), cache. */
class KeamananTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_header_keamanan_terpasang(): void
    {
        $r = $this->get('/login');

        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('Referrer-Policy');
        $r->assertHeader('Permissions-Policy');
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertFalse($r->headers->has('X-Powered-By'));
    }

    public function test_halaman_setelah_login_tidak_disimpan_di_cache(): void
    {
        $this->actingAs($this->pencari())->get('/pencari/beranda')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_tidak_ada_javascript_inline_agar_csp_berfungsi(): void
    {
        $perekrut = $this->perekrut();
        $this->lowongan($perekrut);
        $pencari = $this->pencari();

        $halaman = [
            [null, '/login'], [null, '/register'], [null, '/forgot-password'],
            [$perekrut, '/perekrut/lowongan'], [$perekrut, '/perekrut/kandidat'], [$perekrut, '/perekrut/profil'],
            [$pencari, '/pencari/beranda'], [$pencari, '/pencari/cari'], [$pencari, '/pencari/profil'],
        ];

        foreach ($halaman as [$user, $url]) {
            $html = ($user ? $this->actingAs($user) : $this)->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit|load|error)\s*=/i', $html, "JavaScript inline pada {$url}");
            $this->assertStringNotContainsString('<script>', $html, "Script inline pada {$url}");
        }
    }

    public function test_keluaran_di_escape_terhadap_xss(): void
    {
        $perekrut = $this->perekrut();
        $this->lowongan($perekrut, ['judul_posisi' => '<script>alert(1)</script>', 'deskripsi' => '<img src=x onerror=alert(1)>']);
        $pencari = $this->pencari();

        $html = $this->actingAs($pencari)->get('/pencari/cari')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_pencarian_kebal_terhadap_sql_injection(): void
    {
        $perekrut = $this->perekrut();
        $this->lowongan($perekrut);
        $pencari = $this->pencari();

        foreach (["' OR '1'='1", "'; DROP TABLE lowongan; --", '" OR 1=1 --', '%'] as $payload) {
            $this->actingAs($pencari)->get('/pencari/cari?' . http_build_query(['kata_kunci' => $payload, 'bidang' => $payload]))
                ->assertOk();
        }

        $this->assertDatabaseCount('lowongan', 1);

        // Payload klasik tidak mengembalikan semua baris
        $html = $this->actingAs($pencari)->get('/pencari/cari?' . http_build_query(['kata_kunci' => "' OR '1'='1"]))->getContent();
        $this->assertStringContainsString('Tidak ditemukan', $html);
    }

    public function test_mass_assignment_role_tidak_bisa_dinaikkan_lewat_profil(): void
    {
        $pencari = $this->pencari();

        $this->actingAs($pencari)->put('/pencari/profil', ['alamat' => 'Madiun', 'role' => 'perekrut'])->assertRedirect();

        $this->assertSame('pencari_kerja', $pencari->fresh()->role);
    }
}
