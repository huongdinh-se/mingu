<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\AcademicRepository;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function showRegister(): void
    {
        $classes = (new AcademicRepository())->listClassRooms();
        $this->render('public/register', [
            'pageTitle' => 'Đăng ký tài khoản – Mingu',
            'classes'   => $classes,
            'errors'    => [],
            'old'       => [],
        ], 'public');
    }



    public function handleRegister(): void
    {
        $service = new AuthService();
        $result = $service->registerStudent($_POST);

        if (!$result['ok']) {
            $classes = (new AcademicRepository())->listClassRooms();
            $this->render('public/register', [
                'pageTitle' => 'Đăng ký tài khoản – Mingu',
                'classes'   => $classes,
                'errors'    => $result['errors'] ?? [],
                'old'       => [
                    'full_name'     => (string) ($_POST['full_name'] ?? ''),
                    'vku_email'     => (string) ($_POST['vku_email'] ?? ''),
                    'class_room_id' => (int) ($_POST['class_room_id'] ?? 0),
                ],
            ], 'public');
            return;
        }

        self::flash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
        $this->redirect('/dang-nhap');
    }



    public function showLogin(): void
    {
        $this->render('public/login', [
            'pageTitle' => 'Đăng nhập – Mingu',
            'error'     => null,
            'oldEmail'  => '',
        ], 'public');
    }



    public function handleLogin(): void
    {
        $email = (string) ($_POST['vku_email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $service = new AuthService();
        $result = $service->attemptLogin($email, $password);

        if (!$result['ok'] || empty($result['user'])) {
            $this->render('public/login', [
                'pageTitle' => 'Đăng nhập – Mingu',
                'error'     => $result['error'] ?? 'Đăng nhập không thành công.',
                'oldEmail'  => trim($email),
            ], 'public');
            return;
        }

        Auth::login($result['user']);
        $this->redirect(Auth::dashboardUrlForRole((string) $result['user']['role']));
    }



    public function handleLogout(): void
    {
        Auth::logout();
        header('Location: /dang-nhap');
        exit;
    }
}
