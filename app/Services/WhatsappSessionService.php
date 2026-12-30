<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class WhatsappSessionService
{
    protected string $baseUrl;
    protected string $secretKey;
    protected int $timeout;
    protected ?string $socketPath;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) (config('services.whatsapp_session.url') ?: env('WHATSAPP_SESSION_URL') ?: env('WHATSAPP_BRIDGE_URL') ?: 'http://127.0.0.1:3004'), '/');
        $this->secretKey = trim((string) (config('services.whatsapp_session.secret') ?: env('WHATSAPP_SESSION_SECRET') ?: env('WHATSAPP_BRIDGE_SECRET') ?: 'main_crm_wa_session_secret_2026'));
        $this->timeout = (int) (config('services.whatsapp_session.timeout') ?: env('WHATSAPP_SESSION_TIMEOUT') ?: 15);
        $this->socketPath = config('services.whatsapp_session.socket') ?: env('WHATSAPP_SESSION_SOCKET') ?: '/tmp/main_crm_wa_session.sock';
    }

    protected function resolveConfiguredSocketPath(): string
    {
        $explicit = config('services.whatsapp_session.socket') ?: env('WHATSAPP_SESSION_SOCKET');
        if (!empty($explicit) && strlen($explicit) < 100) {
            return $explicit;
        }

        return '/tmp/main_crm_wa_session.sock';
    }

    protected function resolveSocketPath(): ?string
    {
        $explicit = config('services.whatsapp_session.socket') ?: env('WHATSAPP_SESSION_SOCKET');
        if (!empty($explicit)) {
            return (strlen($explicit) < 100 && file_exists($explicit)) ? $explicit : null;
        }

        $candidates = [
            '/tmp/main_crm_wa_session.sock',
            base_path('whatsapp-session-server/whatsapp.sock'),
        ];

        foreach ($candidates as $candidate) {
            if (!empty($candidate) && strlen($candidate) < 100 && file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function request(string $method, string $endpoint, array $data = [], ?int $timeout = null)
    {
        $timeout = $timeout ?? $this->timeout;
        $socketPath = $this->resolveSocketPath();

        if (!empty($socketPath)) {
            try {
                $client = Http::timeout($timeout)
                    ->withHeaders($this->getHeaders())
                    ->withOptions([
                        'curl' => [
                            CURLOPT_UNIX_SOCKET_PATH => $socketPath,
                        ],
                    ]);

                $url = 'http://localhost' . $endpoint;
                return $this->executeHttpMethod($client, $method, $url, $data);
            } catch (Exception $e) {
                if (file_exists($socketPath) && (str_contains($e->getMessage(), 'cURL error 7') || str_contains($e->getMessage(), 'Connection refused') || str_contains($e->getMessage(), 'Could not connect'))) {
                    @unlink($socketPath);
                }
                Log::debug("WhatsappSessionService UNIX socket ({$socketPath}) unavailable; trying TCP ({$this->baseUrl}).");
            }
        }

        try {
            $client = Http::timeout($timeout)->withHeaders($this->getHeaders());
            $url = "{$this->baseUrl}{$endpoint}";
            return $this->executeHttpMethod($client, $method, $url, $data);
        } catch (Exception $e) {
            Log::warning("WhatsappSessionService TCP fallback ({$this->baseUrl}{$endpoint}) failed: {$e->getMessage()}");
            throw $e;
        }
    }

    protected function executeHttpMethod($client, string $method, string $url, array $data = [])
    {
        $method = strtolower($method);
        if ($method === 'post') {
            return $client->post($url, $data);
        } elseif ($method === 'delete') {
            return $client->delete($url, $data);
        }

        return $client->get($url, $data);
    }

    public function isServiceOnline(): bool
    {
        try {
            $response = $this->request('get', '/health', [], 2);
            return $response->successful();
        } catch (Exception $e) {
            return false;
        }
    }

    public function initSession(string $sessionId): array
    {
        try {
            $response = $this->request('post', '/sessions/init', [
                'session_id' => $sessionId,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Failed to initialize session on bridge',
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService initSession error: {$e->getMessage()}", ['session_id' => $sessionId]);
            return [
                'status' => 'error',
                'message' => 'WhatsApp Session Service is unreachable. Please ensure the Node service is running.',
            ];
        }
    }

    public function getSessionStatus(string $sessionId): array
    {
        try {
            $response = $this->request('get', "/sessions/{$sessionId}/status");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Failed to fetch session status',
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService getSessionStatus error: {$e->getMessage()}", ['session_id' => $sessionId]);
            return [
                'status' => 'error',
                'message' => 'WhatsApp Session Service is unreachable.',
            ];
        }
    }

    public function deleteSession(string $sessionId): array
    {
        try {
            $response = $this->request('delete', "/sessions/{$sessionId}");
            return $response->json() ?? ['status' => true];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService deleteSession error: {$e->getMessage()}", ['session_id' => $sessionId]);
            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function getGroups(string $sessionId): array
    {
        try {
            $response = $this->request('get', "/sessions/{$sessionId}/groups", [], 30);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'status' => false,
                'message' => $response->json('message') ?? 'Failed to fetch groups from WhatsApp account',
                'groups' => [],
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService getGroups error: {$e->getMessage()}", ['session_id' => $sessionId]);
            return [
                'status' => false,
                'message' => "Error communicating with session service: {$e->getMessage()}",
                'groups' => [],
            ];
        }
    }

    public function getGroupParticipants(string $sessionId, string $groupJid): array
    {
        try {
            $response = $this->request('get', "/sessions/{$sessionId}/groups/" . urlencode($groupJid) . '/participants', [], 30);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'status' => false,
                'message' => $response->json('message') ?? 'Failed to fetch group participants',
                'participants' => [],
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService getGroupParticipants error: {$e->getMessage()}", [
                'session_id' => $sessionId,
                'group_jid' => $groupJid,
            ]);
            return [
                'status' => false,
                'message' => "Error fetching group participants: {$e->getMessage()}",
                'participants' => [],
            ];
        }
    }

    public function sendMessage(string $sessionId, string $to, string $text): array
    {
        try {
            $cleanPhone = preg_replace('/\D/', '', $to);
            $response = $this->request('post', "/sessions/{$sessionId}/send-message", [
                'to' => $cleanPhone,
                'text' => $text,
            ], 20);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'status' => 'sent',
                    'message_id' => $data['message_id'] ?? null,
                    'to' => $cleanPhone,
                    'data' => $data,
                ];
            }

            $statusCode = $response->status();
            $rawBody = $response->body();
            $jsonMessage = $response->json('message') ?? $response->json('error');
            $errorMessage = $jsonMessage ?: ("HTTP {$statusCode}: " . Str::limit(strip_tags($rawBody), 180));

            Log::warning("WhatsappSessionService sendMessage failed: [HTTP {$statusCode}] {$errorMessage}", [
                'session_id' => $sessionId,
                'to' => $cleanPhone,
                'status_code' => $statusCode,
                'response_snippet' => Str::limit($rawBody, 300),
            ]);

            return [
                'success' => false,
                'status' => 'failed',
                'http_status' => $statusCode,
                'message' => $errorMessage,
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService sendMessage exception: {$e->getMessage()}", [
                'session_id' => $sessionId,
                'to' => $to,
            ]);
            return [
                'success' => false,
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    public function sendDocument(string $sessionId, string $to, string $base64OrDataUri, string $fileName = 'document.pdf', string $caption = '', string $mimeType = 'application/pdf'): array
    {
        try {
            $cleanPhone = preg_replace('/\D/', '', $to);
            $response = $this->request('post', "/sessions/{$sessionId}/send-document", [
                'to' => $cleanPhone,
                'media' => $base64OrDataUri,
                'fileName' => $fileName,
                'caption' => $caption,
                'mimetype' => $mimeType,
            ], 60);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => true,
                    'status' => 'sent',
                    'message_id' => $data['message_id'] ?? null,
                    'to' => $cleanPhone,
                    'data' => $data,
                ];
            }

            $statusCode = $response->status();
            $rawBody = $response->body();
            $jsonMessage = $response->json('message') ?? $response->json('error');
            $errorMessage = $jsonMessage ?: ("HTTP {$statusCode}: " . Str::limit(strip_tags($rawBody), 180));

            return [
                'success' => false,
                'status' => 'failed',
                'http_status' => $statusCode,
                'message' => $errorMessage,
            ];
        } catch (Exception $e) {
            Log::error("WhatsappSessionService sendDocument exception: {$e->getMessage()}", [
                'session_id' => $sessionId,
                'to' => $to,
            ]);

            return [
                'success' => false,
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    public function restartServer(): array
    {
        $serverDir = base_path('whatsapp-session-server');
        $serverFile = $serverDir . '/server.js';
        $socketPath = $this->resolveConfiguredSocketPath();
        $port = (int) (parse_url($this->baseUrl, PHP_URL_PORT) ?: env('WHATSAPP_SESSION_PORT', 3004));

        if (!file_exists($serverFile)) {
            return [
                'success' => false,
                'message' => "server.js not found at: {$serverFile}",
                'bridgeOnline' => false,
            ];
        }

        try {
            if ($this->isServiceOnline()) {
                try {
                    $this->request('post', '/restart', [], 2);
                    usleep(600000);
                } catch (\Throwable $e) {
                }
            }

            if (function_exists('exec')) {
                if (PHP_OS_FAMILY === 'Windows') {
                    if (file_exists($socketPath)) {
                        @unlink($socketPath);
                    }
                    $nodeBin = $this->resolveWindowsNodeBinary();
                    if (!$nodeBin) {
                        return [
                            'success' => false,
                            'message' => 'Node.js is not installed or is not visible to Apache. Install Node.js LTS, restart Apache, then click Connect again.',
                            'bridgeOnline' => false,
                        ];
                    }
                    if (!is_dir($serverDir . DIRECTORY_SEPARATOR . 'node_modules')) {
                        return [
                            'success' => false,
                            'message' => 'WhatsApp bridge dependencies are missing. Open a terminal in whatsapp-session-server and run npm install.',
                            'bridgeOnline' => false,
                        ];
                    }

                    @putenv("WHATSAPP_SESSION_PORT={$port}");
                    @putenv("WHATSAPP_SESSION_SECRET={$this->secretKey}");

                    $quoteWindowsArg = static fn (string $value): string => '"' . str_replace('"', '\\"', $value) . '"';
                    $command = 'start "" /B ' . $quoteWindowsArg($nodeBin) . ' ' . $quoteWindowsArg($serverFile)
                        . ' >> ' . $quoteWindowsArg($serverDir . DIRECTORY_SEPARATOR . 'server.log') . ' 2>&1';
                    @pclose(@popen($command, 'r'));
                } else {
                    @exec('pkill -9 -f ' . escapeshellarg($serverFile) . ' 2>/dev/null');
                    @exec('pkill -9 -f "whatsapp-session-server/server.js" 2>/dev/null');
                    usleep(500000);
                    if (file_exists($socketPath)) {
                        @unlink($socketPath);
                    }

                    $home = getenv('HOME') ?: ('/home/' . (get_current_user() ?: ''));
                    $nvmBins = $home ? (@glob($home . '/.nvm/versions/node/*/bin') ?: []) : [];
                    rsort($nvmBins);
                    $nvmBin = !empty($nvmBins) ? $nvmBins[0] : '';

                    $nodeBin = 'node';
                    $which = '';
                    if (\function_exists('shell_exec')) {
                        $which = trim((string) @\shell_exec('which node 2>/dev/null'));
                    } elseif (\function_exists('exec')) {
                        $out = [];
                        @\exec('which node 2>/dev/null', $out);
                        $which = trim((string) ($out[0] ?? ''));
                    }
                    if (!empty($which) && @is_executable($which)) {
                        $nodeBin = $which;
                    } else {
                        $candidates = array_merge(
                            $home ? (@glob($home . '/.nvm/versions/node/*/bin/node') ?: []) : [],
                            ['/usr/local/bin/node', '/usr/bin/node', '/bin/node'],
                            @glob('/opt/alt/alt-nodejs*/root/usr/bin/node') ?: []
                        );
                        rsort($candidates);
                        foreach ($candidates as $cand) {
                            if (@file_exists($cand) && @is_executable($cand)) {
                                $nodeBin = $cand;
                                break;
                            }
                        }
                    }

                    $extraPath = '/usr/local/bin:/usr/bin' . ($nvmBin ? ':' . $nvmBin : '');
                    $envPrefix = 'WHATSAPP_SESSION_PORT=' . escapeshellarg((string) $port)
                        . ' WHATSAPP_SESSION_SOCKET=' . escapeshellarg($socketPath)
                        . ' WHATSAPP_SESSION_SECRET=' . escapeshellarg($this->secretKey);
                    $startCmd = sprintf(
                        'cd %s && export PATH="%s" && %s nohup %s %s >> %s 2>&1 &',
                        escapeshellarg($serverDir),
                        '$PATH:' . $extraPath,
                        $envPrefix,
                        escapeshellarg($nodeBin),
                        escapeshellarg($serverFile),
                        escapeshellarg($serverDir . '/server.log')
                    );
                    @exec($startCmd);
                }
            }

            sleep(2);
            $isOnline = $this->isServiceOnline();
            if (!$isOnline) {
                usleep(700000);
                $isOnline = $this->isServiceOnline();
            }

            return [
                'success' => $isOnline,
                'message' => $isOnline
                    ? 'WhatsApp Session Bridge restarted successfully and is online.'
                    : 'Restart command executed, but service has not responded yet. Please check server logs.',
                'bridgeOnline' => $isOnline,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error restarting WhatsApp session bridge: ' . $e->getMessage(),
                'bridgeOnline' => false,
            ];
        }
    }

    private function resolveWindowsNodeBinary(): ?string
    {
        $candidates = [];
        $configured = trim((string) getenv('WHATSAPP_NODE_BINARY'));
        if ($configured !== '') $candidates[] = $configured;

        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
            if (trim($directory) !== '') $candidates[] = rtrim(trim($directory), '\\/') . DIRECTORY_SEPARATOR . 'node.exe';
        }

        $programFiles = getenv('ProgramFiles') ?: 'C:\\Program Files';
        $localAppData = getenv('LOCALAPPDATA') ?: '';
        $appData = getenv('APPDATA') ?: '';
        $nvmHome = getenv('NVM_HOME') ?: '';
        $candidates = array_merge($candidates, [
            base_path('whatsapp-session-server/node-runtime/node.exe'),
            $programFiles . '\\nodejs\\node.exe',
            $localAppData ? $localAppData . '\\Programs\\nodejs\\node.exe' : '',
            $appData ? $appData . '\\nvm\\current\\node.exe' : '',
            $nvmHome ? $nvmHome . '\\node.exe' : '',
        ]);

        foreach (array_filter(array_unique($candidates)) as $candidate) {
            if (is_file($candidate)) return $candidate;
        }

        return null;
    }

    protected function getHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'X-Session-Secret' => $this->secretKey,
        ];
    }
}
