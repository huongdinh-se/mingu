<?php
declare(strict_types=1);

namespace App\Core;

final class Labels
{
    public const MAP = [
        'account_status' => [
            'ACTIVE' => 'Hoạt động',
            'LOCKED' => 'Khóa',
        ],
        'study_status' => [
            'STUDYING'  => 'Đang học',
            'DEFERRED'  => 'Bảo lưu',
            'DROPPED'   => 'Thôi học',
            'GRADUATED' => 'Đã tốt nghiệp',
        ],
        'role' => [
            'STUDENT' => 'Sinh viên',
            'MANAGER' => 'Quản lý',
            'ADMIN'   => 'Quản trị viên',
        ],
        'managed_field' => [
            'PROCEDURE' => 'Hồ sơ thủ tục',
            'EVENT'     => 'Sự kiện',
            'DORM'      => 'Ký túc xá',
            'LIBRARY'   => 'Thư viện',
            'MARKET'    => 'Mua bán',
            'FINANCE'   => 'Tài chính',
        ],
        'task_type' => [
            'PROCEDURE_REQUEST' => 'Yêu cầu thủ tục',
            'ATTENDANCE'        => 'Điểm danh',
            'DORM_REGISTRATION' => 'Đăng ký lưu trú',
            'RESIDENCE_CHANGE'  => 'Thay đổi lưu trú',
            'BORROW_SLIP'       => 'Phiếu mượn',
            'EBOOK_REQUEST'     => 'Mượn tài liệu điện tử',
            'CONTRIBUTION'      => 'Đóng góp tài liệu',
            'TOP_UP'            => 'Nạp ví',
            'WITHDRAWAL'        => 'Rút ví',
            'FUND_REQUEST'      => 'Yêu cầu quỹ',
            'DISPUTE'           => 'Tranh chấp',
        ],
        'task_status' => [
            'OPEN'      => 'Chờ nhận',
            'CLAIMED'   => 'Đã nhận',
            'DONE'      => 'Đã xử lý',
            'CANCELLED' => 'Đã hủy',
        ],
        'report_field' => [
            'PROCEDURE' => 'Hồ sơ thủ tục',
            'EVENT'     => 'Sự kiện',
            'DORM'      => 'Ký túc xá',
            'LIBRARY'   => 'Thư viện',
            'MARKET'    => 'Mua bán',
            'FINANCE'   => 'Tài chính',
            'COMMUNITY' => 'Cộng đồng',
            'ACCOUNT'   => 'Tài khoản',
        ],
        'reported_type' => [
            'POST'             => 'Bài viết',
            'COMMENT'          => 'Bình luận',
            'EVENT_REVIEW'     => 'Đánh giá sự kiện',
            'MATERIAL_REVIEW'  => 'Đánh giá tài liệu',
            'PRODUCT_REVIEW'   => 'Đánh giá sản phẩm',
            'PRODUCT'          => 'Sản phẩm',
            'LIBRARY_MATERIAL' => 'Tài liệu',
            'EVENT'            => 'Sự kiện',
            'PROCEDURE'        => 'Thủ tục',
            'ACCOUNT'          => 'Tài khoản',
        ],
        'report_status' => [
            'PENDING'   => 'Đang xét duyệt',
            'APPROVED'  => 'Đã duyệt',
            'REJECTED'  => 'Từ chối',
            'CANCELLED' => 'Đã hủy',
        ],
        'wallet_tx_type' => [
            'TOP_UP'          => 'Nạp tiền',
            'WITHDRAW'        => 'Rút tiền',
            'WITHDRAW_REFUND' => 'Hoàn tiền rút',
            'INVOICE_PAYMENT' => 'Thanh toán hóa đơn',
            'INVOICE_REFUND'  => 'Hoàn hóa đơn',
            'ORDER_HOLD'      => 'Giữ tiền mua hàng',
            'ORDER_PAYOUT'    => 'Nhận tiền bán hàng',
            'ORDER_REFUND'    => 'Hoàn tiền mua hàng',
            'FUND_TRANSFER'   => 'Nhận tiền từ quỹ',
            'REVERSAL_CREDIT' => 'Đảo ngược (cộng)',
            'REVERSAL_DEBIT'  => 'Đảo ngược (trừ)',
        ],
        'approval_status' => [
            'PENDING'  => 'Chờ duyệt',
            'APPROVED' => 'Đã duyệt',
            'REJECTED' => 'Từ chối',
        ],
        'invoice_type' => [
            'LIBRARY_FINE'  => 'Phạt thư viện',
            'PROCEDURE_FEE' => 'Lệ phí thủ tục',
            'DORM_ROOM'     => 'Tiền phòng',
            'UTILITY'       => 'Điện nước',
        ],
        'invoice_status' => [
            'UNPAID'    => 'Chưa thanh toán',
            'PAID'      => 'Đã thanh toán',
            'CANCELLED' => 'Đã hủy',
        ],
        'fund_tx_type' => [
            'INCOME'  => 'Ghi thu',
            'EXPENSE' => 'Ghi chi',
        ],
        'fund_request_type' => [
            'DEPOSIT'  => 'Nạp quỹ',
            'WITHDRAW' => 'Rút quỹ',
            'TRANSFER' => 'Chuyển cho sinh viên',
        ],
        'fund_request_status' => [
            'PENDING'   => 'Chờ duyệt',
            'APPROVED'  => 'Đã duyệt',
            'REJECTED'  => 'Từ chối',
            'CONFIRMED' => 'Sinh viên đã nhận',
        ],
        'escrow_status' => [
            'HELD'     => 'Đang giữ',
            'RELEASED' => 'Đã chuyển cho người nhận',
            'RETURNED' => 'Đã hoàn trả',
        ],
        'procedure_status' => [
            'ACTIVE'  => 'Đang áp dụng',
            'STOPPED' => 'Đã dừng',
        ],
        'procedure_request_status' => [
            'PENDING'    => 'Chờ tiếp nhận',
            'PROCESSING' => 'Đang xử lý',
            'COMPLETED'  => 'Hoàn thành',
            'REJECTED'   => 'Từ chối',
            'CANCELLED'  => 'Đã hủy',
        ],
        'event_type' => [
            'SEMINAR'         => 'Hội thảo',
            'CONTEST'         => 'Cuộc thi',
            'EXTRACURRICULAR' => 'Ngoại khóa',
            'ARTS'            => 'Văn nghệ',
            'SPORTS'          => 'Thể thao',
            'VOLUNTEER'       => 'Tình nguyện',
            'ACADEMIC'        => 'Học thuật',
            'CLUB'            => 'Câu lạc bộ',
            'FESTIVAL'        => 'Lễ hội',
            'ORIENTATION'     => 'Định hướng sinh viên',
        ],
        'event_format' => [
            'OFFLINE' => 'Trực tiếp',
            'ONLINE'  => 'Trực tuyến',
            'HYBRID'  => 'Kết hợp',
        ],
        'event_status' => [
            'UPCOMING'  => 'Sắp diễn ra',
            'ONGOING'   => 'Đang diễn ra',
            'ENDED'     => 'Đã kết thúc',
            'CANCELLED' => 'Đã hủy',
        ],
        'event_reg_status' => [
            'REGISTERED' => 'Đã đăng ký',
            'CANCELLED'  => 'Đã hủy',
        ],
        'attendance_result' => [
            'PENDING' => 'Chờ xác nhận',
            'PRESENT' => 'Có mặt',
            'ABSENT'  => 'Vắng mặt',
        ],
        'training_point_status' => [
            'PENDING'  => 'Chờ xác nhận',
            'RECORDED' => 'Đã ghi nhận',
            'REJECTED' => 'Từ chối',
        ],
        'material_category' => [
            'IT'                   => 'Công nghệ thông tin',
            'AI'                   => 'Trí tuệ nhân tạo',
            'COMPUTER_ENGINEERING' => 'Kỹ thuật máy tính',
            'ART_DESIGN'           => 'Thiết kế mỹ thuật',
            'DIGITAL_ECONOMY'      => 'Kinh tế số',
            'FOREIGN_LANGUAGE'     => 'Ngoại ngữ',
            'BASIC_SCIENCE'        => 'Khoa học cơ bản',
            'SOFT_SKILL'           => 'Kỹ năng mềm',
            'STARTUP'              => 'Khởi nghiệp',
            'PSYCHOLOGY'           => 'Tâm lý học',
            'LITERATURE'           => 'Văn học',
            'LAW'                  => 'Pháp luật',
            'REFERENCE'            => 'Tham khảo',
            'OTHER'                => 'Khác',
        ],
        'material_language' => [
            'VI'    => 'Tiếng Việt',
            'EN'    => 'Anh',
            'JA'    => 'Nhật',
            'ZH'    => 'Trung',
            'KO'    => 'Hàn',
            'FR'    => 'Pháp',
            'DE'    => 'Đức',
            'RU'    => 'Nga',
            'ES'    => 'Tây Ban Nha',
            'IT'    => 'Ý',
            'TH'    => 'Thái',
            'OTHER' => 'Khác',
        ],
        'material_status' => [
            'AVAILABLE'   => 'Đang khả dụng',
            'UNAVAILABLE' => 'Ngừng khả dụng',
        ],
        'print_condition' => [
            'GOOD'    => 'Tốt',
            'DAMAGED' => 'Hư hỏng',
            'LOST'    => 'Mất',
        ],
        'access_type' => [
            'FREE'       => 'Đọc miễn phí',
            'RESTRICTED' => 'Cần quyền truy cập',
        ],
        'borrow_slip_status' => [
            'PENDING'   => 'Chờ duyệt',
            'BORROWING' => 'Đang mượn',
            'RETURNED'  => 'Đã trả',
            'OVERDUE'   => 'Quá hạn',
            'CANCELLED' => 'Đã hủy',
        ],
        'ebook_request_status' => [
            'PENDING'   => 'Chờ duyệt',
            'BORROWING' => 'Đang mượn',
            'RETURNED'  => 'Đã trả',
            'REJECTED'  => 'Từ chối',
            'EXPIRED'   => 'Đã hết hạn',
        ],
        'dorm_structure_status' => [
            'ACTIVE'      => 'Đang hoạt động',
            'MAINTENANCE' => 'Đang bảo trì',
            'INACTIVE'    => 'Ngừng hoạt động',
        ],
        'dorm_gender' => [
            'MALE'   => 'Nam',
            'FEMALE' => 'Nữ',
        ],
        'dorm_standard' => [
            'STANDARD'  => 'Tiêu chuẩn',
            'REPAINTED' => 'Sơn mới',
            'NEW_AREA'  => 'Khu mới',
        ],
        'dorm_room_status' => [
            'AVAILABLE'   => 'Còn chỗ',
            'FULL'        => 'Đã đầy',
            'MAINTENANCE' => 'Đang bảo trì',
            'INACTIVE'    => 'Ngừng hoạt động',
        ],
        'bed_type' => [
            'SINGLE' => 'Giường đơn',
            'LOWER'  => 'Tầng dưới',
            'UPPER'  => 'Tầng trên',
        ],
        'bed_status' => [
            'VACANT'      => 'Trống',
            'OCCUPIED'    => 'Đang sử dụng',
            'MAINTENANCE' => 'Bảo trì',
        ],
        'residence_registration_status' => [
            'PENDING'          => 'Đang xét duyệt',
            'NEED_SUPPLEMENT'  => 'Yêu cầu bổ sung',
            'AWAITING_PAYMENT' => 'Chờ thanh toán',
            'APPROVED'         => 'Đã duyệt',
            'REJECTED'         => 'Từ chối',
            'CANCELLED'        => 'Đã hủy',
        ],
        'residence_status' => [
            'ACTIVE'   => 'Đang lưu trú',
            'EXPIRING' => 'Sắp hết hạn',
            'ENDED'    => 'Đã kết thúc',
        ],
        'residence_change_type' => [
            'EXTEND'    => 'Gia hạn',
            'TRANSFER'  => 'Chuyển phòng',
            'TERMINATE' => 'Chấm dứt',
        ],
        'residence_change_status' => [
            'PENDING'          => 'Chờ duyệt',
            'AWAITING_PAYMENT' => 'Chờ thanh toán',
            'APPROVED'         => 'Đã duyệt',
            'REJECTED'         => 'Từ chối',
            'CANCELLED'        => 'Đã hủy',
        ],
        'post_type' => [
            'STUDY'           => 'Học tập',
            'JOB'             => 'Việc làm',
            'DORM'            => 'Ký túc xá',
            'RENTAL'          => 'Nhà trọ',
            'LOST_FOUND'      => 'Tìm đồ thất lạc',
            'EXTRACURRICULAR' => 'Ngoại khóa',
            'SHARING'         => 'Tâm sự',
            'OTHER'           => 'Khác',
        ],
        'post_visibility' => [
            'PUBLIC'  => 'Công khai',
            'FRIENDS' => 'Bạn bè',
        ],
        'post_status' => [
            'VISIBLE' => 'Đang hiển thị',
            'HIDDEN'  => 'Đã ẩn',
            'DELETED' => 'Đã xóa',
        ],
        'friendship_status' => [
            'PENDING'   => 'Chờ xác nhận',
            'ACCEPTED'  => 'Đã kết bạn',
            'CANCELLED' => 'Đã hủy',
        ],
        'conversation_type' => [
            'DIRECT' => 'Cá nhân',
            'GROUP'  => 'Nhóm',
        ],
        'member_role' => [
            'LEADER' => 'Trưởng nhóm',
            'MEMBER' => 'Thành viên',
        ],
        'message_type' => [
            'TEXT'  => 'Văn bản',
            'IMAGE' => 'Hình ảnh',
            'FILE'  => 'Tệp',
        ],
        'product_category' => [
            'ELECTRONICS'   => 'Điện tử',
            'COMPONENT'     => 'Linh kiện',
            'BOOK'          => 'Sách',
            'STUDY'         => 'Học tập',
            'HOUSEHOLD'     => 'Gia dụng',
            'FURNITURE'     => 'Nội thất',
            'FASHION'       => 'Thời trang',
            'VEHICLE'       => 'Xe cộ',
            'ENTERTAINMENT' => 'Giải trí',
            'EVENT'         => 'Sự kiện',
            'PROP'          => 'Đạo cụ',
            'SOUVENIR'      => 'Lưu niệm',
            'OTHER'         => 'Khác',
        ],
        'product_condition' => [
            'NEW'     => 'Mới',
            'USED'    => 'Đã qua sử dụng',
            'DAMAGED' => 'Hư hỏng',
        ],
        'product_status' => [
            'IN_STOCK'     => 'Còn hàng',
            'OUT_OF_STOCK' => 'Hết hàng',
            'HIDDEN'       => 'Đã ẩn',
        ],
        'order_item_status' => [
            'PENDING'   => 'Chờ duyệt',
            'CONFIRMED' => 'Đã xác nhận',
            'SHIPPING'  => 'Đang giao',
            'DELIVERED' => 'Đã giao',
            'DISPUTED'  => 'Tranh chấp',
            'RESOLVED'  => 'Đã giải quyết',
            'COMPLETED' => 'Hoàn thành',
            'CANCELLED' => 'Đã hủy',
        ],
        'order_cancel_status' => [
            'PENDING'  => 'Chờ duyệt',
            'APPROVED' => 'Đã duyệt',
            'REJECTED' => 'Từ chối',
            'VOIDED'   => 'Hết hiệu lực',
        ],
        'dispute_status' => [
            'OPEN'     => 'Chờ giải quyết',
            'RESOLVED' => 'Đã giải quyết',
        ],
        'dispute_resolution' => [
            'REFUND_BUYER' => 'Hoàn tiền người mua',
            'PAY_SELLER'   => 'Chuyển tiền người bán',
        ],
    ];

    public static function get(string $group, ?string $code): string
    {
        if ($code === null || $code === '') {
            return '—';
        }
        return self::MAP[$group][$code] ?? $code;
    }



    public static function badgeClass(?string $code): string
    {
        $successCodes = [
            'ACTIVE', 'APPROVED', 'COMPLETED', 'PAID', 'DONE', 'AVAILABLE', 'IN_STOCK',
            'PRESENT', 'RECORDED', 'RETURNED', 'CONFIRMED', 'ACCEPTED', 'RESOLVED',
            'STUDYING', 'VISIBLE', 'RELEASED', 'GOOD', 'VACANT', 'FREE',
        ];
        $warningCodes = [
            'PENDING', 'OPEN', 'PROCESSING', 'AWAITING_PAYMENT', 'NEED_SUPPLEMENT',
            'DEFERRED', 'CLAIMED', 'BORROWING', 'EXPIRING', 'MAINTENANCE', 'OCCUPIED',
            'HELD', 'RESTRICTED', 'REGISTERED',
        ];
        $dangerCodes = [
            'LOCKED', 'REJECTED', 'CANCELLED', 'OVERDUE', 'EXPIRED', 'UNPAID', 'DROPPED',
            'DISPUTED', 'LOST', 'DAMAGED', 'HIDDEN', 'DELETED', 'STOPPED', 'UNAVAILABLE',
            'INACTIVE', 'ABSENT', 'OUT_OF_STOCK', 'VOIDED',
        ];
        $infoCodes = [
            'SHIPPING', 'DELIVERED', 'GRADUATED', 'UPCOMING', 'ONGOING', 'ENDED', 'FULL',
        ];

        if ($code === null) {
            return 'badge-soft-neutral';
        }
        if (in_array($code, $successCodes, true)) {
            return 'badge-soft-success';
        }
        if (in_array($code, $warningCodes, true)) {
            return 'badge-soft-warning';
        }
        if (in_array($code, $dangerCodes, true)) {
            return 'badge-soft-danger';
        }
        if (in_array($code, $infoCodes, true)) {
            return 'badge-soft-info';
        }
        return 'badge-soft-neutral';
    }
}
