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

final class StudentFinanceController extends Controller
{
    public function wallet(): void
    {
        (new DeadlineService())->releaseExpiredFundTransfers(7);

        $studentId = (int) Auth::id();
        $repo = new FinanceRepository();
        $wallet = $repo->findWalletByStudent($studentId);
        $walletId = (int) ($wallet['id'] ?? 0);

        $this->render('student/wallet', [
            'pageTitle'    => 'Ví và giao dịch – Mingu',
            'wallet'       => $wallet ?? ['balance' => 0],
            'transactions' => $walletId > 0 ? $repo->listWalletTransactions($walletId, 50) : [],
            'topUps'       => $walletId > 0 ? $repo->listTopUpsByWallet($walletId) : [],
            'withdrawals'  => $walletId > 0 ? $repo->listWithdrawalsByWallet($walletId) : [],
            'transfers'    => $repo->listIncomingTransfersForStudent($studentId),
            'invoices'     => $repo->listInvoicesByStudent($studentId),
            'bankQr'       => (array) app_config('bank_qr', []),
        ], 'app');
    }



    public function submitTopUp(): void
    {
        $studentId = (int) Auth::id();
        $amount = (float) ($_POST['amount'] ?? 0);
        $bankTxCode = (string) ($_POST['bank_transaction_code'] ?? '');

        if (!isset($_FILES['bill_image']) || !is_array($_FILES['bill_image'])) {
            self::flash('danger', 'Vui lòng tải ảnh chứng từ chuyển khoản.');
            $this->redirect('/sinh-vien/vi');
            return;
        }

        try {
            $billUrl = Uploader::store(
                $_FILES['bill_image'],
                'finance_bills',
                Uploader::IMAGE_TYPES,
                (int) app_config('upload.max_bytes', 5242880)
            );
        } catch (RuntimeException $e) {
            self::flash('danger', $e->getMessage());
            $this->redirect('/sinh-vien/vi');
            return;
        }

        $res = (new FinanceService())->submitTopUp($studentId, $amount, $bankTxCode, $billUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi yêu cầu nạp tiền. Vui lòng chờ quản lý tài chính duyệt.' : ($res['error'] ?? 'Lỗi gửi yêu cầu.'));
        $this->redirect('/sinh-vien/vi');
    }



    public function submitWithdrawal(): void
    {
        $studentId = (int) Auth::id();
        $qrUrl = null;
        if (isset($_FILES['qr_image']) && is_array($_FILES['qr_image']) && (int) ($_FILES['qr_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $qrUrl = Uploader::store(
                    $_FILES['qr_image'],
                    'finance_qr',
                    Uploader::IMAGE_TYPES,
                    (int) app_config('upload.max_bytes', 5242880)
                );
            } catch (RuntimeException $e) {
                self::flash('danger', $e->getMessage());
                $this->redirect('/sinh-vien/vi');
                return;
            }
        }

        $res = (new FinanceService())->submitWithdrawal($studentId, $_POST, $qrUrl);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã gửi yêu cầu rút tiền. Số dư ví đã được tạm trừ.' : ($res['error'] ?? 'Lỗi rút tiền.'));
        $this->redirect('/sinh-vien/vi');
    }



    public function confirmTransfer(string $id): void
    {
        $res = (new FinanceService())->releaseFundTransferEscrow((int) $id, (int) Auth::id(), false);
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Đã xác nhận nhận tiền vào ví thành công.' : ($res['error'] ?? 'Không thể xác nhận.'));
        $this->redirect('/sinh-vien/vi');
    }



    public function invoices(): void
    {
        $studentId = (int) Auth::id();
        $repo = new FinanceRepository();
        $this->render('student/invoices', [
            'pageTitle' => 'Hóa đơn – Mingu',
            'wallet'    => $repo->findWalletByStudent($studentId) ?? ['balance' => 0],
            'invoices'  => $repo->listInvoicesByStudent($studentId),
        ], 'app');
    }



    public function payInvoice(string $id): void
    {
        $res = (new FinanceService())->payInvoice((int) $id, (int) Auth::id());
        self::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Thanh toán hóa đơn thành công.' : ($res['error'] ?? 'Không thể thanh toán hóa đơn.'));
        $returnTo = str_contains((string) ($_POST['return_to'] ?? ''), '/sinh-vien/') ? (string) $_POST['return_to'] : '/sinh-vien/hoa-don';
        $this->redirect($returnTo);
    }
}
