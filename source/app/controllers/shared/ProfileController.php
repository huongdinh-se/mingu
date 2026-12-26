<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\AccountRepository;
use App\Services\AccountService;
use App\Services\AuthService;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $id = (int) Auth::id();
        $profile = (new AccountRepository())->findById($id);
        if ($profile === null) {
            Auth::logout();
            $this->redirect('/dang-nhap');
            return;
        }

        $this->render('shared/profile', [
            'pageTitle' => 'Hồ sơ cá nhân – Mingu',
            'profile'   => $profile,
            'errors'    => [],
        ], 'app');
    }



    public function update(): void
    {
        $id = (int) Auth::id();
        $service = new AccountService();
        $avatar = isset($_FILES['avatar']) && is_array($_FILES['avatar']) ? $_FILES['avatar'] : null;
        $result = $service->updateProfile($id, $_POST, $avatar);

        if (!$result['ok']) {
            $profile = (new AccountRepository())->findById($id);
            $this->render('shared/profile', [
                'pageTitle' => 'Hồ sơ cá nhân – Mingu',
                'profile'   => $profile ?? [],
                'errors'    => $result['errors'] ?? [],
            ], 'app');
            return;
        }

        (new AuthService())->refreshSessionUser($id);
        self::flash('success', 'Đã cập nhật hồ sơ cá nhân.');

        $role = (string) Auth::role();
        if ($role === 'STUDENT') {
            $url = '/sinh-vien/ho-so';
        } elseif ($role === 'MANAGER') {
            $url = '/quan-ly/ho-so';
        } elseif ($role === 'ADMIN') {
            $url = '/quan-tri/ho-so';
        } else {
            $url = '/';
        }
        $this->redirect($url);
    }
}
