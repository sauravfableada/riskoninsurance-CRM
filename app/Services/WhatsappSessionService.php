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
        clearstatcache();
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

        $lockFile = $this->resolveRestartLockPath($serverDir);
        $lockHandle = @fopen($lockFile, 'c+');
        $lockAcquired = false;
        $waitedForLock = false;

        try {
            if (is_resource($lockHandle)) {
                $waitStart = microtime(true);
                $lockAcquired = @flock($lockHandle, LOCK_EX);
                $waitedForLock = (microtime(true) - $waitStart) > 0.35;
            }

            // If another concurrent request held the startup lock and already brought the bridge online, reuse it.
            if ($waitedForLock && $this->isServiceOnline()) {
                return [
                    'success' => true,
                    'message' => 'WhatsApp Session Bridge is online.',
                    'bridgeOnline' => true,
                ];
            }

            if ($this->isServiceOnline()) {
                try {
                    $this->request('post', '/restart', [], 2);
                    usleep(600000);
                } catch (\Throwable $e) {
                }
            }

            if (!$this->canRunShell()) {
                return [
                    'success' => false,
                    'message' => 'PHP shell execution (exec/proc_open/popen) is disabled on this server. Enable exec or keep the bridge running via cron (keep-alive.sh).',
                    'bridgeOnline' => false,
                ];
            }

            if (!is_dir($serverDir . DIRECTORY_SEPARATOR . 'node_modules')) {
                return [
                    'success' => false,
                    'message' => 'WhatsApp bridge dependencies (node_modules) are missing in whatsapp-session-server. Run npm install once on the server.',
                    'bridgeOnline' => false,
                ];
            }

            $logFile = $serverDir . DIRECTORY_SEPARATOR . 'server.log';
            $logOffset = is_file($logFile) ? (int) @filesize($logFile) : 0;
            $nodeBin = null;
            $launchResult = ['ran' => false, 'exitCode' => null, 'output' => ''];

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

                @putenv("WHATSAPP_SESSION_PORT={$port}");
                @putenv("WHATSAPP_SESSION_SECRET={$this->secretKey}");

                $quoteWindowsArg = static fn (string $value): string => '"' . str_replace('"', '\\"', $value) . '"';
                $command = 'start "" /B ' . $quoteWindowsArg($nodeBin) . ' ' . $quoteWindowsArg($serverFile)
                    . ' >> ' . $quoteWindowsArg($logFile) . ' 2>&1';
                @pclose(@popen($command, 'r'));
            } else {
                $this->stopExistingLinuxBridge($serverDir, $socketPath);

                $home = $this->resolveLinuxHome();
                $nodeBin = $this->resolveLinuxNodeBinary($home);
                $launchResult = $this->spawnLinuxBridge($serverDir, $serverFile, $socketPath, $port, $logFile, $home, $nodeBin);
            }

            $isOnline = $this->waitForBridgeOnline(12.0);
            if ($isOnline) {
                return [
                    'success' => true,
                    'message' => 'WhatsApp Session Bridge restarted successfully and is online.',
                    'bridgeOnline' => true,
                ];
            }

            $diagnostic = $this->buildBridgeFailureMessage($serverDir, $socketPath, $logFile, $logOffset, $nodeBin, $launchResult);

            return [
                'success' => false,
                'message' => $diagnostic,
                'bridgeOnline' => false,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error restarting WhatsApp session bridge: ' . $e->getMessage(),
                'bridgeOnline' => false,
            ];
        } finally {
            if ($lockAcquired && is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
            }
            if (is_resource($lockHandle)) {
                @fclose($lockHandle);
            }
        }
    }

    private function resolveRestartLockPath(string $serverDir): string
    {
        $cacheDir = storage_path('framework/cache');
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            return $cacheDir . DIRECTORY_SEPARATOR . 'wa_bridge_restart.lock';
        }

        return $serverDir . DIRECTORY_SEPARATOR . '.restart.lock';
    }

    private function stopExistingLinuxBridge(string $serverDir, string $socketPath): void
    {
        $killed = false;
        $pidFile = $serverDir . DIRECTORY_SEPARATOR . 'server.pid';
        if (is_file($pidFile)) {
            $oldPid = (int) trim((string) @file_get_contents($pidFile));
            if ($oldPid > 1 && $this->isBridgeProcessPid($oldPid)) {
                if (function_exists('posix_kill')) {
                    @posix_kill($oldPid, 9);
                } else {
                    $this->runShellCommand('kill -9 ' . $oldPid . ' 2>/dev/null');
                }
                $killed = true;
            }
            @unlink($pidFile);
        }

        // Character class [w] prevents pkill -f from matching its own /bin/sh -c command line.
        $pkillResult = $this->runShellCommand("pkill -9 -f '[w]hatsapp-session-server/server.js' 2>/dev/null");
        if ($killed || ($pkillResult['exitCode'] ?? null) === 0) {
            usleep(350000);
        }

        if (file_exists($socketPath)) {
            @unlink($socketPath);
        }
    }

    private function isBridgeProcessPid(int $pid): bool
    {
        $cmdlinePath = "/proc/{$pid}/cmdline";
        if (@is_readable($cmdlinePath)) {
            $cmdline = str_replace("\0", ' ', (string) @file_get_contents($cmdlinePath));
            return str_contains($cmdline, 'server.js') || str_contains($cmdline, 'node');
        }

        return true;
    }

    private function isLinuxPidAlive(int $pid): bool
    {
        if ($pid <= 1) {
            return false;
        }
        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }
        if (@is_dir("/proc/{$pid}")) {
            return true;
        }
        $check = $this->runShellCommand('kill -0 ' . $pid . ' 2>/dev/null');
        return ($check['exitCode'] ?? 1) === 0;
    }

    private function spawnLinuxBridge(
        string $serverDir,
        string $serverFile,
        string $socketPath,
        int $port,
        string $logFile,
        string $home,
        string $nodeBin
    ): array {
        $nvmBins = $home !== '' ? (@glob($home . '/.nvm/versions/node/*/bin') ?: []) : [];
        if (count($nvmBins) > 1) {
            usort($nvmBins, static fn (string $a, string $b): int => version_compare(
                ltrim(basename(dirname($b)), 'v'),
                ltrim(basename(dirname($a)), 'v')
            ));
        }

        $pathParts = array_values(array_unique(array_filter([
            str_contains($nodeBin, '/') ? dirname($nodeBin) : '',
            $nvmBins[0] ?? '',
            '/usr/local/bin',
            '/usr/bin',
            '/bin',
        ])));
        $pathString = implode(':', $pathParts);

        $envVars = [
            'WHATSAPP_SESSION_PORT=' . escapeshellarg((string) $port),
            'WHATSAPP_SESSION_SOCKET=' . escapeshellarg($socketPath),
            'WHATSAPP_SESSION_SECRET=' . escapeshellarg($this->secretKey),
        ];
        if ($home !== '') {
            $envVars[] = 'HOME=' . escapeshellarg($home);
        }
        $envPrefix = implode(' ', $envVars);

        $startCmd = sprintf(
            'cd %s || exit 1; export PATH=%s; if command -v setsid >/dev/null 2>&1; then %s setsid nohup %s %s </dev/null >> %s 2>&1 & else %s nohup %s %s </dev/null >> %s 2>&1 & fi',
            escapeshellarg($serverDir),
            escapeshellarg($pathString),
            $envPrefix,
            escapeshellarg($nodeBin),
            escapeshellarg($serverFile),
            escapeshellarg($logFile),
            $envPrefix,
            escapeshellarg($nodeBin),
            escapeshellarg($serverFile),
            escapeshellarg($logFile)
        );

        return $this->runShellCommand($startCmd);
    }

    private function waitForBridgeOnline(float $maxSeconds): bool
    {
        $startedAt = microtime(true);
        usleep(800000);

        while (true) {
            if ($this->isServiceOnline()) {
                return true;
            }
            if ((microtime(true) - $startedAt) >= $maxSeconds) {
                return false;
            }
            usleep(500000);
        }
    }

    private function buildBridgeFailureMessage(
        string $serverDir,
        string $socketPath,
        string $logFile,
        int $logOffset,
        ?string $nodeBin,
        array $launchResult
    ): string {
        $pidFile = $serverDir . DIRECTORY_SEPARATOR . 'server.pid';
        $pid = is_file($pidFile) ? (int) trim((string) @file_get_contents($pidFile)) : 0;
        $pidAlive = PHP_OS_FAMILY !== 'Windows' && $pid > 1 ? $this->isLinuxPidAlive($pid) : null;
        $logSnippet = $this->readBridgeLogSnippet($logFile, $logOffset);

        Log::warning('WhatsappSessionService auto-start bridge unreachable', [
            'node_bin' => $nodeBin,
            'socket_path' => $socketPath,
            'socket_exists' => file_exists($socketPath),
            'base_url' => $this->baseUrl,
            'pid' => $pid ?: null,
            'pid_alive' => $pidAlive,
            'launch_exit' => $launchResult['exitCode'] ?? null,
            'launch_output' => $launchResult['output'] ?? null,
            'log_tail' => $logSnippet,
        ]);

        if ($logSnippet !== '') {
            return 'Auto-start failed to reach the WhatsApp Node bridge (' . $logSnippet . '). Check whatsapp-session-server/server.log.';
        }

        if ($launchResult['ran'] && ($launchResult['exitCode'] ?? 0) !== 0) {
            return 'Auto-start shell exited with code ' . $launchResult['exitCode'] . '. Check whatsapp-session-server/server.log or ensure cron (schedule:run / keep-alive.sh) is active.';
        }

        if ($pid > 1 && $pidAlive === false) {
            return 'WhatsApp Node bridge exited right after launch (shared hosting may block long-running web processes). Check whatsapp-session-server/server.log or enable keep-alive cron.';
        }

        return 'Auto-start was triggered, but the Node bridge is not reachable yet. Check whatsapp-session-server/server.log or ensure cron (schedule:run / keep-alive.sh) is active.';
    }

    private function readBridgeLogSnippet(string $logFile, int $offset): string
    {
        if (!is_file($logFile) || !is_readable($logFile)) {
            return '';
        }

        $size = (int) @filesize($logFile);
        $raw = '';
        if ($size > $offset && ($size - $offset) <= 8192) {
            $handle = @fopen($logFile, 'rb');
            if (is_resource($handle)) {
                @fseek($handle, $offset);
                $raw = (string) @fread($handle, 8192);
                @fclose($handle);
            }
        } elseif ($size > 0) {
            $readLen = min($size, 4096);
            $handle = @fopen($logFile, 'rb');
            if (is_resource($handle)) {
                @fseek($handle, max(0, $size - $readLen));
                $raw = (string) @fread($handle, $readLen);
                @fclose($handle);
            }
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
        if (empty($lines)) {
            return '';
        }

        $tail = implode(' | ', array_slice($lines, -3));
        return Str::limit($tail, 200);
    }

    private function canRunShell(): bool
    {
        return function_exists('exec') || function_exists('proc_open') || function_exists('popen') || function_exists('shell_exec');
    }

    private function runShellCommand(string $command): array
    {
        if (function_exists('exec')) {
            $output = [];
            $exitCode = 0;
            @exec($command, $output, $exitCode);
            return [
                'ran' => true,
                'exitCode' => $exitCode,
                'output' => trim(implode("\n", $output)),
            ];
        }
        if (function_exists('proc_open')) {
            $proc = @proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
            $exitCode = is_resource($proc) ? @proc_close($proc) : 1;
            return ['ran' => true, 'exitCode' => $exitCode, 'output' => ''];
        }
        if (function_exists('popen')) {
            $handle = @popen($command, 'r');
            $exitCode = is_resource($handle) ? @pclose($handle) : 1;
            return ['ran' => true, 'exitCode' => $exitCode, 'output' => ''];
        }
        if (function_exists('shell_exec')) {
            $out = @shell_exec($command);
            return ['ran' => true, 'exitCode' => null, 'output' => trim((string) $out)];
        }

        return ['ran' => false, 'exitCode' => null, 'output' => ''];
    }

    private function resolveLinuxHome(): string
    {
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $pw = @posix_getpwuid(@posix_geteuid());
            if (!empty($pw['dir']) && $pw['dir'] !== '/' && is_dir($pw['dir'])) {
                return rtrim($pw['dir'], '/');
            }
        }
        $envHome = trim((string) getenv('HOME'));
        if ($envHome !== '' && $envHome !== '/' && is_dir($envHome)) {
            return rtrim($envHome, '/');
        }
        if (preg_match('#^(/home/[^/]+)#', base_path(), $matches) && is_dir($matches[1])) {
            return $matches[1];
        }
        $user = get_current_user();

        return $user ? '/home/' . $user : '';
    }

    private function resolveLinuxNodeBinary(string $home): string
    {
        $candidates = [];

        $configured = trim((string) (getenv('WHATSAPP_NODE_BINARY') ?: ''));
        if ($configured !== '') {
            $candidates[] = $configured;
        }

        if ($home !== '') {
            $nvmNodes = @glob($home . '/.nvm/versions/node/*/bin/node') ?: [];
            usort($nvmNodes, static fn (string $a, string $b): int => version_compare(
                ltrim(basename(dirname(dirname($b))), 'v'),
                ltrim(basename(dirname(dirname($a))), 'v')
            ));
            $candidates = array_merge($candidates, $nvmNodes);
        }

        $altNodes = @glob('/opt/alt/alt-nodejs*/root/usr/bin/node') ?: [];
        rsort($altNodes);
        $candidates = array_merge($candidates, $altNodes, ['/usr/local/bin/node', '/usr/bin/node', '/bin/node']);

        foreach (array_unique(array_filter($candidates)) as $cand) {
            if (@file_exists($cand) && @is_executable($cand) && $this->probeLinuxNodeBinary($cand)) {
                return $cand;
            }
        }

        foreach (['command -v node 2>/dev/null', 'which node 2>/dev/null'] as $probeCmd) {
            $res = $this->runShellCommand($probeCmd);
            $found = trim((string) ($res['output'] ?? ''));
            if ($found !== '' && $this->probeLinuxNodeBinary($found)) {
                return $found;
            }
        }

        return 'node';
    }

    private function probeLinuxNodeBinary(string $binary): bool
    {
        if (!function_exists('exec')) {
            return @is_executable($binary);
        }
        $out = [];
        $code = 1;
        @exec(escapeshellarg($binary) . ' -v 2>/dev/null', $out, $code);
        return $code === 0 && !empty($out);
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
