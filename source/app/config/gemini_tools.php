<?php
declare(strict_types=1);

if (!defined('MINGU_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Declarative Gemini function-calling schemas & role-scoped navigation route map.
 * Every tool is strictly READ-ONLY and traced to the 75 Use Cases & 61-table schema.
 */
return [
    'routes' => [
        'STUDENT' => [
            'dashboard'   => ['label' => 'Trang tổng quan sinh viên', 'url' => '/sinh-vien/tong-quan'],
            'profile'     => ['label' => 'Hồ sơ cá nhân', 'url' => '/sinh-vien/ho-so'],
            'procedures'  => ['label' => 'Hồ sơ thủ tục', 'url' => '/sinh-vien/thu-tuc'],
            'events'      => ['label' => 'Sự kiện & Điểm rèn luyện', 'url' => '/sinh-vien/su-kien'],
            'library'     => ['label' => 'Thư viện', 'url' => '/sinh-vien/thu-vien'],
            'dorm'        => ['label' => 'Đăng ký & Lưu trú ký túc xá', 'url' => '/sinh-vien/ky-tuc-xa'],
            'community'   => ['label' => 'Cộng đồng sinh viên', 'url' => '/sinh-vien/cong-dong'],
            'chat'        => ['label' => 'Bạn bè & Trò chuyện', 'url' => '/sinh-vien/tro-chuyen'],
            'market'      => ['label' => 'Mua bán sinh viên', 'url' => '/sinh-vien/mua-ban'],
            'cart'        => ['label' => 'Giỏ hàng & Đơn mua', 'url' => '/sinh-vien/mua-ban/gio-hang'],
            'seller'      => ['label' => 'Đơn bán của tôi', 'url' => '/sinh-vien/mua-ban/don-ban'],
            'wallet'      => ['label' => 'Ví và giao dịch', 'url' => '/sinh-vien/vi'],
            'invoices'    => ['label' => 'Hóa đơn của tôi', 'url' => '/sinh-vien/hoa-don'],
            'reports'     => ['label' => 'Báo cáo vi phạm', 'url' => '/sinh-vien/bao-cao'],
            'notifications' => ['label' => 'Thông báo', 'url' => '/sinh-vien/thong-bao'],
        ],
        'MANAGER' => [
            'dashboard'     => ['label' => 'Trang tổng quan quản lý', 'url' => '/quan-ly/tong-quan'],
            'tasks'         => ['label' => 'Danh sách việc chung', 'url' => '/quan-ly/viec-chung'],
            'profile'       => ['label' => 'Hồ sơ cá nhân', 'url' => '/quan-ly/ho-so'],
            'notifications' => ['label' => 'Thông báo', 'url' => '/quan-ly/thong-bao'],
            'PROCEDURE'     => ['label' => 'Quản lý thủ tục & Biểu mẫu', 'url' => '/quan-ly/thu-tuc'],
            'EVENT'         => ['label' => 'Quản lý sự kiện', 'url' => '/quan-ly/su-kien'],
            'LIBRARY'       => ['label' => 'Quản lý thư viện', 'url' => '/quan-ly/thu-vien'],
            'DORM'          => ['label' => 'Quản lý ký túc xá', 'url' => '/quan-ly/ky-tuc-xa'],
            'MARKET'        => ['label' => 'Giải quyết tranh chấp', 'url' => '/quan-ly/tranh-chap'],
            'FINANCE'       => ['label' => 'Quản lý tài chính', 'url' => '/quan-ly/tai-chinh'],
        ],
        'ADMIN' => [
            'dashboard'     => ['label' => 'Trang tổng quan quản trị', 'url' => '/quan-tri/tong-quan'],
            'accounts'      => ['label' => 'Quản lý tài khoản', 'url' => '/quan-tri/tai-khoan'],
            'academics'     => ['label' => 'Dữ liệu học vụ', 'url' => '/quan-tri/hoc-vu'],
            'reclaim_tasks' => ['label' => 'Thu hồi việc', 'url' => '/quan-tri/thu-hoi-viec'],
            'reports'       => ['label' => 'Xử lý báo cáo', 'url' => '/quan-tri/bao-cao'],
            'notifications' => ['label' => 'Thông báo', 'url' => '/quan-tri/thong-bao'],
            'profile'       => ['label' => 'Hồ sơ cá nhân', 'url' => '/quan-tri/ho-so'],
        ],
    ],

    'role_tools' => [
        'STUDENT' => [
            'get_my_wallet_summary',
            'get_my_invoices',
            'get_my_procedure_requests',
            'get_my_training_points',
            'get_my_borrow_status',
            'get_my_dorm_status',
            'get_my_orders',
            'get_my_reports',
            'explain_action_block',
            'suggest_items',
            'get_navigation_link',
        ],
        'MANAGER' => [
            'get_my_field_task_summary',
            'get_my_field_open_records',
            'get_navigation_link',
        ],
        'ADMIN' => [
            'get_pending_reports_summary',
            'get_account_stats',
            'get_claimed_tasks_overview',
            'get_navigation_link',
        ],
    ],

    'declarations' => [
        'get_my_wallet_summary' => [
            'name' => 'get_my_wallet_summary',
            'description' => 'Lấy số dư ví hiện tại (còn bao nhiêu tiền), 5 giao dịch ví gần nhất và các khoản chuyển từ quỹ chờ xác nhận của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_invoices' => [
            'name' => 'get_my_invoices',
            'description' => 'Lấy danh sách hóa đơn cần đóng hoặc đã thanh toán (phạt thư viện, lệ phí thủ tục, tiền phòng, điện nước) và hạn thanh toán của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_procedure_requests' => [
            'name' => 'get_my_procedure_requests',
            'description' => 'Lấy danh sách yêu cầu/hồ sơ thủ tục hành chính đã gửi, tiến độ xử lý và trạng thái lệ phí của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_training_points' => [
            'name' => 'get_my_training_points',
            'description' => 'Lấy tổng điểm rèn luyện đã ghi nhận và lịch sử đăng ký, điểm danh sự kiện của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_borrow_status' => [
            'name' => 'get_my_borrow_status',
            'description' => 'Lấy danh sách phiếu mượn trả sách in, yêu cầu mượn tài liệu điện tử và tình trạng nợ phạt thư viện của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_dorm_status' => [
            'name' => 'get_my_dorm_status',
            'description' => 'Lấy trạng thái đăng ký lưu trú, phòng/giường đang ở, tình trạng điện nước và yêu cầu thay đổi lưu trú của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_orders' => [
            'name' => 'get_my_orders',
            'description' => 'Lấy danh sách đơn mua và đơn bán gần đây cùng trạng thái tranh chấp (nếu có) của sinh viên đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_reports' => [
            'name' => 'get_my_reports',
            'description' => 'Lấy danh sách báo cáo vi phạm do sinh viên đang đăng nhập đã gửi.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'explain_action_block' => [
            'name' => 'explain_action_block',
            'description' => 'Kiểm tra các điều kiện chặn thao tác hiện tại của sinh viên đang đăng nhập (nợ phạt thư viện, nợ tiền phòng KTX, giới hạn rút tiền 1 lần/ngày).',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'suggest_items' => [
            'name' => 'suggest_items',
            'description' => 'Gợi ý sự kiện sắp diễn ra, tài liệu thư viện khả dụng, sản phẩm còn hàng hoặc thủ tục đang áp dụng theo từ khóa.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'item_type' => [
                        'type' => 'STRING',
                        'enum' => ['event', 'library_material', 'product', 'procedure'],
                        'description' => 'Loại mục cần gợi ý',
                    ],
                    'keyword' => [
                        'type' => 'STRING',
                        'description' => 'Từ khóa tìm kiếm tùy chọn',
                    ],
                ],
                'required' => ['item_type'],
            ],
        ],
        'get_my_field_task_summary' => [
            'name' => 'get_my_field_task_summary',
            'description' => 'Tóm tắt số lượng việc chung (chờ nhận, đã nhận, đã xử lý, đã hủy) thuộc đúng lĩnh vực được phân công của quản lý đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_my_field_open_records' => [
            'name' => 'get_my_field_open_records',
            'description' => 'Liệt kê ngắn gọn các hồ sơ/yêu cầu đang mở thuộc đúng lĩnh vực được phân công của quản lý đang đăng nhập.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_pending_reports_summary' => [
            'name' => 'get_pending_reports_summary',
            'description' => 'Tóm tắt số lượng báo cáo vi phạm đang chờ xét duyệt nhóm theo lĩnh vực và loại đối tượng (dành cho quản trị viên).',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_account_stats' => [
            'name' => 'get_account_stats',
            'description' => 'Lấy số liệu tổng hợp tài khoản đang hoạt động và bị khóa theo vai trò (dành cho quản trị viên).',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_claimed_tasks_overview' => [
            'name' => 'get_claimed_tasks_overview',
            'description' => 'Tóm tắt các công việc đang được nhận để quản trị viên xem xét thu hồi nếu cần.',
            'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
        ],
        'get_navigation_link' => [
            'name' => 'get_navigation_link',
            'description' => 'Lấy đường dẫn màn hình hợp lệ trong hệ thống Mingu theo đúng vai trò người đang đăng nhập.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'target' => [
                        'type' => 'STRING',
                        'description' => 'Mã màn hình cần dẫn tới (ví dụ: wallet, invoices, procedures, events, library, dorm, community, chat, market, cart, seller, reports, tasks, accounts, academics, reclaim_tasks)',
                    ],
                ],
                'required' => ['target'],
            ],
        ],
    ],
];
