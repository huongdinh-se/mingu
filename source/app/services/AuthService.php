<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Repositories\AcademicRepository;
use App\Repositories\AccountRepository;
use PDO;
use RuntimeException;

final class AuthService
{
    private AccountRepository $accounts;
    private AcademicRepository $academics;
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->accounts = new AccountRepository($this->pdo);
        $this->academics = new AcademicRepository($this->pdo);
    }

    /**
     * UC-01: Register a new student account (account + student + wallet + cart atomically).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors?: array<string, string>, account_id?: int}
     */
    public function registerStudent(array $input): array
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['vku_email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');
        $classId = (int) ($input['class_room_id'] ?? 0);

        $v = new Validator();
        $v->required('full_name', $fullName, 'Họ và tên')
          ->maxLength('full_name', $fullName, 150, 'Họ và tên')
          ->required('vku_email', $email, 'Email VKU')
          ->email('vku_email', $email, 'Email VKU')
          ->required('password', $password, 'Mật khẩu')
          ->minLength('password', $password, 8, 'Mật khẩu');

        if ($password !== '' && $confirm !== $password) {
            $v->addError('password_confirm', 'Mật khẩu xác nhận không khớp.');
        }

        if ($classId <= 0 || !$this->academics->classRoomExists($classId)) {
            $v->addError('class_room_id', 'Vui lòng chọn lớp học hợp lệ.');
        }

        if ($email !== '' && $this->accounts->emailExists($email)) {
            $v->addError('vku_email', 'Email đã được sử dụng.');
        }

        if (!$v->passes()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->pdo->beginTransaction();
        try {
            $accountId = $this->accounts->insertAccount([
                'full_name'     => $fullName,
                'vku_email'     => $email,
                'password_hash' => $hash,
                'status'        => 'ACTIVE',
            ]);
            $this->accounts->insertStudent($accountId, $classId, 'STUDYING');
            $this->pdo->commit();
            return ['ok' => true, 'account_id' => $accountId];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            if ($this->accounts->emailExists($email)) {
                return ['ok' => false, 'errors' => ['vku_email' => 'Email đã được sử dụng.']];
            }
            throw new RuntimeException('Không thể tạo tài khoản. Vui lòng thử lại.', 0, $e);
        }
    }

    /**
     * UC-02: Authenticate account by VKU email & password, rejecting LOCKED accounts.
     *
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public function attemptLogin(string $emailInput, string $password): array
    {
        $email = strtolower(trim($emailInput));
        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ email VKU và mật khẩu.'];
        }

        $user = $this->accounts->findByEmail($email);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Email VKU hoặc mật khẩu không chính xác.'];
        }

        if ($user['status'] === 'LOCKED') {
            return ['ok' => false, 'error' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'];
        }

        if (!in_array($user['role'], ['STUDENT', 'MANAGER', 'ADMIN'], true)) {
            return ['ok' => false, 'error' => 'Tài khoản chưa được gán vai trò hợp lệ.'];
        }

        // Rehash transparently if algorithm defaults upgrade
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->accounts->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        return ['ok' => true, 'user' => $user];
    }

    /**
     * Refresh authenticated session metadata from DB (e.g., after profile update).
     */
    public function refreshSessionUser(int $accountId): void
    {
        $user = $this->accounts->findById($accountId);
        if ($user !== null && $user['status'] === 'ACTIVE') {
            Auth::login($user);
        }
    }
}
