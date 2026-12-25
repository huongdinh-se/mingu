<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Dedicated Google Gemini REST API client (PHP 8.3/8.4 + cURL).
 * - Model and API key are strictly loaded from .env (never hardcoded).
 * - API key is transmitted via `x-goog-api-key` HTTP header (never in URL query string).
 * - Supports Gemini 3.x thinking models: configurable `thinkingLevel` & omits deprecated temperature/topP/topK.
 * - Preserves raw model `parts` (including `thoughtSignature`) for multi-step function calling.
 */
final class GeminiService
{
    private string $apiKey;
    private string $model;
    private string $thinkingLevel;
    private int $timeoutSeconds;
    private int $connectTimeoutSeconds;
    private int $maxOutputTokens;
    private string $logFile;

    /**
     * @param array<string, mixed> $config app_config('gemini')
     */
    public function __construct(array $config, string $logsDir)
    {
        $this->apiKey = trim((string) ($config['api_key'] ?? ''));
        $this->model = trim((string) ($config['model'] ?? ''));
        $this->thinkingLevel = strtolower(trim((string) ($config['thinking_level'] ?? 'medium')));
        $this->timeoutSeconds = max(5, (int) ($config['timeout_seconds'] ?? 20));
        $this->connectTimeoutSeconds = max(2, (int) ($config['connect_timeout'] ?? 5));
        $this->maxOutputTokens = max(128, (int) ($config['max_output_tokens'] ?? 1024));
        $this->logFile = rtrim($logsDir, '/\\') . DIRECTORY_SEPARATOR . 'gemini.log';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->model !== '';
    }

    public function getModel(): string
    {
        return $this->model;
    }

    /**
     * Call Gemini generateContent endpoint.
     *
     * @param array<int, array<string, mixed>> $contents
     * @param array<int, array<string, mixed>> $functionDeclarations
     * @return array{
     *   ok: bool,
     *   http_code?: int,
     *   error_code?: string,
     *   user_message?: string,
     *   text?: string,
     *   function_calls?: array<int, array{name: string, args: array<string, mixed>}>,
     *   model_content?: array<string, mixed>
     * }
     */
    public function generateContent(
        array $contents,
        string $systemInstruction,
        array $functionDeclarations = []
    ): array {
        if ($this->apiKey === '') {
            return [
                'ok'           => false,
                'error_code'   => 'MISSING_API_KEY',
                'user_message' => 'Trợ lý AI chưa được cấu hình khóa API Gemini. Vui lòng liên hệ quản trị viên.',
            ];
        }
        if ($this->model === '') {
            return [
                'ok'           => false,
                'error_code'   => 'MISSING_MODEL',
                'user_message' => 'Trợ lý AI chưa được cấu hình mô hình Gemini trong tệp môi trường.',
            ];
        }
        if (!extension_loaded('curl')) {
            $this->logError('PHP cURL extension is not enabled.');
            return [
                'ok'           => false,
                'error_code'   => 'MISSING_CURL',
                'user_message' => 'Máy chủ chưa bật tiện ích mở rộng cURL để kết nối trợ lý AI.',
            ];
        }

        // Turn-order guard: never end with a "model" turn
        $last = end($contents);
        if (is_array($last) && ($last['role'] ?? '') === 'model') {
            return [
                'ok'           => false,
                'error_code'   => 'INVALID_TURN_ORDER',
                'user_message' => 'Không thể gửi yêu cầu không hợp lệ tới trợ lý AI.',
            ];
        }

        $generationConfig = [
            'maxOutputTokens' => $this->maxOutputTokens,
        ];
        if (in_array($this->thinkingLevel, ['minimal', 'low', 'medium', 'high'], true)) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => $this->thinkingLevel,
            ];
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents'         => array_values($contents),
            'generationConfig' => $generationConfig,
        ];

        if (!empty($functionDeclarations)) {
            $payload['tools'] = [
                ['functionDeclarations' => array_values($functionDeclarations)],
            ];
        }

        $encodedModel = rawurlencode($this->model);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$encodedModel}:generateContent";
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // One short retry for transient 5xx/network timeout errors
        $response = $this->executePost($url, (string) $body);
        if ($response['retryable']) {
            usleep(500000);
            $response = $this->executePost($url, (string) $body);
        }

        if ($response['curl_errno'] !== 0) {
            $this->logError("cURL error {$response['curl_errno']}: {$response['curl_error']}");
            $isTimeout = $response['curl_errno'] === CURLE_OPERATION_TIMEDOUT;
            return [
                'ok'           => false,
                'error_code'   => $isTimeout ? 'TIMEOUT' : 'NETWORK_ERROR',
                'user_message' => $isTimeout
                    ? 'Trợ lý AI phản hồi quá lâu. Vui lòng thử lại sau.'
                    : 'Không thể kết nối đến dịch vụ trợ lý AI lúc này.',
            ];
        }

        $httpCode = $response['http_code'];
        $decoded = json_decode($response['body'], true);

        if ($httpCode !== 200 || !is_array($decoded)) {
            $apiMsg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
            $this->logError("HTTP {$httpCode} model={$this->model}: " . $this->sanitizeLogText($apiMsg));

            return match (true) {
                $httpCode === 429 => [
                    'ok'           => false,
                    'http_code'    => 429,
                    'error_code'   => 'QUOTA_EXCEEDED',
                    'user_message' => 'Trợ lý AI đang đạt giới hạn lượt gọi. Vui lòng chờ một lát rồi thử lại.',
                ],
                $httpCode === 401 || $httpCode === 403 => [
                    'ok'           => false,
                    'http_code'    => $httpCode,
                    'error_code'   => 'AUTH_ERROR',
                    'user_message' => 'Trợ lý AI tạm thời không khả dụng (lỗi xác thực dịch vụ).',
                ],
                $httpCode === 404 => [
                    'ok'           => false,
                    'http_code'    => 404,
                    'error_code'   => 'MODEL_NOT_FOUND',
                    'user_message' => 'Không tìm thấy mô hình AI được cấu hình. Vui lòng kiểm tra giá trị GEMINI_MODEL trong .env.',
                ],
                $httpCode === 400 => [
                    'ok'           => false,
                    'http_code'    => 400,
                    'error_code'   => 'BAD_REQUEST',
                    'user_message' => 'Yêu cầu gửi đến dịch vụ trợ lý AI không hợp lệ. Vui lòng thử lại.',
                ],
                default => [
                    'ok'           => false,
                    'http_code'    => $httpCode,
                    'error_code'   => 'UPSTREAM_ERROR',
                    'user_message' => 'Dịch vụ trợ lý AI tạm thời gặp sự cố. Vui lòng thử lại sau.',
                ],
            };
        }

        $candidate = $decoded['candidates'][0] ?? null;
        if (!is_array($candidate) || empty($candidate['content']['parts']) || !is_array($candidate['content']['parts'])) {
            $finish = (string) ($candidate['finishReason'] ?? 'UNKNOWN');
            $this->logError("Empty candidate (finishReason={$finish})");
            return [
                'ok'           => false,
                'error_code'   => 'EMPTY_CANDIDATE',
                'user_message' => 'Câu hỏi nằm ngoài phạm vi hỗ trợ hoặc không có nội dung trả lời phù hợp.',
            ];
        }

        $rawParts = $candidate['content']['parts'];
        $functionCalls = [];
        $textChunks = [];

        $normalizedParts = [];
        foreach ($rawParts as $part) {
            if (!is_array($part)) {
                continue;
            }
            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $fcName = (string) ($part['functionCall']['name'] ?? '');
                $fcArgs = isset($part['functionCall']['args']) && is_array($part['functionCall']['args'])
                    ? $part['functionCall']['args']
                    : [];
                if ($fcName !== '') {
                    $functionCalls[] = ['name' => $fcName, 'args' => $fcArgs];
                }
                // Preserve JSON object type for args (empty PHP [] encodes as JSON list [])
                $part['functionCall']['args'] = (object) $fcArgs;
            } elseif (isset($part['text']) && is_string($part['text']) && empty($part['thought'])) {
                $textChunks[] = $part['text'];
            }
            $normalizedParts[] = $part;
        }

        return [
            'ok'             => true,
            'http_code'      => 200,
            'text'           => trim(implode("\n", $textChunks)),
            'function_calls' => $functionCalls,
            // Preserve raw parts verbatim (including thoughtSignature) for tool loop follow-ups
            'model_content'  => [
                'role'  => 'model',
                'parts' => $normalizedParts,
            ],
        ];
    }

    /**
     * @return array{http_code: int, body: string, curl_errno: int, curl_error: string, retryable: bool}
     */
    private function executePost(string $url, string $jsonBody): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return ['http_code' => 0, 'body' => '', 'curl_errno' => -1, 'curl_error' => 'curl_init failed', 'retryable' => false];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeoutSeconds,
            CURLOPT_TIMEOUT        => $this->timeoutSeconds,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=utf-8',
                'x-goog-api-key: ' . $this->apiKey,
            ],
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $retryable = ($errno === CURLE_OPERATION_TIMEDOUT) || ($httpCode >= 500 && $httpCode < 600);

        return [
            'http_code'  => $httpCode,
            'body'       => is_string($raw) ? $raw : '',
            'curl_errno' => $errno,
            'curl_error' => $error,
            'retryable'  => $retryable,
        ];
    }

    private function sanitizeLogText(string $text): string
    {
        if ($this->apiKey !== '') {
            $text = str_replace($this->apiKey, '[REDACTED]', $text);
        }
        return mb_substr(preg_replace('/\s+/', ' ', $text) ?: '', 0, 500, 'UTF-8');
    }

    private function logError(string $message): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $this->sanitizeLogText($message) . PHP_EOL;
        @file_put_contents($this->logFile, $line, FILE_APPEND | LOCK_EX);
    }
}
