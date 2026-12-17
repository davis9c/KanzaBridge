<?php

namespace App\Controllers\ApiV2;

use App\Controllers\BaseController;

class WebSetup extends BaseController
{
    public function index()
    {
        if ((new \App\Models\ApiV2\UserModel())->hasSuperAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('api_v2/setup');
    }

    public function save()
    {
        $model = new \App\Models\ApiV2\RoleModel();
        $model->ensureDefaultRoles();

        $userModel = new \App\Models\ApiV2\UserModel();

        // Setup hanya untuk instalasi pertama, bukan pintu belakang setelah
        // SuperAdmin ada. Dicek di sini juga supaya tidak bergantung pada
        // redirect di halaman index.
        if ($userModel->hasSuperAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'username' => $this->request->getPost('username'),
            'email' => $this->request->getPost('email'),
            'full_name' => $this->request->getPost('full_name'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
            'role_id' => $model->getRoleIdBySlug('super_admin'),
            'status' => 'active',
        ];

        $userModel->createUser($data);

        return redirect()->to('/login')->with('success', 'Super admin berhasil dibuat. Silakan login.');
    }
}
