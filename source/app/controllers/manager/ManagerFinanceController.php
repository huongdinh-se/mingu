<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Repositories\FinanceRepository;
use App\Services\DeadlineService;
use App\Services\FinanceService;
use RuntimeException;

final class ManagerFinanceController extends Controller
{
    public function index(): void
    {
        $deadline = new DeadlineService();
        $deadline->releaseExpiredTasks(2);
        $deadline->releaseExpiredFundTransfers(7);

        $repo = new FinanceRepository();
        $this->render('manager/finance', [
            'pageTitle'    => 'Quản lý tài chính – Mingu',
            'fund'         => $repo->findFund(FinanceService::FUND_ID) ?? ['balance' => 0],
            'fundTxs'      => $repo->listFundTransactions(FinanceService::FUND_ID, 40),
            'topUps'       => $repo->listTopUpsForManager(50),
            'withdrawals'  => $repo->listWithdrawalsForManager(50),
            'fundRequests' => $repo->listFundRequestsForManager(50),
            'students'     => $repo->listStudentsForTransfer(),
            'managerId'    => (int) Auth::id(),
        ], 'app');
    }



    public function reviewTopUp(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $reason = (string) ($_POST['reject_reason'] ?? '');
        $res = (new FinanceService())->reviewTopUp((int) $id, (int) Auth::id(), $approve, $reason);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt yêu cầu nạp tiền.' : 'Đã từ chối yêu cầu nạp tiền.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/tai-chinh');
    }



    public function reviewWithdrawal(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $reason = (string) ($_POST['reject_reason'] ?? '');
        $proofUrl = null;

        if ($approve && isset($_FILES['proof_image']) && is_array($_FILES['proof_image']) && (int) ($_FILES['proof_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $proofUrl = Uploader::store(
                    $_FILES['proof_image'],
                    'finance_proofs',
                    Uploader::IMAGE_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/quan-ly/tai-chinh');
                return;
            }
        }

        $res = (new FinanceService())->reviewWithdrawal((int) $id, (int) Auth::id(), $approve, $proofUrl, $reason);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt yêu cầu rút tiền.' : 'Đã từ chối và hoàn tiền vào ví sinh viên.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/tai-chinh');
    }



    public function createFundRequest(): void
    {
        $type = (string) ($_POST['request_type'] ?? '');
        $amount = (float) ($_POST['amount'] ?? 0);
        $evidenceUrl = null;

        if (isset($_FILES['evidence_image']) && is_array($_FILES['evidence_image']) && (int) ($_FILES['evidence_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $evidenceUrl = Uploader::store(
                    $_FILES['evidence_image'],
                    'finance_fund',
                    Uploader::IMAGE_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/quan-ly/tai-chinh');
                return;
            }
        }

        $res = (new FinanceService())->createFundRequest((int) Auth::id(), $type, $amount, $evidenceUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi yêu cầu quỹ. Chờ quản lý tài chính khác duyệt.' : ($res['error'] ?? 'Lỗi tạo yêu cầu quỹ.'));
        $this->redirect('/quan-ly/tai-chinh');
    }



    public function reviewFundRequest(string $id): void
    {
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $reason = (string) ($_POST['reject_reason'] ?? '');
        $res = (new FinanceService())->reviewFundRequest((int) $id, (int) Auth::id(), $approve, $reason);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($approve ? 'Đã duyệt yêu cầu quỹ.' : 'Đã từ chối yêu cầu quỹ.') : ($res['error'] ?? 'Lỗi xử lý.'));
        $this->redirect('/quan-ly/tai-chinh');
    }



    public function transferToStudent(): void
    {
        $studentId = (int) ($_POST['recipient_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $res = (new FinanceService())->transferFundToStudent((int) Auth::id(), $studentId, $amount);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã chuyển tiền từ quỹ sang giữ trung gian cho sinh viên.' : ($res['error'] ?? 'Lỗi chuyển tiền.'));
        $this->redirect('/quan-ly/tai-chinh');
    }
}
