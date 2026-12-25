<?php
declare(strict_types=1);

/**
 * CLI-only seeder for Table 3.5 sample accounts & domain records.
 * Uses native password_hash() so hashes are always valid for PHP 8.3/8.4.
 * Usage: php database/seed_accounts.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('MINGU_APP', true);
define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/app/core/Env.php';
require APP_ROOT . '/app/core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::load(APP_ROOT . '/.env', APP_ROOT . '/app/config/env.local.php');
$config = require APP_ROOT . '/app/config/config.php';
Database::configure($config['db']);

$pdo = Database::connection();
$demoPassword = 'Mingu@2026';
$hash = password_hash($demoPassword, PASSWORD_DEFAULT);

$pdo->beginTransaction();

try {
    $upsertAccount = static function (
        PDO $pdo,
        string $fullName,
        string $email,
        string $gender,
        string $hash,
        string $status = 'ACTIVE'
    ): int {
        $stmt = $pdo->prepare('SELECT id FROM account WHERE vku_email = ?');
        $stmt->execute([$email]);
        $existing = $stmt->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }
        $ins = $pdo->prepare(
            'INSERT INTO account (full_name, gender, vku_email, password_hash, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$fullName, $gender, $email, $hash, $status]);
        return (int) $pdo->lastInsertId();
    };

    // 1. Students (Table 3.5)
    $students = [
        ['Trần Gia Bảo',   'sv001@vku.udn.vn', 'MALE',   'CNTT22A', 'STUDYING', 200000.00],
        ['Phạm Thu Hằng',  'sv002@vku.udn.vn', 'FEMALE', 'CNTT22A', 'STUDYING', 500000.00],
        ['Võ Đức Long',    'sv003@vku.udn.vn', 'MALE',   'CNTT22B', 'DEFERRED', 100000.00],
    ];
    $studentIds = [];
    foreach ($students as [$name, $email, $gender, $className, $studyStatus, $initBalance]) {
        $aid = $upsertAccount($pdo, $name, $email, $gender, $hash, 'ACTIVE');
        $studentIds[$email] = $aid;

        $clsStmt = $pdo->prepare('SELECT id FROM class_room WHERE name = ? LIMIT 1');
        $clsStmt->execute([$className]);
        $classId = (int) $clsStmt->fetchColumn();

        $pdo->prepare(
            'INSERT INTO student (id, class_room_id, study_status) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE class_room_id = VALUES(class_room_id)'
        )->execute([$aid, $classId, $studyStatus]);

        $pdo->prepare(
            'INSERT INTO wallet (student_id, balance) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE student_id = VALUES(student_id)'
        )->execute([$aid, $initBalance]);

        $pdo->prepare(
            'INSERT INTO cart (student_id) VALUES (?)
             ON DUPLICATE KEY UPDATE student_id = VALUES(student_id)'
        )->execute([$aid]);
    }

    // 2. Managers (Table 3.5)
    $managers = [
        ['Lê Thu Hà',       'ql_tc01@vku.udn.vn', 'FEMALE', 'FINANCE'],
        ['Hoàng Minh Tuấn', 'ql_tc02@vku.udn.vn', 'MALE',   'FINANCE'],
        ['Đặng Ngọc Ánh',   'ql_tv01@vku.udn.vn', 'FEMALE', 'LIBRARY'],
        ['Bùi Quang Vinh',  'ql_kx01@vku.udn.vn', 'MALE',   'DORM'],
        ['Ngô Thảo My',     'ql_mb01@vku.udn.vn', 'FEMALE', 'MARKET'],
        ['Đinh Hải Yến',    'ql_sk01@vku.udn.vn', 'FEMALE', 'EVENT'],
        ['Cao Văn Khải',    'ql_hs01@vku.udn.vn', 'MALE',   'PROCEDURE'],
    ];
    $managerIds = [];
    foreach ($managers as [$name, $email, $gender, $field]) {
        $aid = $upsertAccount($pdo, $name, $email, $gender, $hash, 'ACTIVE');
        $managerIds[$email] = $aid;
        $pdo->prepare(
            'INSERT INTO manager (id, managed_field) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE managed_field = VALUES(managed_field)'
        )->execute([$aid, $field]);
    }

    // 3. Administrator (Table 3.5)
    $adminId = $upsertAccount($pdo, 'Phạm Quốc Huy', 'admin01@vku.udn.vn', 'MALE', $hash, 'ACTIVE');
    $pdo->prepare('INSERT IGNORE INTO administrator (id) VALUES (?)')->execute([$adminId]);

    // 4. Sample Procedures (Table 3.5)
    $procCount = (int) $pdo->query('SELECT COUNT(*) FROM `procedure`')->fetchColumn();
    if ($procCount === 0) {
        $insProc = $pdo->prepare(
            'INSERT INTO `procedure` (publisher_id, name, procedure_type, description, fee, fee_payment_deadline, form_file_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insProc->execute([
            $managerIds['ql_hs01@vku.udn.vn'],
            'Xác nhận sinh viên',
            'Xác nhận',
            'Cấp giấy xác nhận sinh viên phục vụ vay vốn, tạm hoãn nghĩa vụ quân sự và các thủ tục hành chính.',
            20000.00,
            3,
            null,
            'ACTIVE',
        ]);
        $insProc->execute([
            $managerIds['ql_hs01@vku.udn.vn'],
            'Đăng ký bảo lưu học tập',
            'Học vụ',
            'Thủ tục xin bảo lưu kết quả học tập tạm thời theo quy định của nhà trường.',
            0.00,
            null,
            null,
            'ACTIVE',
        ]);
    }

    // 5. Sample Event (Table 3.5)
    $eventCount = (int) $pdo->query('SELECT COUNT(*) FROM `event`')->fetchColumn();
    if ($eventCount === 0) {
        $pdo->prepare(
            'INSERT INTO `event` (organizer_id, name, event_type, description, training_points, event_time, location, max_participants, registration_deadline, format, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $managerIds['ql_sk01@vku.udn.vn'],
            'Workshop Kỹ năng phỏng vấn CNTT',
            'SEMINAR',
            'Chia sẻ kinh nghiệm viết CV và phỏng vấn kỹ thuật cùng diễn giả từ các doanh nghiệp CNTT.',
            3,
            date('Y-m-d 08:00:00', strtotime('+7 days')),
            'Hội trường A2',
            80,
            date('Y-m-d 23:59:59', strtotime('+5 days')),
            'OFFLINE',
            'UPCOMING',
        ]);
    }

    // 6. Sample Library Materials (Table 3.5)
    $matCount = (int) $pdo->query('SELECT COUNT(*) FROM library_material')->fetchColumn();
    if ($matCount === 0) {
        $insMat = $pdo->prepare(
            'INSERT INTO library_material (title, author, publisher, publication_year, category, language, description, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        // Print 1
        $insMat->execute([
            'Nhập môn Cơ sở dữ liệu quan hệ', 'Nguyễn Văn A', 'NXB Giáo dục', 2024,
            'IT', 'VI', 'Giáo trình nền tảng về mô hình quan hệ, chuẩn hóa và SQL.', 'AVAILABLE',
        ]);
        $m1 = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO print_material (id, shelf_location, available_copies, `condition`) VALUES (?, ?, ?, ?)')
            ->execute([$m1, 'A3-02', 3, 'GOOD']);

        // Print 2
        $insMat->execute([
            'Phát triển ứng dụng PHP hướng đối tượng', 'Trần Minh B', 'NXB Khoa học và Kỹ thuật', 2025,
            'IT', 'VI', 'Hướng dẫn xây dựng ứng dụng web hiện đại với PHP 8.4 và PDO.', 'AVAILABLE',
        ]);
        $m2 = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO print_material (id, shelf_location, available_copies, `condition`) VALUES (?, ?, ?, ?)')
            ->execute([$m2, 'B1-05', 1, 'GOOD']);

        // Electronic
        $insMat->execute([
            'Kiến trúc phần mềm căn bản', 'Lê Hoàng C', 'VKU Press', 2025,
            'IT', 'VI', 'Tài liệu điện tử tổng quan về kiến trúc phần mềm nhiều lớp.', 'AVAILABLE',
        ]);
        $m3 = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO electronic_material (id, file_url, access_type) VALUES (?, ?, ?)')
            ->execute([$m3, '/assets/img/sample-ebook-placeholder.pdf', 'RESTRICTED']);
    }

    // 7. Sample Marketplace Product (Table 3.5)
    $prodCount = (int) $pdo->query('SELECT COUNT(*) FROM product')->fetchColumn();
    if ($prodCount === 0) {
        $pdo->prepare(
            'INSERT INTO product (seller_id, category, name, description, `condition`, price, quantity, delivery_method, pickup_address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $studentIds['sv002@vku.udn.vn'],
            'STUDY',
            'Máy tính bỏ túi Casio fx-580VN X',
            'Máy tính khoa học đã qua sử dụng, còn hoạt động tốt, đầy đủ nắp.',
            'USED',
            180000.00,
            2,
            'Giao trực tiếp',
            'Sảnh khu Ký túc xá A, VKU',
            'IN_STOCK',
        ]);
    }

    // 8. Sample Community Post (Table 3.5)
    $postCount = (int) $pdo->query('SELECT COUNT(*) FROM post')->fetchColumn();
    if ($postCount === 0) {
        $pdo->prepare(
            'INSERT INTO post (author_id, post_type, title, content, visibility, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $studentIds['sv002@vku.udn.vn'],
            'STUDY',
            'Tìm nhóm ôn Cơ sở dữ liệu',
            'Bạn nào muốn ôn chung phần chuẩn hóa 3NF/BCNF và SQL chuẩn bị thi cuối kỳ không?',
            'PUBLIC',
            'VISIBLE',
        ]);
    }

    $pdo->commit();
    echo "Seeded sample accounts and Table 3.5 dataset successfully.\n";
    echo "Demo password for seeded accounts: {$demoPassword}\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Seed error: ' . $e->getMessage() . "\n");
    exit(1);
}
