<?php
declare(strict_types=1);

use App\Core\Env;

if (!defined('MINGU_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

return [
    'app' => [
        'env'      => Env::get('APP_ENV', 'local'),
        'name'     => Env::get('APP_NAME', 'Mingu - Dịch vụ Sinh viên VKU'),
        'url'      => rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/'),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
        'debug'    => Env::bool('APP_DEBUG', false),
    ],
    'db' => [
        'host'    => Env::get('DB_HOST', '127.0.0.1'),
        'port'    => Env::int('DB_PORT', 3307),
        'name'    => Env::get('DB_NAME', 'mingu_v4_db'),
        'user'    => Env::get('DB_USER', ''),
        'pass'    => Env::get('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'MINGUSESSID',
        'lifetime' => Env::int('SESSION_LIFETIME', 7200),
    ],
    'upload' => [
        'max_bytes' => max(1, Env::int('UPLOAD_MAX_MB', 5)) * 1024 * 1024,
        'base_dir'  => APP_ROOT . '/public/uploads',
    ],
    'storage' => [
        'logs_dir'        => APP_ROOT . '/storage/logs',
        'rate_limits_dir' => APP_ROOT . '/storage/rate_limits',
    ],
    'gemini' => [
        'api_key'              => Env::get('GEMINI_API_KEY', ''),
        'model'                => Env::get('GEMINI_MODEL', ''),
        'thinking_level'       => Env::get('GEMINI_THINKING_LEVEL', 'medium'),
        'timeout_seconds'      => max(5, Env::int('GEMINI_TIMEOUT_SECONDS', 20)),
        'connect_timeout'      => max(2, Env::int('GEMINI_CONNECT_TIMEOUT_SECONDS', 5)),
        'max_output_tokens'    => max(128, Env::int('GEMINI_MAX_OUTPUT_TOKENS', 1024)),
        'max_history_turns'    => max(1, Env::int('GEMINI_MAX_HISTORY_TURNS', 10)),
        'max_tool_rounds'      => max(1, Env::int('GEMINI_MAX_TOOL_ROUNDS', 3)),
    ],
    'ai_rate_limit' => [
        'cooldown_seconds'  => max(0, Env::int('AI_COOLDOWN_SECONDS', 2)),
        'max_per_hour'      => max(1, Env::int('AI_MAX_REQUESTS_PER_HOUR', 30)),
        'max_per_day'       => max(1, Env::int('AI_MAX_REQUESTS_PER_DAY', 100)),
        'ip_max_per_hour'   => max(1, Env::int('AI_IP_MAX_REQUESTS_PER_HOUR', 100)),
        'ip_max_per_day'    => max(1, Env::int('AI_IP_MAX_REQUESTS_PER_DAY', 300)),
    ],
    // Demo bank QR metadata for wallet top-up UI (not a secret)
    'bank_qr' => [
        'bank_name'      => 'VietinBank (Demo)',
        'account_number' => '112233445566',
        'account_holder' => 'TRUONG DH CNTT & TT VIET - HAN (DEMO)',
        'qr_image'       => '/assets/img/vku-demo-qr.svg',
    ],
];
