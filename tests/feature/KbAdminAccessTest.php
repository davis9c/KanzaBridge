<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Gerbang halaman KB Admin dan login API JWT-nya.
 *
 * Halaman /kb-admin/* mengelola akun + token yang bisa memanggil
 * /kb-api/v2, jadi harus tertutup untuk tamu dan untuk role selain
 * SuperAdmin. Setup hanya boleh hidup saat belum ada SuperAdmin.
 */
final class KbAdminAccessTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /**
     * Sesi login minimal, sama seperti MenuVisibilityTest: token UserGate
     * tiruan yang masih valid supaya AuthFilter tidak memaksa logout.
     *
     * @param list<string> $roles
     */
    private function loginAs(array $roles): void
    {
        $this->withSession([
            'logged_in'            => true,
            'access_user_id'       => 1,
            'access_usergate_id'   => 'uuid-kb-admin-test',
            'access_username'      => 'budi',
            'access_email'         => 'budi@example.com',
            'access_full_name'     => 'Budi Santoso',
            'user_id'              => 'uuid-kb-admin-test',
            'nama'                 => 'Budi Santoso',
            'access_roles'         => $roles,
            'access_is_super'      => false,
            'ug_access_token'      => 'token-uji',
            'ug_access_expires_at' => time() + 3600,
        ]);
    }

    public function testHalamanKbAdminTanpaLoginDialihkanKeLogin(): void
    {
        foreach (['kb-admin/dashboard', 'kb-admin/users', 'kb-admin/tokens'] as $route) {
            $this->get($route)->assertRedirect('login');
        }
    }

    public function testRoleSelainSuperAdminTidakBisaMembukaKbAdmin(): void
    {
        foreach ([['ADMIN'], ['PETUGAS']] as $roles) {
            $this->loginAs($roles);

            foreach (['kb-admin/dashboard', 'kb-admin/users', 'kb-admin/tokens'] as $route) {
                $this->get($route)->assertRedirect('dashboard');
            }
        }
    }
}
