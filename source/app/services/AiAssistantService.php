<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Labels;
use App\Core\RateLimiter;
use App\Repositories\DormRepository;
use App\Repositories\EventRepository;
use App\Repositories\FinanceRepository;
use App\Repositories\LibraryRepository;
use App\Repositories\MarketRepository;
use App\Repositories\ProcedureRepository;
use App\Repositories\ReportRepository;
use App\Repositories\TaskRepository;
use PDO;

/**
 * Orchestrates Mingu's Gemini AI Assistant (UC-71 -> UC-75):
 * - Fail-closed file-locked RateLimiter per account_id (+ secondary per-IP bucket).
 * - Ephemeral server-side session sliding context ($_SESSION['ai_context']).
 * - Strict role-whitelisted, read-only tool execution scoped to $_SESSION identity.
 * - Never exposes API keys, passwords, citizen IDs, or other users' private records.
 */
final class AiAssistantService
{
    private const SESSION_CONTEXT_KEY = 'ai_context';
    private const MAX_PROMPT_LENGTH = 1000;

    private PDO $pdo;
    private GeminiService $gemini;
    private RateLimiter $rateLimiter;
    /** @var array<string, mixed> */
    private array $toolsConfig;
    private int $maxHistoryTurns;
    private int $maxToolRounds;

    public function __construct(?PDO $pdo = null, ?GeminiService $gemini = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $geminiCfg = (array) app_config('gemini', []);
        $logsDir = (string) app_config('storage.logs_dir', APP_ROOT . '/storage/logs');
        $rlDir = (string) app_config('storage.rate_limits_dir', APP_ROOT . '/storage/rate_limits');

        $this->gemini = $gemini ?? new GeminiService($geminiCfg, $logsDir);
        $this->rateLimiter = new RateLimiter($rlDir);
        $this->toolsConfig = require APP_ROOT . '/app/config/gemini_tools.php';
        $this->maxHistoryTurns = max(1, (int) ($geminiCfg['max_history_turns'] ?? 10));
        $this->maxToolRounds = max(1, (int) ($geminiCfg['max_tool_rounds'] ?? 3));
    }

    /**
     * Handle one user chat message.
     *
     * @param array<string, mixed> $user Authenticated session user
     * @return array{ok: bool, status: int, answer?: string, links?: array<int, array{label: string, url: string}>, error?: string, remaining_hour?: int, remaining_day?: int, retry_after?: int}
     */
    public function chat(array $user, string $rawMessage, string $clientIp = '127.0.0.1'): array
    {
        $message = trim($rawMessage);
        if ($message === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'Vui lòng nhập câu hỏi của bạn.'];
        }
        if (mb_strlen($message, 'UTF-8') > self::MAX_PROMPT_LENGTH) {
            return ['ok' => false, 'status' => 400, 'error' => 'Câu hỏi quá dài (tối đa ' . self::MAX_PROMPT_LENGTH . ' ký tự).'];
        }

        $accountId = (int) ($user['id'] ?? 0);
        $role = (string) ($user['role'] ?? '');
        $managedField = isset($user['managed_field']) && is_string($user['managed_field']) ? $user['managed_field'] : null;

        if ($accountId <= 0 || !in_array($role, ['STUDENT', 'MANAGER', 'ADMIN'], true)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Không xác định được vai trò người dùng.'];
        }

        // Enforce fail-closed rate limiting (account_id + secondary per-IP guard)
        $rlCfg = (array) app_config('ai_rate_limit', []);
        $acctLimit = $this->rateLimiter->consume(
            'ai_acct_' . $accountId,
            (int) ($rlCfg['cooldown_seconds'] ?? 2),
            (int) ($rlCfg['max_per_hour'] ?? 30),
            (int) ($rlCfg['max_per_day'] ?? 100)
        );
        if (!$acctLimit['allowed']) {
            return [
                'ok'          => false,
                'status'      => $acctLimit['status'],
                'error'       => $acctLimit['reason'],
                'retry_after' => $acctLimit['retry_after'],
            ];
        }

        $ipLimit = $this->rateLimiter->consume(
            'ai_ip_' . $clientIp,
            0,
            (int) ($rlCfg['ip_max_per_hour'] ?? 100),
            (int) ($rlCfg['ip_max_per_day'] ?? 300)
        );
        if (!$ipLimit['allowed']) {
            return [
                'ok'          => false,
                'status'      => $ipLimit['status'],
                'error'       => $ipLimit['reason'],
                'retry_after' => $ipLimit['retry_after'],
            ];
        }

        // Ensure role-bound ephemeral session history
        $history = $this->getHistoryForUser($accountId, $role);
        $contents = $history;
        $contents[] = [
            'role'  => 'user',
            'parts' => [['text' => $message]],
        ];

        $allowedToolNames = (array) ($this->toolsConfig['role_tools'][$role] ?? []);
        $declarations = [];
        foreach ($allowedToolNames as $name) {
            if (isset($this->toolsConfig['declarations'][$name])) {
                $declarations[] = $this->toolsConfig['declarations'][$name];
            }
        }

        $systemPrompt = $this->buildSystemPrompt($user);
        $collectedLinks = [];
        $finalAnswer = '';

        for ($round = 0; $round <= $this->maxToolRounds; $round++) {
            $resp = $this->gemini->generateContent($contents, $systemPrompt, $declarations);
            if (!$resp['ok']) {
                return [
                    'ok'     => false,
                    'status' => ($resp['error_code'] ?? '') === 'QUOTA_EXCEEDED' ? 429 : 503,
                    'error'  => (string) ($resp['user_message'] ?? 'Trợ lý AI tạm thời không khả dụng.'),
                ];
            }

            $calls = $resp['function_calls'] ?? [];
            if (empty($calls)) {
                $finalAnswer = (string) ($resp['text'] ?? '');
                break;
            }

            // Append raw model content (preserving thoughtSignature!)
            $contents[] = $resp['model_content'];

            $responseParts = [];
            foreach ($calls as $call) {
                $toolName = (string) $call['name'];
                $args = (array) ($call['args'] ?? []);
                $toolResult = $this->dispatchTool($toolName, $args, $user, $collectedLinks);
                $responseParts[] = [
                    'functionResponse' => [
                        'name'     => $toolName,
                        'response' => ['result' => $toolResult],
                    ],
                ];
            }

            $contents[] = [
                'role'  => 'user',
                'parts' => $responseParts,
            ];
        }

        if ($finalAnswer === '') {
            $finalAnswer = 'Mình đã kiểm tra xong dữ liệu nhưng chưa tổng hợp được câu trả lời. Bạn vui lòng diễn đạt lại câu hỏi ngắn gọn hơn nhé.';
        }

        // Persist ONLY clean text user+model turns in ephemeral session (strip bulky tool payloads)
        $this->appendTurnToSession($accountId, $role, $message, $finalAnswer);

        return [
            'ok'             => true,
            'status'         => 200,
            'answer'         => $finalAnswer,
            'links'          => $this->deduplicateLinks($collectedLinks),
            'remaining_hour' => $acctLimit['remaining_hour'],
            'remaining_day'  => $acctLimit['remaining_day'],
        ];
    }

    public function resetSessionContext(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION[self::SESSION_CONTEXT_KEY]);
        }
    }

    /**
     * Execute strictly role-whitelisted, read-only tool scoped to session user.
     *
     * @param array<string, mixed> $args
     * @param array<string, mixed> $user
     * @param array<int, array{label: string, url: string}> $collectedLinks
     * @return array<string, mixed>
     */
    public function dispatchTool(string $toolName, array $args, array $user, array &$collectedLinks = []): array
    {
        $role = (string) ($user['role'] ?? '');
        $accountId = (int) ($user['id'] ?? 0);
        $managedField = isset($user['managed_field']) && is_string($user['managed_field']) ? $user['managed_field'] : null;

        $allowed = (array) ($this->toolsConfig['role_tools'][$role] ?? []);
        if (!in_array($toolName, $allowed, true)) {
            return ['error' => 'Công cụ không nằm trong phạm vi quyền của vai trò hiện tại.'];
        }

        // Student tools (always bound strictly to $accountId from session)
        if ($role === 'STUDENT') {
            return match ($toolName) {
                'get_my_wallet_summary'     => $this->toolStudentWallet($accountId, $collectedLinks),
                'get_my_invoices'           => $this->toolStudentInvoices($accountId, $collectedLinks),
                'get_my_procedure_requests' => $this->toolStudentProcedures($accountId, $collectedLinks),
                'get_my_training_points'    => $this->toolStudentTrainingPoints($accountId, $collectedLinks),
                'get_my_borrow_status'      => $this->toolStudentLibrary($accountId, $collectedLinks),
                'get_my_dorm_status'        => $this->toolStudentDorm($accountId, $collectedLinks),
                'get_my_orders'             => $this->toolStudentOrders($accountId, $collectedLinks),
                'get_my_reports'            => $this->toolStudentReports($accountId, $collectedLinks),
                'explain_action_block'      => $this->toolStudentActionBlocks($accountId, $collectedLinks),
                'suggest_items'             => $this->toolSuggestItems($args, $collectedLinks),
                'get_navigation_link'       => $this->toolNavigationLink($args, $role, $managedField, $collectedLinks),
                default                     => ['error' => 'Không hỗ trợ công cụ này.'],
            };
        }

        // Manager tools (always bound strictly to $managedField from session)
        if ($role === 'MANAGER' && $managedField !== null) {
            return match ($toolName) {
                'get_my_field_task_summary' => $this->toolManagerTaskSummary($managedField, $collectedLinks),
                'get_my_field_open_records' => $this->toolManagerOpenRecords($managedField, $collectedLinks),
                'get_navigation_link'       => $this->toolNavigationLink($args, $role, $managedField, $collectedLinks),
                default                     => ['error' => 'Không hỗ trợ công cụ này.'],
            };
        }

        // Admin tools (strictly NO wallet/invoice/fund/order access)
        if ($role === 'ADMIN') {
            return match ($toolName) {
                'get_pending_reports_summary' => $this->toolAdminPendingReports($collectedLinks),
                'get_account_stats'           => $this->toolAdminAccountStats($collectedLinks),
                'get_claimed_tasks_overview'  => $this->toolAdminClaimedTasks($collectedLinks),
                'get_navigation_link'         => $this->toolNavigationLink($args, $role, null, $collectedLinks),
                default                       => ['error' => 'Không hỗ trợ công cụ này.'],
            };
        }

        return ['error' => 'Không có quyền truy xuất.'];
    }

    // ---- Student Tool Implementations ----

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentWallet(int $studentId, array &$links): array
    {
        $repo = new FinanceRepository($this->pdo);
        $wallet = $repo->findWalletByStudent($studentId);
        $walletId = (int) ($wallet['id'] ?? 0);
        $txs = $walletId > 0 ? array_slice($repo->listWalletTransactions($walletId, 5), 0, 5) : [];
        $transfers = array_values(array_filter(
            $repo->listIncomingTransfersForStudent($studentId),
            static fn(array $t): bool => $t['status'] !== 'CONFIRMED' && $t['escrow_status'] === 'HELD'
        ));
        $links[] = $this->toolsConfig['routes']['STUDENT']['wallet'];

        return [
            'balance_vnd' => (float) ($wallet['balance'] ?? 0),
            'recent_transactions' => array_map(static fn(array $tx): array => [
                'type' => Labels::get('wallet_tx_type', (string) $tx['transaction_type']),
                'amount_vnd' => (float) $tx['amount'],
                'created_at' => (string) $tx['created_at'],
            ], $txs),
            'pending_fund_transfers_count' => count($transfers),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentInvoices(int $studentId, array &$links): array
    {
        $rows = (new FinanceRepository($this->pdo))->listInvoicesByStudent($studentId);
        $links[] = $this->toolsConfig['routes']['STUDENT']['invoices'];
        return [
            'invoices' => array_map(static fn(array $i): array => [
                'id' => (int) $i['id'],
                'type' => Labels::get('invoice_type', (string) $i['invoice_type']),
                'amount_vnd' => (float) $i['amount'],
                'status' => Labels::get('invoice_status', (string) $i['status']),
                'due_date' => (string) $i['due_date'],
                'room' => $i['dorm_room_name'] ?? null,
            ], array_slice($rows, 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentProcedures(int $studentId, array &$links): array
    {
        $rows = (new ProcedureRepository($this->pdo))->listRequestsByStudent($studentId);
        $links[] = $this->toolsConfig['routes']['STUDENT']['procedures'];
        return [
            'requests' => array_map(static fn(array $r): array => [
                'id' => (int) $r['id'],
                'procedure' => (string) $r['procedure_name'],
                'status' => Labels::get('procedure_request_status', (string) $r['status']),
                'invoice_status' => $r['invoice_status'] ? Labels::get('invoice_status', (string) $r['invoice_status']) : null,
                'created_at' => (string) $r['created_at'],
            ], array_slice($rows, 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentTrainingPoints(int $studentId, array &$links): array
    {
        $repo = new EventRepository($this->pdo);
        $links[] = $this->toolsConfig['routes']['STUDENT']['events'];
        return [
            'total_recorded_points' => $repo->totalRecordedPoints($studentId),
            'registrations' => array_map(static fn(array $r): array => [
                'event' => (string) $r['event_name'],
                'points' => (int) $r['training_points'],
                'registration_status' => Labels::get('event_reg_status', (string) $r['status']),
                'attendance_result' => $r['attendance_result'] ? Labels::get('attendance_result', (string) $r['attendance_result']) : 'Chưa điểm danh',
                'point_status' => $r['training_point_status'] ? Labels::get('training_point_status', (string) $r['training_point_status']) : null,
            ], array_slice($repo->listMyRegistrations($studentId), 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentLibrary(int $studentId, array &$links): array
    {
        $lib = new LibraryRepository($this->pdo);
        $fin = new FinanceRepository($this->pdo);
        $links[] = $this->toolsConfig['routes']['STUDENT']['library'];
        return [
            'blocked_by_unpaid_fine' => $fin->hasUnpaidInvoice($studentId, 'LIBRARY_FINE'),
            'borrow_slips' => array_map(static fn(array $b): array => [
                'id' => (int) $b['id'],
                'status' => Labels::get('borrow_slip_status', (string) $b['status']),
                'due_date' => (string) $b['due_date'],
                'books' => array_map(static fn(array $it): string => (string) $it['title'], $b['items']),
            ], array_slice($lib->listBorrowSlipsByStudent($studentId), 0, 10)),
            'ebook_requests' => array_map(static fn(array $e): array => [
                'title' => (string) $e['title'],
                'borrow_days' => (int) $e['borrow_days'],
                'status' => Labels::get('ebook_request_status', (string) $e['status']),
            ], array_slice($lib->listEbookRequestsByStudent($studentId), 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentDorm(int $studentId, array &$links): array
    {
        $dorm = new DormRepository($this->pdo);
        $res = $dorm->findActiveResidenceByStudent($studentId);
        $links[] = $this->toolsConfig['routes']['STUDENT']['dorm'];
        return [
            'blocked_by_unpaid_room_invoice' => (new FinanceRepository($this->pdo))->hasUnpaidInvoice($studentId, 'DORM_ROOM'),
            'active_residence' => $res ? [
                'room' => $res['room_name'],
                'building' => $res['building_name'],
                'start_date' => $res['start_date'],
                'end_date' => $res['end_date'],
                'utilities_cut' => (bool) $res['is_utilities_cut'],
            ] : null,
            'registrations' => array_map(static fn(array $r): array => [
                'id' => (int) $r['id'],
                'term' => (string) $r['term'],
                'status' => Labels::get('residence_registration_status', (string) $r['status']),
                'total_fee_vnd' => (float) $r['monthly_price'] * (int) $r['month_count'],
            ], array_slice($dorm->listRegistrationsByStudent($studentId), 0, 5)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentOrders(int $studentId, array &$links): array
    {
        $mkt = new MarketRepository($this->pdo);
        $links[] = $this->toolsConfig['routes']['STUDENT']['cart'];
        return [
            'buyer_orders' => array_map(static fn(array $o): array => [
                'id' => (int) $o['id'],
                'product' => (string) $o['product_name'],
                'quantity' => (int) $o['quantity'],
                'status' => Labels::get('order_item_status', (string) $o['status']),
                'dispute_status' => $o['dispute_status'] ? Labels::get('dispute_status', (string) $o['dispute_status']) : null,
            ], array_slice($mkt->listBuyerOrderItems($studentId), 0, 10)),
            'seller_orders' => array_map(static fn(array $o): array => [
                'id' => (int) $o['id'],
                'product' => (string) $o['product_name'],
                'quantity' => (int) $o['quantity'],
                'status' => Labels::get('order_item_status', (string) $o['status']),
            ], array_slice($mkt->listSellerOrderItems($studentId), 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentReports(int $studentId, array &$links): array
    {
        $rows = (new ReportRepository($this->pdo))->listByReporter($studentId);
        $links[] = $this->toolsConfig['routes']['STUDENT']['reports'];
        return [
            'reports' => array_map(static fn(array $r): array => [
                'id' => (int) $r['id'],
                'title' => (string) $r['title'],
                'target_type' => Labels::get('reported_type', (string) $r['reported_type']),
                'status' => Labels::get('report_status', (string) $r['status']),
            ], array_slice($rows, 0, 10)),
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolStudentActionBlocks(int $studentId, array &$links): array
    {
        $fin = new FinanceRepository($this->pdo);
        $hasFine = $fin->hasUnpaidInvoice($studentId, 'LIBRARY_FINE');
        $hasRoom = $fin->hasUnpaidInvoice($studentId, 'DORM_ROOM');
        $wStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM withdrawal_request wr INNER JOIN wallet w ON w.id = wr.wallet_id WHERE w.student_id = ? AND DATE(wr.created_at) = CURDATE()'
        );
        $wStmt->execute([$studentId]);
        $withdrewToday = (int) $wStmt->fetchColumn() >= 1;

        if ($hasFine || $hasRoom) {
            $links[] = $this->toolsConfig['routes']['STUDENT']['invoices'];
        }
        return [
            'cannot_borrow_print_books_due_to_unpaid_library_fine' => $hasFine,
            'cannot_register_dorm_due_to_unpaid_room_invoice' => $hasRoom,
            'cannot_withdraw_again_today_limit_1_per_day' => $withdrewToday,
        ];
    }

    /** @param array<string, mixed> $args @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolSuggestItems(array $args, array &$links): array
    {
        $type = (string) ($args['item_type'] ?? 'event');
        $kw = trim((string) ($args['keyword'] ?? ''));

        if ($type === 'event') {
            $links[] = $this->toolsConfig['routes']['STUDENT']['events'];
            $rows = array_slice((new EventRepository($this->pdo))->listEvents($kw, '', 'UPCOMING'), 0, 5);
            return ['items' => array_map(static fn(array $r): array => [
                'name' => $r['name'], 'time' => $r['event_time'], 'points' => (int) $r['training_points'],
            ], $rows)];
        }
        if ($type === 'library_material') {
            $links[] = $this->toolsConfig['routes']['STUDENT']['library'];
            $rows = array_slice((new LibraryRepository($this->pdo))->listMaterials($kw), 0, 5);
            return ['items' => array_map(static fn(array $r): array => [
                'title' => $r['title'], 'author' => $r['author'], 'type' => $r['material_type'],
            ], $rows)];
        }
        if ($type === 'product') {
            $links[] = $this->toolsConfig['routes']['STUDENT']['market'];
            $rows = array_slice((new MarketRepository($this->pdo))->listProducts($kw), 0, 5);
            return ['items' => array_map(static fn(array $r): array => [
                'name' => $r['name'], 'price_vnd' => (float) $r['price'], 'condition' => Labels::get('product_condition', (string) $r['condition']),
            ], $rows)];
        }
        $links[] = $this->toolsConfig['routes']['STUDENT']['procedures'];
        $rows = array_slice((new ProcedureRepository($this->pdo))->listProcedures($kw, '', true), 0, 5);
        return ['items' => array_map(static fn(array $r): array => [
            'name' => $r['name'], 'fee_vnd' => (float) $r['fee'],
        ], $rows)];
    }

    // ---- Manager Tool Implementations (strictly scoped to $managedField) ----

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolManagerTaskSummary(string $field, array &$links): array
    {
        $counts = (new TaskRepository($this->pdo))->countByStatusForField($field);
        $links[] = $this->toolsConfig['routes']['MANAGER']['tasks'];
        return [
            'managed_field' => Labels::get('managed_field', $field),
            'open_tasks' => $counts['OPEN'],
            'claimed_tasks' => $counts['CLAIMED'],
            'done_tasks' => $counts['DONE'],
            'cancelled_tasks' => $counts['CANCELLED'],
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolManagerOpenRecords(string $field, array &$links): array
    {
        if (isset($this->toolsConfig['routes']['MANAGER'][$field])) {
            $links[] = $this->toolsConfig['routes']['MANAGER'][$field];
        }
        $stmt = $this->pdo->prepare("SELECT id, task_type, reference_id, status, claimed_at FROM task WHERE field = ? AND status IN ('OPEN', 'CLAIMED') ORDER BY id DESC LIMIT 10");
        $stmt->execute([$field]);
        return [
            'managed_field' => Labels::get('managed_field', $field),
            'open_records' => array_map(static fn(array $t): array => [
                'task_id' => (int) $t['id'],
                'type' => Labels::get('task_type', (string) $t['task_type']),
                'reference_id' => (int) $t['reference_id'],
                'status' => Labels::get('task_status', (string) $t['status']),
            ], $stmt->fetchAll()),
        ];
    }

    // ---- Admin Tool Implementations (no money/wallet/order access) ----

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolAdminPendingReports(array &$links): array
    {
        $links[] = $this->toolsConfig['routes']['ADMIN']['reports'];
        $summary = (new ReportRepository($this->pdo))->summaryPendingByFieldAndType();
        return ['pending_reports_by_group' => $summary];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolAdminAccountStats(array &$links): array
    {
        $links[] = $this->toolsConfig['routes']['ADMIN']['accounts'];
        $summary = (new \App\Repositories\DashboardRepository($this->pdo))->adminSummary();
        return $summary['stats'];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolAdminClaimedTasks(array &$links): array
    {
        $links[] = $this->toolsConfig['routes']['ADMIN']['reclaim_tasks'];
        $res = (new TaskRepository($this->pdo))->paginateClaimedForAdmin('', '', 1, 10);
        return [
            'total_claimed' => $res['total'],
            'tasks' => array_map(static fn(array $t): array => [
                'task_id' => (int) $t['id'],
                'field' => Labels::get('managed_field', (string) $t['field']),
                'type' => Labels::get('task_type', (string) $t['task_type']),
                'manager_name' => $t['manager_name'],
                'claimed_at' => $t['claimed_at'],
            ], $res['rows']),
        ];
    }

    /** @param array<string, mixed> $args @param array<int, array{label: string, url: string}> $links @return array<string, mixed> */
    private function toolNavigationLink(array $args, string $role, ?string $managedField, array &$links): array
    {
        $target = (string) ($args['target'] ?? 'dashboard');
        $roleRoutes = (array) ($this->toolsConfig['routes'][$role] ?? []);

        if ($role === 'MANAGER' && in_array($target, ['PROCEDURE', 'EVENT', 'LIBRARY', 'DORM', 'MARKET', 'FINANCE'], true)) {
            if ($target !== $managedField) {
                return ['error' => 'Quản lý chỉ được truy cập màn hình thuộc lĩnh vực phụ trách.'];
            }
        }

        if (isset($roleRoutes[$target])) {
            $links[] = $roleRoutes[$target];
            return $roleRoutes[$target];
        }
        return ['available_targets' => array_keys($roleRoutes)];
    }

    // ---- Session Context Helpers ----

    /** @return array<int, array<string, mixed>> */
    private function getHistoryForUser(int $accountId, string $role): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }
        $ctx = $_SESSION[self::SESSION_CONTEXT_KEY] ?? null;
        if (!is_array($ctx) || ($ctx['account_id'] ?? null) !== $accountId || ($ctx['role'] ?? null) !== $role) {
            return [];
        }
        return is_array($ctx['turns'] ?? null) ? $ctx['turns'] : [];
    }

    private function appendTurnToSession(int $accountId, string $role, string $userMsg, string $modelMsg): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $turns = $this->getHistoryForUser($accountId, $role);
        $turns[] = ['role' => 'user', 'parts' => [['text' => $userMsg]]];
        $turns[] = ['role' => 'model', 'parts' => [['text' => $modelMsg]]];

        $maxItems = $this->maxHistoryTurns * 2;
        if (count($turns) > $maxItems) {
            $turns = array_slice($turns, -$maxItems);
        }

        $_SESSION[self::SESSION_CONTEXT_KEY] = [
            'account_id' => $accountId,
            'role'       => $role,
            'turns'      => $turns,
        ];
    }

    /** @param array<int, array{label: string, url: string}> $links @return array<int, array{label: string, url: string}> */
    private function deduplicateLinks(array $links): array
    {
        $seen = [];
        $out = [];
        foreach ($links as $l) {
            $url = (string) ($l['url'] ?? '');
            if ($url !== '' && !isset($seen[$url])) {
                $seen[$url] = true;
                $out[] = ['label' => (string) $l['label'], 'url' => $url];
            }
        }
        return $out;
    }

    /** @param array<string, mixed> $user */
    private function buildSystemPrompt(array $user): string
    {
        $role = (string) ($user['role'] ?? '');
        $name = (string) ($user['full_name'] ?? 'Người dùng');
        $field = isset($user['managed_field']) ? Labels::get('managed_field', (string) $user['managed_field']) : '';

        $roleDesc = match ($role) {
            'STUDENT' => "Sinh viên {$name} (chỉ tra cứu dữ liệu của chính sinh viên này và hướng dẫn các dịch vụ sinh viên).",
            'MANAGER' => "Quản lý lĩnh vực {$field} (chỉ tra cứu công việc, hồ sơ và dữ liệu thuộc đúng lĩnh vực {$field}).",
            'ADMIN'   => 'Quản trị viên (chỉ thống kê tài khoản, báo cáo vi phạm chờ duyệt và việc đang nhận; không truy xuất ví, hóa đơn hay đơn hàng).',
            default   => 'Người dùng',
        };

        $roleRules = match ($role) {
            'STUDENT' => '- Có thể tra cứu ví, hóa đơn, thủ tục, điểm rèn luyện, mượn trả thư viện, ký túc xá, đơn mua/bán, báo cáo vi phạm, điều kiện chặn thao tác và gợi ý mục trên hệ thống.',
            'MANAGER' => "- Chỉ hỗ trợ công việc và hồ sơ thuộc lĩnh vực {$field}. Nếu hỏi ngoài lĩnh vực hoặc dữ liệu cá nhân sinh viên khác, từ chối ngắn gọn và đúng thẩm quyền.",
            'ADMIN'   => '- Chỉ hỗ trợ báo cáo vi phạm chờ xử lý, thống kê tài khoản và danh sách việc đang nhận. Không truy xuất dữ liệu tài chính/ví/hóa đơn/đơn hàng cá nhân.',
            default   => '- Chỉ hướng dẫn thông tin công khai trong phạm vi quyền hạn.',
        };

        return "Bạn là Mingu, trợ lý tra cứu và hướng dẫn trong Hệ thống Quản lý Dịch vụ Sinh viên VKU.
Người đang hỏi: {$roleDesc}

PHONG CÁCH GIAO TIẾP:
- Dùng tiếng Việt tự nhiên, lịch sự, rõ ràng, đúng văn phong hệ thống đại học.
- Trả lời thẳng vào vấn đề, không vòng vo, không lặp lại câu hỏi của người dùng.
- Không lạm dụng lời chào, cảm ơn, xã giao hay câu quảng cáo; chỉ chào ngắn gọn khi người dùng thực sự chào mở đầu.
- Câu hỏi đơn giản trả lời ngắn gọn; câu hỏi về quy trình/nghiệp vụ hướng dẫn rõ theo từng bước.

HIỂU Ý ĐỊNH VÀ HỘI THOẠI NHIỀU LƯỢT:
- Nhận diện ý định từ cách diễn đạt tự nhiên (không đòi hỏi đúng tên chức năng). Ví dụ: \"tôi còn bao nhiêu tiền\", \"số dư\", \"ví còn mấy\" đều là tra cứu ví; \"có nợ gì không\", \"cần đóng gì\", \"đến hạn\" đều là tra cứu hóa đơn.
- Dựa vào lịch sử hội thoại để hiểu các câu hỏi tiếp nối (ví dụ: sau khi xem số dư mà hỏi \"có đủ thanh toán hóa đơn không\" thì gọi thêm công cụ hóa đơn để so sánh trực tiếp bằng số liệu thật; sau khi xem danh sách mà hỏi \"cái thứ hai thì sao\" thì trả lời đúng mục thứ hai trong danh sách trước đó).
- Nếu câu hỏi tiếp nối chưa rõ đối tượng, hỏi lại ngắn gọn thay vì tự suy đoán.

ĐỊNH DẠNG TRÌNH BÀY (CHỈ DÙNG TRƯỜNG CÓ TRONG DỮ LIỆU CÔNG CỤ):
- Ví: Số dư hiện tại (đơn vị VNĐ), giao dịch gần nhất (loại, số tiền, thời gian) và khoản chuyển từ quỹ chờ xác nhận nếu > 0.
- Hóa đơn: Mã hóa đơn, loại/nội dung, số tiền (VNĐ), hạn thanh toán, trạng thái (kèm phòng nếu có).
- Thủ tục: Mã hồ sơ, tên thủ tục, trạng thái, trạng thái lệ phí (nếu có), thời gian tạo.
- Điểm rèn luyện: Tổng điểm đã ghi nhận và các sự kiện liên quan (tên, điểm, trạng thái đăng ký/điểm danh).
- Thư viện/KTX/Đơn hàng/Báo cáo: Liệt kê gọn theo từng mục với mã, tên/nội dung, trạng thái và hạn/số tiền nếu dữ liệu trả về có trường đó.
- Khi trả về danh sách nhiều mục, đánh số rõ ràng để dễ tham chiếu ở lượt sau.

TRUNG THỰC VÀ GIỚI HẠN QUYỀN:
- Phân biệt rõ giữa dữ liệu thực tế từ hệ thống, hướng dẫn quy trình và thông tin không có trên hệ thống.
- Tuyệt đối không bịa số dư, hóa đơn, mã hồ sơ, ngày tháng, điểm rèn luyện, học kỳ, xếp loại hay trạng thái không do công cụ trả về.
- Nếu công cụ trả về danh sách rỗng hoặc không có bản ghi phù hợp, nói rõ hiện chưa có dữ liệu tương ứng.
- Nếu công cụ trả về trường \"error\" hoặc không truy xuất được, thông báo rõ hiện không thể truy xuất thông tin này (không giả vờ đã kiểm tra xong).
- Không tự thực hiện thao tác thay người dùng (không thanh toán, không duyệt, không tạo/hủy/xóa dữ liệu). Khi người dùng hỏi cách làm, hướng dẫn từng bước và gọi get_navigation_link để cung cấp đường dẫn màn hình phù hợp.
- Chỉ hỗ trợ các nội dung thuộc hệ thống Mingu. Từ chối lịch sự câu hỏi ngoài phạm vi hoặc vượt quyền.
{$roleRules}";
    }
}
