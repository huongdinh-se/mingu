<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('MINGU_APP', true);
define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $fileName = array_pop($parts);
    $dirParts = [];
    foreach ($parts as $part) {
        $dirParts[] = strtolower($part);
    }
    $baseDir = APP_ROOT . '/app/' . ($dirParts ? implode('/', $dirParts) : '');
    $direct = $baseDir . '/' . $fileName . '.php';
    if (is_file($direct)) {
        require $direct;
        return;
    }
    $subs = glob($baseDir . '/*', GLOB_ONLYDIR);
    if (is_array($subs)) {
        foreach ($subs as $folder) {
            $cand = $folder . '/' . $fileName . '.php';
            if (is_file($cand)) {
                require $cand;
                return;
            }
        }
    }
});

require APP_ROOT . '/app/core/Helpers.php';

use App\Core\Database;
use App\Core\Env;

Env::load(APP_ROOT . '/.env', APP_ROOT . '/app/config/env.local.php');
$config = require APP_ROOT . '/app/config/config.php';
$GLOBALS['mingu_config'] = $config;
Database::configure($config['db']);

$pdo = Database::connection();
$dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
$appEnv = strtolower((string) ($config['app']['env'] ?? ''));

if (!in_array($appEnv, ['local', 'dev', 'development', 'testing'], true) || $dbName !== 'mingu_v4_db') {
    fwrite(STDERR, "REFUSED: seed_large.php only runs on local test database mingu_v4_db (got env={$appEnv}, db={$dbName}).\n");
    exit(1);
}

$markerCheck = $pdo->prepare('SELECT COUNT(*) FROM account WHERE vku_email = ?');
$markerCheck->execute(['sv_seed01@vku.udn.vn']);
if ((int) $markerCheck->fetchColumn() > 0) {
    echo "Large test dataset already exists (sv_seed01@vku.udn.vn found). Skipping to avoid duplicates.\n";
    exit(0);
}

function getTableCounts(PDO $pdo): array
{
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $counts = [];
    foreach ($tables as $t) {
        $counts[(string) $t] = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    }
    ksort($counts);
    return $counts;
}



function daysAgo(int $days, int $hour = 9, int $minute = 15): string
{
    $ts = strtotime("-{$days} days");
    return date('Y-m-d', $ts) . sprintf(' %02d:%02d:00', $hour, $minute);
}



function dateOffset(int $days): string
{
    $prefix = $days >= 0 ? "+{$days}" : (string) $days;
    return date('Y-m-d', strtotime("{$prefix} days"));
}



function pick(array $items, int $index): mixed
{
    return $items[$index % count($items)];
}



$beforeCounts = getTableCounts($pdo);
$passwordHash = password_hash('Mingu@2026', PASSWORD_DEFAULT);

$pdo->beginTransaction();

try {
    $facultyNames = [
        'Khoa Kỹ thuật Máy tính & Điện tử',
        'Khoa Kinh tế số & Thương mại điện tử',
    ];
    foreach ($facultyNames as $fn) {
        $stmt = $pdo->prepare('SELECT id FROM faculty WHERE name = ? LIMIT 1');
        $stmt->execute([$fn]);
        if ($stmt->fetchColumn() === false) {
            $pdo->prepare('INSERT INTO faculty (name) VALUES (?)')->execute([$fn]);
        }
    }
    $facultyIds = array_map('intval', $pdo->query('SELECT id FROM faculty ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    $advisorNames = [
        'ThS. Nguyễn Thị Minh Tâm',
        'TS. Phạm Hoàng Long',
        'ThS. Trần Quốc Khánh',
        'ThS. Lê Thị Hồng Nhung',
        'TS. Võ Văn Tuấn',
    ];
    foreach ($advisorNames as $an) {
        $stmt = $pdo->prepare('SELECT id FROM advisor WHERE full_name = ? LIMIT 1');
        $stmt->execute([$an]);
        if ($stmt->fetchColumn() === false) {
            $pdo->prepare('INSERT INTO advisor (full_name) VALUES (?)')->execute([$an]);
        }
    }
    $advisorIds = array_map('intval', $pdo->query('SELECT id FROM advisor ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    $newClasses = [
        'CNTT23A', 'CNTT23B', 'AI23A', 'AI24A',
        'KTMT23A', 'KTS23A', 'ANM24A', 'DT24A',
    ];
    foreach ($newClasses as $idx => $cn) {
        $stmt = $pdo->prepare('SELECT id FROM class_room WHERE name = ? LIMIT 1');
        $stmt->execute([$cn]);
        if ($stmt->fetchColumn() === false) {
            $pdo->prepare('INSERT INTO class_room (faculty_id, advisor_id, name) VALUES (?, ?, ?)')
                ->execute([pick($facultyIds, $idx), pick($advisorIds, $idx), $cn]);
        }
    }
    $classIds = array_map('intval', $pdo->query('SELECT id FROM class_room ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    $lastNames = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương'];
    $midMale = ['Văn', 'Minh', 'Quốc', 'Gia', 'Đức', 'Anh', 'Hoàng', 'Hữu', 'Thanh', 'Nhật'];
    $midFemale = ['Thị', 'Ngọc', 'Phương', 'Thảo', 'Minh', 'Thu', 'Khánh', 'Bảo', 'Hồng', 'Thanh'];
    $firstMale = ['An', 'Bảo', 'Dũng', 'Đạt', 'Huy', 'Khang', 'Khoa', 'Long', 'Nam', 'Phúc', 'Quân', 'Sơn', 'Tâm', 'Tuấn', 'Vinh'];
    $firstFemale = ['Anh', 'Chi', 'Duyên', 'Hà', 'Hân', 'Hương', 'Linh', 'Mai', 'My', 'Ngân', 'Nhi', 'Quỳnh', 'Thảo', 'Trang', 'Vy'];
    $provinces = ['Đà Nẵng', 'Quảng Nam', 'Quảng Ngãi', 'Thừa Thiên Huế', 'Quảng Trị', 'Bình Định', 'Nghệ An', 'Thanh Hóa'];

    $seedStudents = [];
    $seedStudentGenders = [];
    $walletByStudent = [];
    $cartByStudent = [];

    for ($i = 1; $i <= 60; $i++) {
        $isFemale = ($i % 2 === 0);
        $gender = $isFemale ? 'FEMALE' : 'MALE';
        $last = pick($lastNames, $i * 3);
        $mid = $isFemale ? pick($midFemale, $i * 2) : pick($midMale, $i * 2);
        $first = $isFemale ? pick($firstFemale, $i * 5) : pick($firstMale, $i * 5);
        $fullName = "{$last} {$mid} {$first}";
        $email = sprintf('sv_seed%02d@vku.udn.vn', $i);
        $personalEmail = sprintf('svseed%02d@gmail.com', $i);
        $citizenId = sprintf('04820400%04d', 1000 + $i);
        $phone = sprintf('0905%06d', 100000 + $i * 73);
        $dob = sprintf('%04d-%02d-%02d', 2003 + ($i % 4), 1 + ($i % 12), 1 + ($i % 27));
        $province = pick($provinces, $i);
        $accountStatus = ($i % 20 === 0) ? 'LOCKED' : 'ACTIVE';

        if ($i % 15 === 0) {
            $studyStatus = 'DEFERRED';
        } elseif ($i % 17 === 0) {
            $studyStatus = 'GRADUATED';
        } elseif ($i % 29 === 0) {
            $studyStatus = 'DROPPED';
        } else {
            $studyStatus = 'STUDYING';
        }

        $pdo->prepare(
            'INSERT INTO account (full_name, date_of_birth, gender, citizen_id, phone_number, personal_email, vku_email, permanent_address, current_address, password_hash, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $fullName, $dob, $gender, $citizenId, $phone, $personalEmail, $email,
            "Số {$i}, {$province}", "Khu vực Ngũ Hành Sơn, Đà Nẵng", $passwordHash, $accountStatus,
        ]);
        $sid = (int) $pdo->lastInsertId();
        $seedStudents[] = $sid;
        $seedStudentGenders[$sid] = $gender;

        $pdo->prepare('INSERT INTO student (id, class_room_id, study_status) VALUES (?, ?, ?)')
            ->execute([$sid, pick($classIds, $i), $studyStatus]);

        $initialBalance = ($i % 6 === 0) ? 0 : (($i % 5 + 1) * 350000);
        $pdo->prepare('INSERT INTO wallet (student_id, balance) VALUES (?, ?)')
            ->execute([$sid, $initialBalance]);
        $walletByStudent[$sid] = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO cart (student_id) VALUES (?)')->execute([$sid]);
        $cartByStudent[$sid] = (int) $pdo->lastInsertId();
    }

    $managerSeeds = [
        ['FINANCE',   'ql_tc_seed@vku.udn.vn', 'Lê Minh Tuấn'],
        ['PROCEDURE', 'ql_hs_seed@vku.udn.vn', 'Nguyễn Thảo Vy'],
        ['EVENT',     'ql_sk_seed@vku.udn.vn', 'Phạm Đức Anh'],
        ['LIBRARY',   'ql_tv_seed@vku.udn.vn', 'Trần Ngọc Mai'],
        ['DORM',      'ql_kx_seed@vku.udn.vn', 'Võ Hoàng Sơn'],
        ['MARKET',    'ql_mb_seed@vku.udn.vn', 'Đặng Thị Lan'],
    ];
    $managersByField = [];
    foreach ($managerSeeds as $idx => $ms) {
        $field = $ms[0];
        $email = $ms[1];
        $name = $ms[2];
        $citizen = sprintf('04819000%04d', 2000 + $idx);
        $phone = sprintf('0914%06d', 200000 + $idx * 111);
        $pdo->prepare(
            "INSERT INTO account (full_name, gender, citizen_id, phone_number, vku_email, password_hash, status)
             VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE')"
        )->execute([$name, $idx % 2 === 0 ? 'MALE' : 'FEMALE', $citizen, $phone, $email, $passwordHash]);
        $mid = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO manager (id, managed_field) VALUES (?, ?)')->execute([$mid, $field]);
        $managersByField[$field][] = $mid;
    }

    $allManagersRows = $pdo->query('SELECT id, managed_field FROM manager')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allManagersRows as $mr) {
        $f = (string) $mr['managed_field'];
        $id = (int) $mr['id'];
        if (!isset($managersByField[$f]) || !in_array($id, $managersByField[$f], true)) {
            $managersByField[$f][] = $id;
        }
    }

    $adminSeeds = [
        ['admin_seed01@vku.udn.vn', 'Bùi Quang Vinh'],
        ['admin_seed02@vku.udn.vn', 'Hoàng Thu Trang'],
    ];
    $adminIds = [];
    foreach ($adminSeeds as $idx => $as) {
        $citizen = sprintf('04818800%04d', 3000 + $idx);
        $phone = sprintf('0988%06d', 300000 + $idx * 123);
        $pdo->prepare(
            "INSERT INTO account (full_name, gender, citizen_id, phone_number, vku_email, password_hash, status)
             VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE')"
        )->execute([$as[1], $idx % 2 === 0 ? 'MALE' : 'FEMALE', $citizen, $phone, $as[0], $passwordHash]);
        $aid = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO administrator (id) VALUES (?)')->execute([$aid]);
        $adminIds[] = $aid;
    }
    $allAdmins = array_map('intval', $pdo->query('SELECT id FROM administrator ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    $allStudents = array_map('intval', $pdo->query('SELECT id FROM student ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $allWalletRows = $pdo->query('SELECT id, student_id FROM wallet')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allWalletRows as $wr) {
        $walletByStudent[(int) $wr['student_id']] = (int) $wr['id'];
    }
    $allCartRows = $pdo->query('SELECT id, student_id FROM cart')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allCartRows as $cr) {
        $cartByStudent[(int) $cr['student_id']] = (int) $cr['id'];
    }

    $financeManagers = $managersByField['FINANCE'];
    $procManagers = $managersByField['PROCEDURE'];
    $eventManagers = $managersByField['EVENT'];
    $libManagers = $managersByField['LIBRARY'];
    $dormManagers = $managersByField['DORM'];
    $mktManagers = $managersByField['MARKET'];

    $pdo->exec('UPDATE fund SET balance = 50000000 WHERE id = 1');
    $fundId = 1;

    $topUpIds = [];
    for ($i = 0; $i < 45; $i++) {
        $sid = pick($seedStudents, $i);
        $wid = $walletByStudent[$sid];
        $amount = (($i % 8) + 1) * 100000;
        $status = pick(['APPROVED', 'APPROVED', 'PENDING', 'REJECTED'], $i);
        $reviewerId = ($status === 'PENDING') ? null : pick($financeManagers, $i);
        $reviewedAt = ($status === 'PENDING') ? null : daysAgo(90 - $i, 10 + ($i % 6), 20);
        $reason = ($status === 'REJECTED') ? 'Mã giao dịch chưa khớp sao kê ngân hàng' : null;
        $txCode = sprintf('VCB2026SEED%03d', $i + 1);
        $pdo->prepare(
            'INSERT INTO top_up_request (wallet_id, reviewer_id, bill_image_url, amount, bank_transaction_code, status, reviewed_at, reject_reason)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$wid, $reviewerId, '/library/images/mingu_vku_icon.png', $amount, $txCode, $status, $reviewedAt, $reason]);
        $tid = (int) $pdo->lastInsertId();
        $topUpIds[] = $tid;

        if ($status === 'APPROVED') {
            $pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, top_up_request_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'TOP_UP', ?, ?)"
            )->execute([$wid, $tid, $amount, $reviewedAt]);
        }
    }

    $banks = ['VietinBank', 'Vietcombank', 'MB Bank', 'BIDV', 'Techcombank', 'ACB'];
    for ($i = 0; $i < 20; $i++) {
        $sid = pick($seedStudents, $i * 2);
        $wid = $walletByStudent[$sid];
        $amount = (($i % 5) + 1) * 50000;
        $status = pick(['APPROVED', 'PENDING', 'REJECTED'], $i);
        $reviewerId = ($status === 'PENDING') ? null : pick($financeManagers, $i);
        $createdAt = daysAgo(60 - $i * 2, 14, 10);
        $reviewedAt = ($status === 'PENDING') ? null : daysAgo(59 - $i * 2, 16, 30);
        $reason = ($status === 'REJECTED') ? 'Thông tin số tài khoản chưa trùng khớp chủ ví' : null;
        $proof = ($status === 'APPROVED') ? '/library/images/mingu_vku_icon.png' : null;
        $pdo->prepare(
            'INSERT INTO withdrawal_request (wallet_id, reviewer_id, bank_name, account_number, account_holder, qr_image_url, amount, status, created_at, proof_image_url, reviewed_at, reject_reason)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $wid, $reviewerId, pick($banks, $i), sprintf('102837%06d', $i * 77 + 123),
            'NGUYEN VAN SINH VIEN', '/library/images/mingu_vku_icon.png', $amount, $status,
            $createdAt, $proof, $reviewedAt, $reason,
        ]);
        $wdId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO wallet_transaction (wallet_id, withdrawal_request_id, transaction_type, amount, created_at)
             VALUES (?, ?, 'WITHDRAW', ?, ?)"
        )->execute([$wid, $wdId, $amount, $createdAt]);
        if ($status === 'REJECTED') {
            $pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, withdrawal_request_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'WITHDRAW_REFUND', ?, ?)"
            )->execute([$wid, $wdId, $amount, $reviewedAt]);
        }
    }

    for ($i = 0; $i < 12; $i++) {
        $creator = $financeManagers[0];
        $reviewer = $financeManagers[count($financeManagers) - 1];
        $reqType = pick(['DEPOSIT', 'WITHDRAW', 'TRANSFER'], $i);
        $recipient = ($reqType === 'TRANSFER') ? pick($seedStudents, $i * 3) : null;
        $amount = (($i % 4) + 1) * 500000;
        $status = pick(['APPROVED', 'PENDING', 'REJECTED', 'CONFIRMED'], $i);
        if ($status === 'CONFIRMED' && $reqType !== 'TRANSFER') {
            $status = 'APPROVED';
        }
        $revId = ($status === 'PENDING') ? null : $reviewer;
        $revAt = ($status === 'PENDING') ? null : daysAgo(45 - $i * 2, 11, 0);
        $confAt = ($status === 'CONFIRMED') ? daysAgo(43 - $i * 2, 15, 0) : null;
        $reason = ($status === 'REJECTED') ? 'Chưa đủ chứng từ phê duyệt chi quỹ' : null;
        $pdo->prepare(
            'INSERT INTO fund_request (fund_id, creator_id, reviewer_id, recipient_id, request_type, amount, evidence_image_url, status, reject_reason, reviewed_at, confirmed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$fundId, $creator, $revId, $recipient, $reqType, $amount, '/library/images/mingu_vku_icon.png', $status, $reason, $revAt, $confAt]);
        $frId = (int) $pdo->lastInsertId();

        if ($status === 'APPROVED' || $status === 'CONFIRMED') {
            $ftType = ($reqType === 'DEPOSIT') ? 'INCOME' : 'EXPENSE';
            $pdo->prepare(
                'INSERT INTO fund_transaction (fund_id, fund_request_id, transaction_type, amount, created_at)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$fundId, $frId, $ftType, $amount, $revAt]);

            if ($reqType === 'TRANSFER') {
                $eStatus = ($status === 'CONFIRMED') ? 'RELEASED' : 'HELD';
                $pdo->prepare(
                    'INSERT INTO escrow_hold (fund_request_id, amount, status, created_at, released_at)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$frId, $amount, $eStatus, $revAt, $confAt]);
                $ehId = (int) $pdo->lastInsertId();
                if ($eStatus === 'RELEASED' && $recipient !== null) {
                    $pdo->prepare(
                        "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at)
                         VALUES (?, ?, 'FUND_TRANSFER', ?, ?)"
                    )->execute([$walletByStudent[$recipient], $ehId, $amount, $confAt]);
                }
            }
        }
    }

    $areaSeeds = ['Khu B', 'Khu C'];
    $areaIds = array_map('intval', $pdo->query('SELECT id FROM dorm_area ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($areaSeeds as $as) {
        $pdo->prepare("INSERT INTO dorm_area (name, status) VALUES (?, 'ACTIVE')")->execute([$as]);
        $areaIds[] = (int) $pdo->lastInsertId();
    }

    $buildingIds = array_map('intval', $pdo->query('SELECT id FROM dorm_building ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $bNames = ['Tòa B1', 'Tòa B2', 'Tòa C1'];
    foreach ($bNames as $idx => $bn) {
        $aid = $areaIds[min($idx + 1, count($areaIds) - 1)];
        $pdo->prepare("INSERT INTO dorm_building (dorm_area_id, name, status) VALUES (?, ?, 'ACTIVE')")->execute([$aid, $bn]);
        $buildingIds[] = (int) $pdo->lastInsertId();
    }

    $floorIds = array_map('intval', $pdo->query('SELECT id FROM dorm_floor ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($buildingIds as $bi => $bid) {
        for ($fl = 2; $fl <= 3; $fl++) {
            $flCheck = $pdo->prepare('SELECT id FROM dorm_floor WHERE dorm_building_id = ? AND floor_number = ? LIMIT 1');
            $flCheck->execute([$bid, $fl]);
            $existingFloorId = $flCheck->fetchColumn();
            if ($existingFloorId !== false) {
                continue;
            }
            $pdo->prepare("INSERT INTO dorm_floor (dorm_building_id, floor_number, status) VALUES (?, ?, 'ACTIVE')")
                ->execute([$bid, $fl]);
            $floorIds[] = (int) $pdo->lastInsertId();
        }
    }

    $roomIds = array_map('intval', $pdo->query('SELECT id FROM dorm_room ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $bedIds = array_map('intval', $pdo->query('SELECT id FROM bed ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $roomGenders = [];
    $roomPrices = $pdo->query('SELECT id, capacity, standard, has_air_conditioning, monthly_price FROM room_price ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

    foreach ($floorIds as $fi => $fid) {
        for ($r = 1; $r <= 2; $r++) {
            $priceRow = pick($roomPrices, $fi * 2 + $r);
            $gender = (($fi + $r) % 2 === 0) ? 'FEMALE' : 'MALE';
            $cap = (int) $priceRow['capacity'];
            $std = (string) $priceRow['standard'];
            $ac = (int) $priceRow['has_air_conditioning'];
            $rName = sprintf('R%02d-%d0%d', $fi + 1, 2 + ($fi % 2), $r);
            $pdo->prepare(
                "INSERT INTO dorm_room (dorm_floor_id, name, capacity, gender, has_air_conditioning, standard, status, is_utilities_cut)
                 VALUES (?, ?, ?, ?, ?, ?, 'AVAILABLE', 0)"
            )->execute([$fid, $rName, $cap, $gender, $ac, $std]);
            $rid = (int) $pdo->lastInsertId();
            $roomIds[] = $rid;
            $roomGenders[$rid] = $gender;

            for ($b = 1; $b <= $cap; $b++) {
                $bType = ($cap === 4) ? ($b % 2 === 0 ? 'UPPER' : 'LOWER') : pick(['SINGLE', 'LOWER', 'UPPER'], $b);
                $pdo->prepare("INSERT INTO bed (dorm_room_id, bed_type, status) VALUES (?, ?, 'VACANT')")
                    ->execute([$rid, $bType]);
                $bedIds[] = (int) $pdo->lastInsertId();
            }
        }
    }

    $roomBedMap = [];
    $allBedsRows = $pdo->query('SELECT id, dorm_room_id FROM bed ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allBedsRows as $br) {
        $roomBedMap[(int) $br['dorm_room_id']][] = (int) $br['id'];
    }

    $residenceIds = [];
    $resStatuses = ['APPROVED', 'APPROVED', 'PENDING', 'NEED_SUPPLEMENT', 'AWAITING_PAYMENT', 'REJECTED', 'CANCELLED'];
    for ($i = 0; $i < 30; $i++) {
        $sid = $seedStudents[$i];
        $pRow = pick($roomPrices, $i);
        $status = pick($resStatuses, $i);
        $reviewerId = ($status === 'PENDING') ? null : pick($dormManagers, $i);
        $invId = null;
        if ($status === 'APPROVED' || $status === 'AWAITING_PAYMENT') {
            $invStatus = ($status === 'APPROVED') ? 'PAID' : 'UNPAID';
            $invAmount = (float) $pRow['monthly_price'] * 5;
            $pdo->prepare(
                "INSERT INTO invoice (student_id, dorm_room_id, invoice_type, amount, status, due_date)
                 VALUES (?, NULL, 'DORM_ROOM', ?, ?, ?)"
            )->execute([$sid, $invAmount, $invStatus, dateOffset(10 - $i)]);
            $invId = (int) $pdo->lastInsertId();
            if ($invStatus === 'PAID') {
                $pdo->prepare(
                    "INSERT INTO wallet_transaction (wallet_id, invoice_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'INVOICE_PAYMENT', ?, ?)"
                )->execute([$walletByStudent[$sid], $invId, $invAmount, daysAgo(40 - $i)]);
                $pdo->prepare(
                    "INSERT INTO fund_transaction (fund_id, invoice_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'INCOME', ?, ?)"
                )->execute([$fundId, $invId, $invAmount, daysAgo(40 - $i)]);
            }
        }
        $note = ($status === 'NEED_SUPPLEMENT') ? 'Vui lòng bổ sung giấy xác nhận diện ưu tiên.' : (($status === 'REJECTED') ? 'Hết chỉ tiêu phòng đã chọn.' : null);
        $pdo->prepare(
            'INSERT INTO residence_registration (student_id, room_price_id, reviewer_id, invoice_id, term, month_count, start_date, status, payment_due_date, review_note, created_at)
             VALUES (?, ?, ?, ?, ?, 5, ?, ?, ?, ?, ?)'
        )->execute([
            $sid, (int) $pRow['id'], $reviewerId, $invId, 'HK1 2026-2027',
            dateOffset(-60), $status, dateOffset(7), $note, daysAgo(70 - $i),
        ]);
        $regId = (int) $pdo->lastInsertId();

        if ($status === 'APPROVED') {
            $bedId = pick($bedIds, $i * 2 + 4);
            $rStatus = ($i % 4 === 0) ? 'ENDED' : (($i % 3 === 0) ? 'EXPIRING' : 'ACTIVE');
            $pdo->prepare(
                'INSERT INTO residence (registration_id, bed_id, start_date, end_date, status)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$regId, $bedId, dateOffset(-60), dateOffset(90), $rStatus]);
            $resId = (int) $pdo->lastInsertId();
            $residenceIds[] = $resId;
            if ($rStatus !== 'ENDED') {
                $pdo->prepare("UPDATE bed SET status = 'OCCUPIED' WHERE id = ?")->execute([$bedId]);
            }
        }
    }

    for ($i = 0; $i < count($residenceIds) && $i < 10; $i++) {
        $cType = pick(['EXTEND', 'TRANSFER', 'TERMINATE'], $i);
        $cStatus = pick(['PENDING', 'AWAITING_PAYMENT', 'APPROVED', 'REJECTED', 'CANCELLED'], $i);
        $targetBed = ($cType === 'TRANSFER') ? pick($bedIds, $i + 20) : null;
        $newEnd = ($cType === 'EXTEND') ? dateOffset(240) : null;
        $pdo->prepare(
            'INSERT INTO residence_change_request (residence_id, target_bed_id, change_type, new_end_date, status)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$residenceIds[$i], $targetBed, $cType, $newEnd, $cStatus]);
    }

    for ($i = 0; $i < 10; $i++) {
        $rid = pick($roomIds, $i + 1);
        $sid = pick($seedStudents, $i);
        $invStatus = pick(['UNPAID', 'PAID', 'CANCELLED'], $i);
        $amount = 180000 + $i * 25000;
        $pdo->prepare(
            "INSERT INTO invoice (student_id, dorm_room_id, invoice_type, amount, status, due_date)
             VALUES (?, ?, 'UTILITY', ?, ?, ?)"
        )->execute([$sid, $rid, $amount, $invStatus, dateOffset(14 - $i)]);
    }

    $procTemplates = [
        ['Xác nhận vay vốn ngân hàng chính sách', 'Học vụ', 0],
        ['Cấp lại thẻ sinh viên bị mất', 'Thẻ sinh viên', 50000],
        ['Xin cấp bảng điểm học kỳ tiếng Việt', 'Học vụ', 20000],
        ['Xin cấp bảng điểm song ngữ Anh - Việt', 'Học vụ', 40000],
        ['Đăng ký chuyển lớp sinh hoạt', 'Học vụ', 0],
        ['Đăng ký nghỉ học tạm thời', 'Học vụ', 0],
        ['Xin giấy giới thiệu thực tập doanh nghiệp', 'Thực tập', 0],
        ['Xác nhận tạm hoãn nghĩa vụ quân sự', 'Công tác SV', 0],
        ['Đề nghị phúc khảo điểm thi cuối kỳ', 'Khảo thí', 30000],
        ['Cấp giấy chứng nhận tốt nghiệp tạm thời', 'Tốt nghiệp', 25000],
    ];
    $procedureIds = array_map('intval', $pdo->query('SELECT id FROM `procedure` ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($procTemplates as $idx => $pt) {
        $st = ($idx === 9) ? 'STOPPED' : 'ACTIVE';
        $dl = $pt[2] > 0 ? 5 : null;
        $pdo->prepare(
            'INSERT INTO `procedure` (publisher_id, name, procedure_type, description, fee, fee_payment_deadline, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            pick($procManagers, $idx), $pt[0], $pt[1],
            "Hồ sơ và biểu mẫu phục vụ thủ tục: {$pt[0]}.", $pt[2], $dl, $st,
        ]);
        $procedureIds[] = (int) $pdo->lastInsertId();
    }

    $procReqStatuses = ['PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED', 'CANCELLED'];
    for ($i = 0; $i < 55; $i++) {
        $pid = pick($procedureIds, $i);
        $sid = pick($seedStudents, $i * 3);
        $status = pick($procReqStatuses, $i);
        $processor = ($status === 'PENDING' || $status === 'CANCELLED') ? null : pick($procManagers, $i);
        $procFee = (float) $pdo->query("SELECT fee FROM `procedure` WHERE id = {$pid}")->fetchColumn();
        $invId = null;
        if ($procFee > 0) {
            $invSt = ($status === 'CANCELLED' || $status === 'REJECTED') ? 'CANCELLED' : (($status === 'PENDING' && $i % 2 === 0) ? 'UNPAID' : 'PAID');
            $pdo->prepare(
                "INSERT INTO invoice (student_id, invoice_type, amount, status, due_date)
                 VALUES (?, 'PROCEDURE_FEE', ?, ?, ?)"
            )->execute([$sid, $procFee, $invSt, dateOffset(5 + ($i % 10))]);
            $invId = (int) $pdo->lastInsertId();
            if ($invSt === 'PAID') {
                $pdo->prepare(
                    "INSERT INTO wallet_transaction (wallet_id, invoice_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'INVOICE_PAYMENT', ?, ?)"
                )->execute([$walletByStudent[$sid], $invId, $procFee, daysAgo(50 - ($i % 40))]);
            }
        }
        $rejectReason = ($status === 'REJECTED') ? 'Hồ sơ minh chứng chưa đầy đủ chữ ký xác nhận.' : null;
        $pdo->prepare(
            'INSERT INTO procedure_request (procedure_id, student_id, processor_id, invoice_id, content, status, reject_reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $pid, $sid, $processor, $invId,
            "Em kính đề nghị nhà trường hỗ trợ xử lý yêu cầu thủ tục đợt #" . ($i + 1) . '.',
            $status, $rejectReason, daysAgo(65 - $i, 8 + ($i % 9), ($i * 7) % 60),
        ]);
    }

    $eventTemplates = [
        ['Hội thảo AI tạo sinh & Ứng dụng trong Giáo dục', 'SEMINAR', 'HYBRID', 'UPCOMING', 4],
        ['Cuộc thi Lập trình Thuật toán VKU Open 2027', 'CONTEST', 'OFFLINE', 'UPCOMING', 6],
        ['Ngày hội Việc làm CNTT Đà Nẵng', 'EXTRACURRICULAR', 'OFFLINE', 'UPCOMING', 5],
        ['Workshop Bảo mật Web & OWASP Top 10', 'ACADEMIC', 'ONLINE', 'ONGOING', 3],
        ['Đêm nhạc Acoustic Chào Xuân', 'ARTS', 'OFFLINE', 'ONGOING', 3],
        ['Giải Bóng đá Sinh viên VKU Cup', 'SPORTS', 'OFFLINE', 'ENDED', 5],
        ['Chiến dịch Chủ nhật Xanh Sơn Trà', 'VOLUNTEER', 'OFFLINE', 'ENDED', 6],
        ['Tọa đàm Khởi nghiệp Kinh tế số', 'SEMINAR', 'HYBRID', 'ENDED', 4],
        ['Buổi gặp mặt CLB Tiếng Anh VKU', 'CLUB', 'OFFLINE', 'UPCOMING', 2],
        ['Tuần lễ Định hướng Tân sinh viên', 'ORIENTATION', 'OFFLINE', 'ENDED', 5],
        ['Lễ hội Văn hóa Việt - Hàn 2026', 'FESTIVAL', 'OFFLINE', 'ENDED', 6],
        ['Workshop Flutter & Mobile UI', 'ACADEMIC', 'ONLINE', 'UPCOMING', 3],
        ['Chương trình Hiến máu Nhân đạo', 'VOLUNTEER', 'OFFLINE', 'UPCOMING', 5],
        ['Hội nghị Khoa học Sinh viên', 'ACADEMIC', 'OFFLINE', 'CANCELLED', 4],
    ];
    $eventIds = array_map('intval', $pdo->query('SELECT id FROM `event` ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $endedEventIds = [];
    foreach ($eventTemplates as $idx => $et) {
        $status = $et[3];
        if ($status === 'UPCOMING') {
            $eTime = date('Y-m-d H:i:s', strtotime('+' . (5 + $idx * 2) . ' days'));
            $dl = date('Y-m-d H:i:s', strtotime('+' . (3 + $idx * 2) . ' days'));
        } elseif ($status === 'ONGOING') {
            $eTime = date('Y-m-d H:i:s', strtotime('-1 hours'));
            $dl = date('Y-m-d H:i:s', strtotime('-2 days'));
        } else {
            $eTime = date('Y-m-d H:i:s', strtotime('-' . (10 + $idx * 3) . ' days'));
            $dl = date('Y-m-d H:i:s', strtotime('-' . (14 + $idx * 3) . ' days'));
        }
        $loc = ($et[2] === 'ONLINE') ? null : 'Hội trường Khu A - VKU';
        $link = ($et[2] === 'OFFLINE') ? null : 'https://meet.google.com/vku-demo-link';
        $pdo->prepare(
            'INSERT INTO `event` (organizer_id, name, event_type, description, training_points, event_time, location, max_participants, registration_deadline, format, join_link, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            pick($eventManagers, $idx), $et[0], $et[1],
            "Hoạt động chính thức dành cho sinh viên VKU: {$et[0]}.",
            $et[4], $eTime, $loc, 80 + ($idx * 10), $dl, $et[2], $link, $status,
        ]);
        $eid = (int) $pdo->lastInsertId();
        $eventIds[] = $eid;
        if ($status === 'ENDED') {
            $endedEventIds[] = $eid;
        }
    }

    $regPairs = [];
    $regIdsForAtt = [];
    for ($i = 0; $i < 65; $i++) {
        $eid = pick($eventIds, $i);
        $sid = pick($seedStudents, $i * 2 + intdiv($i, count($eventIds)));
        $pairKey = "{$eid}_{$sid}";
        if (isset($regPairs[$pairKey])) {
            continue;
        }
        $regPairs[$pairKey] = true;
        $rSt = ($i % 11 === 0) ? 'CANCELLED' : 'REGISTERED';
        $pdo->prepare('INSERT INTO event_registration (event_id, student_id, status) VALUES (?, ?, ?)')
            ->execute([$eid, $sid, $rSt]);
        $rid = (int) $pdo->lastInsertId();
        if ($rSt === 'REGISTERED') {
            $regIdsForAtt[] = $rid;
        }
    }

    for ($i = 0; $i < count($regIdsForAtt) && $i < 40; $i++) {
        $attRes = pick(['PRESENT', 'PRESENT', 'PENDING', 'ABSENT'], $i);
        $tpSt = ($attRes === 'PRESENT') ? (($i % 3 === 0) ? 'PENDING' : 'RECORDED') : (($attRes === 'ABSENT') ? 'REJECTED' : 'PENDING');
        $revId = ($attRes === 'PENDING') ? null : pick($eventManagers, $i);
        $pdo->prepare(
            'INSERT INTO attendance (event_registration_id, reviewer_id, checkin_image_url, attendance_result, training_point_status)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$regIdsForAtt[$i], $revId, '/library/images/mingu_vku_icon.png', $attRes, $tpSt]);
    }

    $evReviewComments = [
        'Chương trình tổ chức rất chỉn chu, diễn giả chia sẻ dễ hiểu.',
        'Kiến thức thực tế bổ ích, mong khoa tổ chức thêm nhiều buổi tương tự.',
        'Khâu điểm danh nhanh gọn, không khí sôi nổi và gắn kết.',
        'Thời lượng hơi ngắn nhưng nội dung chất lượng cao.',
        'Rất đáng tham gia để tích lũy điểm rèn luyện và kinh nghiệm.',
    ];
    $evRevPairs = [];
    for ($i = 0; $i < 30; $i++) {
        $eid = pick($endedEventIds, $i);
        $sid = pick($seedStudents, $i * 2);
        $k = "{$eid}_{$sid}";
        if (isset($evRevPairs[$k])) {
            continue;
        }
        $evRevPairs[$k] = true;
        $pdo->prepare('INSERT INTO event_review (event_id, student_id, rating, content) VALUES (?, ?, ?, ?)')
            ->execute([$eid, $sid, 3 + ($i % 3), pick($evReviewComments, $i)]);
    }

    $matCategories = ['IT', 'AI', 'COMPUTER_ENGINEERING', 'ART_DESIGN', 'DIGITAL_ECONOMY', 'FOREIGN_LANGUAGE', 'BASIC_SCIENCE', 'SOFT_SKILL', 'STARTUP', 'REFERENCE'];
    $matLangs = ['VI', 'EN', 'JA', 'KO'];
    $matTitles = [
        'Cấu trúc dữ liệu và giải thuật thực hành',
        'Nhập môn Học máy và Khoa học dữ liệu',
        'Lập trình mạng với PHP và Socket',
        'Thiết kế giao diện người dùng hiện đại',
        'Quản trị cơ sở dữ liệu MariaDB chuyên sâu',
        'Tiếng Anh chuyên ngành Công nghệ thông tin',
        'Toán rời rạc ứng dụng trong Tin học',
        'Kỹ năng thuyết trình và làm việc nhóm',
        'Thương mại điện tử và Thanh toán số',
        'Kiến trúc máy tính và Hệ điều hành',
        'Xử lý ngôn ngữ tự nhiên cơ bản',
        'Phân tích và thiết kế hệ thống thông tin',
        'Phát triển ứng dụng web an toàn OWASP',
        'Nguyên lý lập trình hướng đối tượng',
        'Mạng máy tính căn bản và định tuyến',
        'Khởi nghiệp công nghệ cho sinh viên',
        'Kỹ thuật kiểm thử phần mềm thực chiến',
        'Tư duy phản biện và giải quyết vấn đề',
        'Giáo trình Tiếng Nhật giao tiếp sơ cấp',
        'Cơ sở dữ liệu phân tán và tối ưu truy vấn',
        'Trí tuệ nhân tạo ứng dụng trong Y tế',
        'Thiết kế đồ họa 2D với Vector',
        'Kinh tế vi mô và phân tích thị trường số',
        'Bảo mật hệ thống Linux cơ bản',
        'Luật An ninh mạng và Đạo đức nghề IT',
    ];
    $printMatIds = array_map('intval', $pdo->query('SELECT id FROM print_material ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $elecMatIds = array_map('intval', $pdo->query('SELECT id FROM electronic_material ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $allMatIds = array_map('intval', $pdo->query('SELECT id FROM library_material ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    foreach ($matTitles as $idx => $title) {
        $cat = pick($matCategories, $idx);
        $lang = pick($matLangs, $idx);
        $st = ($idx === 24) ? 'UNAVAILABLE' : 'AVAILABLE';
        $isbn = sprintf('978-604-99-%04d-%d', $idx + 100, $idx % 9);
        $pdo->prepare(
            'INSERT INTO library_material (title, author, publisher, publication_year, isbn, category, language, description, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $title, 'Nhóm giảng viên VKU', 'NXB Đại học Đà Nẵng',
            2020 + ($idx % 7), $isbn, $cat, $lang,
            "Tài liệu học tập và tham khảo: {$title}.", $st,
        ]);
        $mid = (int) $pdo->lastInsertId();
        $allMatIds[] = $mid;
        if ($idx < 16) {
            $cond = ($idx === 15) ? 'DAMAGED' : 'GOOD';
            $pdo->prepare('INSERT INTO print_material (id, shelf_location, available_copies, `condition`) VALUES (?, ?, ?, ?)')
                ->execute([$mid, sprintf('Kệ %s%d-%02d', pick(['A', 'B', 'C', 'D'], $idx), 1 + ($idx % 3), $idx + 1), 3 + ($idx % 6), $cond]);
            $printMatIds[] = $mid;
        } else {
            $accType = ($idx % 2 === 0) ? 'FREE' : 'RESTRICTED';
            $pdo->prepare('INSERT INTO electronic_material (id, file_url, access_type) VALUES (?, ?, ?)')
                ->execute([$mid, '/assets/img/sample-ebook-placeholder.pdf', $accType]);
            $elecMatIds[] = $mid;
        }
    }

    $slipStatuses = ['PENDING', 'BORROWING', 'RETURNED', 'OVERDUE', 'CANCELLED'];
    for ($i = 0; $i < 30; $i++) {
        $sid = pick($seedStudents, $i * 2);
        $st = pick($slipStatuses, $i);
        $approver = ($st === 'PENDING' || $st === 'CANCELLED') ? null : pick($libManagers, $i);
        $dueDate = ($st === 'OVERDUE') ? dateOffset(-5 - ($i % 7)) : dateOffset(10 + ($i % 10));
        $created = daysAgo(45 - $i);
        $pdo->prepare('INSERT INTO borrow_slip (student_id, approver_id, due_date, status, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$sid, $approver, $dueDate, $st, $created]);
        $bsId = (int) $pdo->lastInsertId();

        $bsItemIds = [];
        $numBooks = 1 + ($i % 2);
        for ($b = 0; $b < $numBooks; $b++) {
            $pmId = pick($printMatIds, $i + $b);
            $pdo->prepare('INSERT INTO borrow_slip_item (borrow_slip_id, print_material_id) VALUES (?, ?)')
                ->execute([$bsId, $pmId]);
            $bsItemIds[] = (int) $pdo->lastInsertId();
        }

        if ($st === 'RETURNED') {
            $invId = null;
            $hasFine = ($i % 3 === 0);
            $fineAmt = $hasFine ? 25000 : 0;
            if ($hasFine) {
                $fSt = ($i % 2 === 0) ? 'PAID' : 'UNPAID';
                $pdo->prepare(
                    "INSERT INTO invoice (student_id, invoice_type, amount, status, due_date)
                     VALUES (?, 'LIBRARY_FINE', ?, ?, ?)"
                )->execute([$sid, $fineAmt, $fSt, dateOffset(7)]);
                $invId = (int) $pdo->lastInsertId();
            }
            $pdo->prepare('INSERT INTO return_slip (borrow_slip_id, creator_id, invoice_id, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$bsId, pick($libManagers, $i), $invId, daysAgo(10)]);
            $rsId = (int) $pdo->lastInsertId();
            foreach ($bsItemIds as $biIdx => $biId) {
                $rCond = ($hasFine && $biIdx === 0) ? 'DAMAGED' : 'GOOD';
                $pAmt = ($rCond === 'DAMAGED') ? $fineAmt : 0;
                $pReason = ($rCond === 'DAMAGED') ? 'Gấp gãy trang và lem mực nhẹ' : null;
                $pdo->prepare(
                    'INSERT INTO return_slip_item (return_slip_id, borrow_slip_item_id, `condition`, penalty_reason, penalty_amount)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$rsId, $biId, $rCond, $pReason, $pAmt]);
            }
        }
    }

    for ($i = 0; $i < 18; $i++) {
        $st = pick(['PENDING', 'BORROWING', 'RETURNED', 'REJECTED', 'EXPIRED'], $i);
        $rev = ($st === 'PENDING') ? null : pick($libManagers, $i);
        $appAt = ($st === 'BORROWING' || $st === 'RETURNED' || $st === 'EXPIRED') ? daysAgo(20 - $i) : null;
        $pdo->prepare(
            'INSERT INTO electronic_borrow_request (student_id, electronic_material_id, reviewer_id, reason, borrow_days, status, created_at, approved_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            pick($seedStudents, $i * 3), pick($elecMatIds, $i), $rev,
            'Phục vụ làm đồ án học phần học kỳ này.', 7 + ($i % 7), $st, daysAgo(25 - $i), $appAt,
        ]);
    }

    for ($i = 0; $i < 14; $i++) {
        $st = pick(['PENDING', 'APPROVED', 'REJECTED'], $i);
        $rev = ($st === 'PENDING') ? null : pick($libManagers, $i);
        $pdo->prepare(
            'INSERT INTO material_contribution (student_id, reviewer_id, title, file_url, author, category, language, description, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            pick($seedStudents, $i * 4), $rev,
            'Tài liệu tổng hợp ôn thi #' . ($i + 1), '/assets/img/sample-ebook-placeholder.pdf',
            'Sinh viên VKU đóng góp', pick($matCategories, $i), pick($matLangs, $i),
            'Đề cương và bài tập tự luyện do sinh viên biên soạn.', $st,
        ]);
    }

    $mrPairs = [];
    for ($i = 0; $i < 35; $i++) {
        $mid = pick($allMatIds, $i);
        $sid = pick($seedStudents, $i + 5);
        $k = "{$mid}_{$sid}";
        if (isset($mrPairs[$k])) {
            continue;
        }
        $mrPairs[$k] = true;
        $pdo->prepare('INSERT INTO material_review (material_id, student_id, rating, content) VALUES (?, ?, ?, ?)')
            ->execute([$mid, $sid, 3 + ($i % 3), 'Sách trình bày mạch lạc, nhiều ví dụ thực hành hữu ích.']);
    }

    $prodCategories = ['ELECTRONICS', 'COMPONENT', 'BOOK', 'STUDY', 'HOUSEHOLD', 'FURNITURE', 'FASHION', 'VEHICLE', 'ENTERTAINMENT', 'SOUVENIR'];
    $prodNames = [
        'Giáo trình Giải tích 1', 'Chuột không dây Logitech B175', 'Bàn phím cơ mini 65%',
        'Đèn học chống cận Xiaomi', 'Quạt bàn Senko nhỏ gọn', 'Tai nghe chụp tai Sony',
        'Áo khoác đồng phục VKU size L', 'Giá đỡ laptop hợp kim nhôm', 'Sách Lập trình Web cơ bản',
        'Ổ cắm điện đa năng 4 lỗ', 'Balo laptop chống sốc 15.6 inch', 'Kệ sách mini để bàn gỗ thông',
        'Máy tính Casio fx-580VN X', 'Bình giữ nhiệt Lock&Lock 500ml', 'Cáp sạc USB-C bện dù 2m',
        'Từ điển Anh - Việt Oxford', 'Bộ dụng cụ vẽ kỹ thuật', 'Tai nghe Bluetooth TWS cũ',
    ];
    $productIds = array_map('intval', $pdo->query('SELECT id FROM product ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $productSellerMap = [];
    foreach ($pdo->query('SELECT id, seller_id, price FROM product')->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $productSellerMap[(int) $pr['id']] = ['seller_id' => (int) $pr['seller_id'], 'price' => (float) $pr['price']];
    }

    for ($i = 0; $i < 36; $i++) {
        $sellerId = pick($seedStudents, $i);
        $name = pick($prodNames, $i) . ($i >= 18 ? ' (bản #' . ($i - 17) . ')' : '');
        $price = 35000 + ($i % 10) * 45000;
        $qty = ($i % 9 === 0) ? 0 : (1 + ($i % 5));
        $st = ($qty === 0) ? 'OUT_OF_STOCK' : (($i % 12 === 0) ? 'HIDDEN' : 'IN_STOCK');
        $cond = pick(['NEW', 'USED', 'DAMAGED'], $i);
        $pdo->prepare(
            'INSERT INTO product (seller_id, category, name, description, `condition`, price, quantity, delivery_method, pickup_address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $sellerId, pick($prodCategories, $i), $name,
            "Sản phẩm sinh viên thanh lý: {$name}, giao dịch trực tiếp tại khuôn viên VKU.",
            $cond, $price, $qty, 'Giao trực tiếp', 'Cổng chính Khu A - VKU', $st,
        ]);
        $pid = (int) $pdo->lastInsertId();
        $productIds[] = $pid;
        $productSellerMap[$pid] = ['seller_id' => $sellerId, 'price' => $price];
    }

    $cartPairs = [];
    for ($i = 0; $i < 24; $i++) {
        $buyerId = pick($seedStudents, $i + 15);
        $pid = pick($productIds, $i + 1);
        if ($productSellerMap[$pid]['seller_id'] === $buyerId) {
            continue;
        }
        $k = $cartByStudent[$buyerId] . "_{$pid}";
        if (isset($cartPairs[$k])) {
            continue;
        }
        $cartPairs[$k] = true;
        $pdo->prepare('INSERT INTO cart_item (cart_id, product_id, quantity) VALUES (?, ?, ?)')
            ->execute([$cartByStudent[$buyerId], $pid, 1 + ($i % 2)]);
    }

    $orderStatuses = ['PENDING', 'CONFIRMED', 'SHIPPING', 'DELIVERED', 'DISPUTED', 'RESOLVED', 'COMPLETED', 'CANCELLED'];
    for ($i = 0; $i < 28; $i++) {
        $buyerId = pick($seedStudents, $i + 2);
        $pid = pick($productIds, $i + 3);
        if ($productSellerMap[$pid]['seller_id'] === $buyerId) {
            $pid = pick($productIds, $i + 7);
        }
        $sellerId = $productSellerMap[$pid]['seller_id'];
        $unitPrice = $productSellerMap[$pid]['price'];
        $qty = 1 + ($i % 2);
        $totalAmt = $unitPrice * $qty;
        $created = daysAgo(50 - $i, 12, 30);

        $pdo->prepare('INSERT INTO purchase_order (buyer_id, total_amount, created_at) VALUES (?, ?, ?)')
            ->execute([$buyerId, $totalAmt, $created]);
        $poId = (int) $pdo->lastInsertId();

        $st = pick($orderStatuses, $i);
        $pdo->prepare(
            'INSERT INTO order_item (purchase_order_id, product_id, seller_id, quantity, unit_price, status, status_changed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$poId, $pid, $sellerId, $qty, $unitPrice, $st, $created]);
        $oiId = (int) $pdo->lastInsertId();

        $ehStatus = 'HELD';
        if ($st === 'COMPLETED' || $st === 'RESOLVED') {
            $ehStatus = 'RELEASED';
        } elseif ($st === 'CANCELLED') {
            $ehStatus = 'RETURNED';
        }
        $pdo->prepare('INSERT INTO escrow_hold (order_item_id, amount, status, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$oiId, $totalAmt, $ehStatus, $created]);
        $ehId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at)
             VALUES (?, ?, 'ORDER_HOLD', ?, ?)"
        )->execute([$walletByStudent[$buyerId], $ehId, $totalAmt, $created]);

        if ($st === 'CONFIRMED' && $i % 3 === 1) {
            $pdo->prepare("INSERT INTO order_cancel_request (order_item_id, status, created_at) VALUES (?, 'PENDING', ?)")
                ->execute([$oiId, $created]);
        }

        if ($st === 'DISPUTED' || $st === 'RESOLVED') {
            $dSt = ($st === 'RESOLVED') ? 'RESOLVED' : 'OPEN';
            $dHandler = ($dSt === 'RESOLVED') ? pick($mktManagers, $i) : null;
            $dRes = ($dSt === 'RESOLVED') ? pick(['REFUND_BUYER', 'PAY_SELLER'], $i) : null;
            $dReason = ($dSt === 'RESOLVED') ? 'Đã xác minh hình ảnh giao nhận từ hai bên.' : null;
            $pdo->prepare(
                'INSERT INTO dispute (order_item_id, handler_id, reason, status, resolution, resolution_reason, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$oiId, $dHandler, 'Sản phẩm chưa đúng mô tả khi nhận hàng.', $dSt, $dRes, $dReason, $created]);
        }

        if ($st === 'DELIVERED' || $st === 'COMPLETED' || $st === 'RESOLVED') {
            $pdo->prepare(
                'INSERT INTO product_review (product_id, order_item_id, student_id, rating, content)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$pid, $oiId, $buyerId, 4 + ($i % 2), 'Giao dịch nhanh, đúng hẹn, sản phẩm tốt như mô tả.']);
        }
    }

    $postTypes = ['STUDY', 'JOB', 'DORM', 'RENTAL', 'LOST_FOUND', 'EXTRACURRICULAR', 'SHARING', 'OTHER'];
    $postTitles = [
        'Tìm bạn cùng ôn thi môn Cơ sở dữ liệu',
        'Chia sẻ kinh nghiệm phỏng vấn thực tập PHP',
        'Nhặt được thẻ sinh viên gần căn tin Khu A',
        'Cần tìm bạn ở ghép phòng trọ gần trường',
        'Review học phần Trí tuệ nhân tạo kỳ này',
        'Tuyển thành viên CLB Lập trình Web VKU',
        'Mẹo chuẩn bị đồ dùng khi mới vào ký túc xá',
        'Xin tài liệu ôn tập môn Mạng máy tính',
        'Góc chia sẻ chỗ ăn trưa ngon bổ rẻ quanh trường',
        'Nhắc lịch đăng ký học phần học kỳ tới',
    ];
    $postIds = array_map('intval', $pdo->query('SELECT id FROM post ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    for ($i = 0; $i < 45; $i++) {
        $authorId = pick($seedStudents, $i);
        $vis = ($i % 5 === 0) ? 'FRIENDS' : 'PUBLIC';
        $st = ($i % 15 === 0) ? 'HIDDEN' : 'VISIBLE';
        $title = pick($postTitles, $i);
        $body = "Mình chia sẻ thông tin thực tế cho các bạn sinh viên VKU cùng tham khảo (bài đăng #" . ($i + 1) . "). Mọi người bình luận trao đổi nhé!";
        $pdo->prepare(
            'INSERT INTO post (author_id, post_type, title, content, visibility, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$authorId, pick($postTypes, $i), $title, $body, $vis, $st, daysAgo(55 - $i, 9 + ($i % 12), 15)]);
        $postIds[] = (int) $pdo->lastInsertId();
    }

    $commentTexts = [
        'Cảm ơn bạn đã chia sẻ thông tin rất hữu ích!',
        'Mình cũng đang quan tâm chủ đề này, cho mình tham gia với.',
        'Bạn nhắn tin riêng cho mình để trao đổi chi tiết nhé.',
        'Bài viết đúng cái mình đang tìm luôn.',
        'Hẹn gặp mọi người ở thư viện tầng 2 chiều nay nhé!',
    ];
    $commentIds = [];
    for ($i = 0; $i < 80; $i++) {
        $postId = pick($postIds, $i);
        $authorId = pick($seedStudents, $i + 4);
        $isReply = ($i >= 45 && !empty($commentIds));
        $parentId = $isReply ? pick($commentIds, $i - 45) : null;
        $mentionId = $isReply ? pick($seedStudents, $i - 40) : null;
        $parentPostId = $postId;
        if ($parentId !== null) {
            $parentPostId = (int) $pdo->query("SELECT post_id FROM comment WHERE id = {$parentId}")->fetchColumn();
        }
        $pdo->prepare(
            'INSERT INTO comment (post_id, author_id, parent_comment_id, mentioned_account_id, content, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$parentPostId, $authorId, $parentId, $mentionId, pick($commentTexts, $i), daysAgo(40 - ($i % 35), 11, ($i * 3) % 60)]);
        if (!$isReply) {
            $commentIds[] = (int) $pdo->lastInsertId();
        }
    }

    $likePairs = [];
    for ($i = 0; $i < 90; $i++) {
        $aid = pick($seedStudents, $i);
        $pid = pick($postIds, $i * 3);
        $k = "{$aid}_{$pid}";
        if (isset($likePairs[$k])) continue;
        $likePairs[$k] = true;
        $pdo->prepare('INSERT INTO post_like (account_id, post_id, created_at) VALUES (?, ?, ?)')
            ->execute([$aid, $pid, daysAgo(30 - ($i % 25))]);
    }

    $savePairs = [];
    for ($i = 0; $i < 45; $i++) {
        $aid = pick($seedStudents, $i + 7);
        $pid = pick($postIds, $i * 2);
        $k = "{$aid}_{$pid}";
        if (isset($savePairs[$k])) continue;
        $savePairs[$k] = true;
        $pdo->prepare('INSERT INTO post_save (account_id, post_id, created_at) VALUES (?, ?, ?)')
            ->execute([$aid, $pid, daysAgo(20 - ($i % 18))]);
    }

    $friendPairs = [];
    for ($i = 0; $i < 35; $i++) {
        $u1 = $seedStudents[$i];
        $u2 = $seedStudents[($i + 1 + ($i % 5)) % count($seedStudents)];
        if ($u1 === $u2) continue;
        $lo = min($u1, $u2);
        $hi = max($u1, $u2);
        $k = "{$lo}_{$hi}";
        if (isset($friendPairs[$k])) continue;
        $friendPairs[$k] = true;
        $fSt = pick(['ACCEPTED', 'ACCEPTED', 'PENDING', 'CANCELLED'], $i);
        $pdo->prepare('INSERT INTO friendship (requester_id, receiver_id, status, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$u1, $u2, $fSt, daysAgo(45 - $i)]);
    }

    $chatLines = [
        'Chào bạn, tối nay nhóm mình họp lúc mấy giờ vậy?',
        'Tầm 19h30 gặp nhau ở thư viện tầng 2 nhé.',
        'Bạn gửi mình slide bài giảng buổi trước với được không?',
        'Mình vừa cập nhật xong phần giao diện rồi, bạn xem giúp nhé.',
        'OK bạn, mai mình mang giáo trình lên trả luôn.',
        'Cảm ơn bạn nhiều nha!',
    ];
    for ($i = 0; $i < 12; $i++) {
        $u1 = $seedStudents[$i];
        $u2 = $seedStudents[$i + 20];
        $pdo->prepare("INSERT INTO conversation (conversation_type, name) VALUES ('DIRECT', NULL)")->execute();
        $cid = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'MEMBER')")->execute([$cid, $u1]);
        $pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'MEMBER')")->execute([$cid, $u2]);
        for ($m = 0; $m < 6; $m++) {
            $sender = ($m % 2 === 0) ? $u1 : $u2;
            $isRecalled = ($m === 4 && $i % 3 === 0) ? 1 : 0;
            $pdo->prepare(
                "INSERT INTO message (conversation_id, sender_id, message_type, content, is_recalled, sent_at)
                 VALUES (?, ?, 'TEXT', ?, ?, ?)"
            )->execute([$cid, $sender, pick($chatLines, $i + $m), $isRecalled, daysAgo(15 - $i, 10 + $m, 12)]);
        }
    }

    $groupNames = ['Nhóm Đồ án Web PHP', 'Team Hackathon VKU', 'Hội ở KTX Khu B', 'CLB Đọc sách VKU'];
    foreach ($groupNames as $gi => $gn) {
        $pdo->prepare("INSERT INTO conversation (conversation_type, name) VALUES ('GROUP', ?)")->execute([$gn]);
        $cid = (int) $pdo->lastInsertId();
        $leader = $seedStudents[$gi * 5];
        $pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'LEADER')")->execute([$cid, $leader]);
        for ($mb = 1; $mb <= 4; $mb++) {
            $pdo->prepare("INSERT INTO conversation_member (conversation_id, account_id, member_role) VALUES (?, ?, 'MEMBER')")
                ->execute([$cid, $seedStudents[$gi * 5 + $mb]]);
        }
        for ($m = 0; $m < 8; $m++) {
            $sender = $seedStudents[$gi * 5 + ($m % 5)];
            $pdo->prepare(
                "INSERT INTO message (conversation_id, sender_id, message_type, content, is_recalled, sent_at)
                 VALUES (?, ?, 'TEXT', ?, 0, ?)"
            )->execute([$cid, $sender, pick($chatLines, $m + $gi), daysAgo(10 - $gi, 13, $m * 6)]);
        }
    }

    $taskTypesByField = [
        'PROCEDURE' => ['PROCEDURE_REQUEST'],
        'EVENT'     => ['ATTENDANCE'],
        'DORM'      => ['DORM_REGISTRATION', 'RESIDENCE_CHANGE'],
        'LIBRARY'   => ['BORROW_SLIP', 'EBOOK_REQUEST', 'CONTRIBUTION'],
        'MARKET'    => ['DISPUTE'],
        'FINANCE'   => ['TOP_UP', 'WITHDRAWAL', 'FUND_REQUEST'],
    ];
    $fields = array_keys($taskTypesByField);
    for ($i = 0; $i < 60; $i++) {
        $field = pick($fields, $i);
        $tType = pick($taskTypesByField[$field], $i);
        $st = pick(['OPEN', 'OPEN', 'CLAIMED', 'DONE', 'CANCELLED'], $i);
        $mgrId = ($st === 'OPEN') ? null : pick($managersByField[$field], $i);
        $claimedAt = ($st === 'OPEN') ? null : daysAgo(20 - ($i % 15), 9, 30);
        $pdo->prepare(
            'INSERT INTO task (manager_id, field, task_type, reference_id, status, claimed_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$mgrId, $field, $tType, $i + 1, $st, $claimedAt]);
    }

    $notifMessages = [
        'Yêu cầu thủ tục của bạn đã được tiếp nhận xử lý.',
        'Hóa đơn mới đã được tạo trong mục Ví và hóa đơn.',
        'Phiếu mượn sách thư viện của bạn sắp đến hạn trả.',
        'Bạn có lời mời kết bạn mới từ sinh viên cùng khóa.',
        'Đăng ký tham gia sự kiện đã được ghi nhận thành công.',
        'Có tin nhắn mới trong cuộc trò chuyện nhóm.',
    ];
    for ($i = 0; $i < 80; $i++) {
        $recipient = pick($seedStudents, $i);
        $pdo->prepare('INSERT INTO notification (recipient_id, content, created_at) VALUES (?, ?, ?)')
            ->execute([$recipient, pick($notifMessages, $i), daysAgo(30 - ($i % 28), 8 + ($i % 10), 5)]);
    }

    $reportTargets = [
        ['COMMUNITY', 'POST', $postIds[0]],
        ['COMMUNITY', 'COMMENT', $commentIds[0]],
        ['EVENT', 'EVENT', $eventIds[0]],
        ['LIBRARY', 'LIBRARY_MATERIAL', $allMatIds[0]],
        ['MARKET', 'PRODUCT', $productIds[0]],
        ['PROCEDURE', 'PROCEDURE', $procedureIds[0]],
        ['ACCOUNT', 'ACCOUNT', $seedStudents[55]],
    ];
    for ($i = 0; $i < 24; $i++) {
        $rt = pick($reportTargets, $i);
        $st = pick(['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'], $i);
        $handler = ($st === 'PENDING' || $st === 'CANCELLED') ? null : pick($allAdmins, $i);
        $pdo->prepare(
            'INSERT INTO report (reporter_id, handler_id, title, field, description, reported_type, reported_id, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            pick($seedStudents, $i), $handler,
            'Báo cáo nội dung cần kiểm tra #' . ($i + 1),
            $rt[0], 'Phát hiện nội dung có dấu hiệu không phù hợp quy định nhà trường.',
            $rt[1], $rt[2], $st, daysAgo(30 - $i),
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'SEED FAILED: ' . $e->getMessage() . "\n");
    exit(1);
}

$afterCounts = getTableCounts($pdo);
$totalBefore = 0;
$totalAfter = 0;
echo sprintf("%-30s %8s %8s %8s\n", 'TABLE', 'BEFORE', 'AFTER', 'ADDED');
echo str_repeat('-', 60) . "\n";
foreach ($afterCounts as $table => $after) {
    $before = $beforeCounts[$table] ?? 0;
    $diff = $after - $before;
    $totalBefore += $before;
    $totalAfter += $after;
    echo sprintf("%-30s %8d %8d %+8d\n", $table, $before, $after, $diff);
}
echo str_repeat('-', 60) . "\n";
echo sprintf("%-30s %8d %8d %+8d\n", 'TOTAL', $totalBefore, $totalAfter, $totalAfter - $totalBefore);
