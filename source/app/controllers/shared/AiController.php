<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\AiAssistantService;

final class AiController extends Controller
{
    public function chat(): void
    {
        $raw = (string) file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        $message = is_array($decoded) ? (string) ($decoded['message'] ?? '') : (string) ($_POST['message'] ?? '');

        $user = Auth::user();
        if ($user === null) {
            $this->json(['ok' => false, 'error' => 'Bạn cần đăng nhập để sử dụng trợ lý AI.'], 401);
            return;
        }

        $clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $res = (new AiAssistantService())->chat($user, $message, $clientIp);

        if (!$res['ok']) {
            $payload = ['ok' => false, 'error' => $res['error'] ?? 'Không thể xử lý câu hỏi.'];
            if (isset($res['retry_after'])) {
                $payload['retry_after'] = (int) $res['retry_after'];
            }
            $this->json($payload, (int) ($res['status'] ?? 500));
            return;
        }

        $this->json([
            'ok'             => true,
            'answer'         => $res['answer'] ?? '',
            'links'          => $res['links'] ?? [],
            'remaining_hour' => $res['remaining_hour'] ?? 0,
            'remaining_day'  => $res['remaining_day'] ?? 0,
        ], 200);
    }



    public function reset(): void
    {
        (new AiAssistantService())->resetSessionContext();
        $this->json(['ok' => true], 200);
    }
}
