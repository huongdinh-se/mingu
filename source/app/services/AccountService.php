<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\AcademicRepository;
use App\Repositories\AccountRepository;
use PDO;
use RuntimeException;

final class AccountService
{
    public const MANAGED_FIELDS = ['PROCEDURE', 'EVENT', 'DORM', 'LIBRARY', 'MARKET', 'FINANCE'];
    public const STUDY_STATUSES = ['STUDYING', 'DEFERRED', 'DROPPED', 'GRADUATED'];

    private PDO $pdo;
    private AccountRepository $accounts;
    private AcademicRepository $academics;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->accounts = new AccountRepository($this->pdo);
        $this->academics = new AcademicRepository($this->pdo);
    }

    /**
     * UC-03: Update current user's personal profile.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $avatarFile
     * @return array{ok: bool, errors?: array<string, string>}
     */
    public function updateProfile(int $accountId, array $input, ?array $avatarFile = null): array
    {
        $current = $this->accounts->findById($accountId);
        if ($current === null) {
            return ['ok' => false, 'errors' => ['form' => 'Không tìm thấy tài khoản.']];
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        $dob = trim((string) ($input['date_of_birth'] ?? ''));
        $gender = trim((string) ($input['gender'] ?? ''));
        $citizenId = trim((string) ($input['citizen_id'] ?? ''));
        $phone = trim((string) ($input['phone_number'] ?? ''));
        $personalEmail = trim((string) ($input['personal_email'] ?? ''));
        $permAddr = trim((string) ($input['permanent_address'] ?? ''));
        $currAddr = trim((string) ($input['current_address'] ?? ''));

        $v = new Validator();
        $v->required('full_name', $fullName, 'Họ và tên')
          ->maxLength('full_name', $fullName, 150, 'Họ và tên')
          ->maxLength('phone_number', $phone, 20, 'Số điện thoại')
          ->maxLength('citizen_id', $citizenId, 20, 'Số CCCD')
          ->maxLength('permanent_address', $permAddr, 500, 'Địa chỉ thường trú')
          ->maxLength('current_address', $currAddr, 500, 'Địa chỉ hiện tại');

        if ($personalEmail !== '') {
            $v->email('personal_email', $personalEmail, 'Email cá nhân');
        }
        if ($gender !== '' && !in_array($gender, ['MALE', 'FEMALE', 'OTHER'], true)) {
            $v->addError('gender', 'Giới tính không hợp lệ.');
        }
        if ($dob !== '' && strtotime($dob) === false) {
            $v->addError('date_of_birth', 'Ngày sinh không hợp lệ.');
        }
        if ($citizenId !== '' && $this->accounts->citizenIdExists($citizenId, $accountId)) {
            $v->addError('citizen_id', 'Số CCCD đã được sử dụng bởi tài khoản khác.');
        }

        $avatarUrl = $current['avatar_url'];
        $avatarMedia = (new MediaImportService())->resolveMediaInput(
            $avatarFile,
            (string) ($input['avatar_url'] ?? ''),
            'avatars',
            false
        );
        if (!$avatarMedia['ok']) {
            $v->addError('avatar', (string) ($avatarMedia['error'] ?? 'Không thể cập nhật ảnh đại diện.'));
        } elseif (!empty($avatarMedia['file_url'])) {
            $avatarUrl = (string) $avatarMedia['file_url'];
        }

        if (!$v->passes()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }

        $this->accounts->updateProfile($accountId, [
            'full_name'         => $fullName,
            'date_of_birth'     => $dob !== '' ? $dob : null,
            'gender'            => $gender !== '' ? $gender : null,
            'citizen_id'        => $citizenId !== '' ? $citizenId : null,
            'phone_number'      => $phone !== '' ? $phone : null,
            'personal_email'    => $personalEmail !== '' ? $personalEmail : null,
            'permanent_address' => $permAddr !== '' ? $permAddr : null,
            'current_address'   => $currAddr !== '' ? $currAddr : null,
            'avatar_url'        => $avatarUrl,
        ]);

        // Optional password change
        $newPw = (string) ($input['new_password'] ?? '');
        if ($newPw !== '') {
            if (mb_strlen($newPw, 'UTF-8') < 8) {
                return ['ok' => false, 'errors' => ['new_password' => 'Mật khẩu mới phải có ít nhất 8 ký tự.']];
            }
            $currPw = (string) ($input['current_password'] ?? '');
            if (!password_verify($currPw, (string) $current['password_hash'])) {
                return ['ok' => false, 'errors' => ['current_password' => 'Mật khẩu hiện tại không đúng.']];
            }
            $this->accounts->updatePassword($accountId, password_hash($newPw, PASSWORD_DEFAULT));
        }

        return ['ok' => true];
    }

    /**
     * UC-04: Admin creates a manager account and assigns one of the 6 fields.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors?: array<string, string>, account_id?: int}
     */
    public function createManager(array $input): array
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['vku_email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $field = trim((string) ($input['managed_field'] ?? ''));

        $v = new Validator();
        $v->required('full_name', $fullName, 'Họ và tên')
          ->maxLength('full_name', $fullName, 150, 'Họ và tên')
          ->required('vku_email', $email, 'Email VKU')
          ->email('vku_email', $email, 'Email VKU')
          ->required('password', $password, 'Mật khẩu')
          ->minLength('password', $password, 8, 'Mật khẩu')
          ->inArray('managed_field', $field, self::MANAGED_FIELDS, 'Lĩnh vực phụ trách');

        if ($email !== '' && $this->accounts->emailExists($email)) {
            $v->addError('vku_email', 'Email đã được sử dụng.');
        }

        if (!$v->passes()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }

        $this->pdo->beginTransaction();
        try {
            $id = $this->accounts->insertAccount([
                'full_name'     => $fullName,
                'vku_email'     => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status'        => 'ACTIVE',
            ]);
            $this->accounts->insertManager($id, $field);
            $this->pdo->commit();
            return ['ok' => true, 'account_id' => $id];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw new RuntimeException('Không thể tạo tài khoản quản lý.', 0, $e);
        }
    }

    /**
     * UC-05: Admin locks or unlocks any account (prevents self-lock).
     *
     * @return array{ok: bool, error?: string, new_status?: string}
     */
    public function toggleStatus(int $adminId, int $targetId): array
    {
        if ($targetId === $adminId) {
            return ['ok' => false, 'error' => 'Bạn không thể tự khóa tài khoản của chính mình.'];
        }
        $target = $this->accounts->findById($targetId);
        if ($target === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy tài khoản.'];
        }
        $newStatus = $target['status'] === 'LOCKED' ? 'ACTIVE' : 'LOCKED';
        $this->accounts->updateStatus($targetId, $newStatus);
        return ['ok' => true, 'new_status' => $newStatus];
    }

    /**
     * UC-06: Admin updates student's class and study_status.
     *
     * @return array{ok: bool, error?: string}
     */
    public function updateStudentAcademic(int $studentId, int $classRoomId, string $studyStatus): array
    {
        $student = $this->accounts->findById($studentId);
        if ($student === null || $student['role'] !== 'STUDENT') {
            return ['ok' => false, 'error' => 'Không tìm thấy sinh viên.'];
        }
        if (!$this->academics->classRoomExists($classRoomId)) {
            return ['ok' => false, 'error' => 'Lớp học không tồn tại.'];
        }
        if (!in_array($studyStatus, self::STUDY_STATUSES, true)) {
            return ['ok' => false, 'error' => 'Tình trạng học không hợp lệ.'];
        }
        $this->accounts->updateStudentAcademic($studentId, $classRoomId, $studyStatus);
        return ['ok' => true];
    }

    // ---- UC-07: Academic catalog CRUD ----
    /** @return array{ok: bool, error?: string} */
    public function saveFaculty(?int $id, string $name): array
    {
        $clean = trim($name);
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > 150) {
            return ['ok' => false, 'error' => 'Tên khoa phải từ 1 đến 150 ký tự.'];
        }
        if ($id !== null && $id > 0) {
            $this->academics->updateFaculty($id, $clean);
        } else {
            $this->academics->createFaculty($clean);
        }
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public function saveAdvisor(?int $id, string $fullName): array
    {
        $clean = trim($fullName);
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > 150) {
            return ['ok' => false, 'error' => 'Họ tên giảng viên phải từ 1 đến 150 ký tự.'];
        }
        if ($id !== null && $id > 0) {
            $this->academics->updateAdvisor($id, $clean);
        } else {
            $this->academics->createAdvisor($clean);
        }
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public function saveClassRoom(?int $id, int $facultyId, int $advisorId, string $name): array
    {
        $clean = trim($name);
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > 100) {
            return ['ok' => false, 'error' => 'Tên lớp phải từ 1 đến 100 ký tự.'];
        }
        if (!$this->academics->facultyExists($facultyId)) {
            return ['ok' => false, 'error' => 'Khoa trực thuộc không hợp lệ.'];
        }
        if (!$this->academics->advisorExists($advisorId)) {
            return ['ok' => false, 'error' => 'Giảng viên hướng dẫn không hợp lệ.'];
        }
        if ($id !== null && $id > 0) {
            $this->academics->updateClassRoom($id, $facultyId, $advisorId, $clean);
        } else {
            $this->academics->createClassRoom($facultyId, $advisorId, $clean);
        }
        return ['ok' => true];
    }
}
