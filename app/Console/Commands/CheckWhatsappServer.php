<?php

namespace App\Console\Commands;

use App\Services\WhatsappSessionService;
use Illuminate\Console\Command;

class CheckWhatsappServer extends Command
{
    protected $signature = 'whatsapp:check-server {--restart : Force restart the node server if stopped}';

    protected $description = 'Check WhatsApp QR & session bridge Node.js server health status and test auto-restart';

    public function handle(WhatsappSessionService $sessionService): int
    {
        $this->info('=================================================');
        $this->info(' WhatsApp Session Server (Node.js) Diagnostic');
        $this->info('=================================================');

        $serverDir = base_path('whatsapp-session-server');
        $serverFile = $serverDir . '/server.js';
        $logFile = $serverDir . '/server.log';

        if (!file_exists($serverFile)) {
            $this->error("server.js not found at: {$serverFile}");
            return Command::FAILURE;
        }
        $this->line("Directory: <comment>{$serverDir}</comment>");
        $this->line('server.js: <info>Found</info>');

        $isBridgeOnline = false;
        try {
            $isBridgeOnline = $sessionService->isServiceOnline();
        } catch (\Throwable $e) {
            $isBridgeOnline = false;
        }

        $socketPath = config('services.whatsapp_session.socket') ?: env('WHATSAPP_SESSION_SOCKET', '/tmp/main_crm_wa_session.sock');
        $socketExists = !empty($socketPath) && file_exists($socketPath);
        if ($socketExists) {
            $this->line("UNIX Socket: <info>ONLINE / FOUND</info> ({$socketPath})");
        } else {
            $this->line("UNIX Socket: <comment>Not found</comment> ({$socketPath})");
        }

        $baseUrl = rtrim((string) (config('services.whatsapp_session.url') ?: env('WHATSAPP_SESSION_URL', 'http://127.0.0.1:3004')), '/');
        $secret = trim((string) (config('services.whatsapp_session.secret') ?: env('WHATSAPP_SESSION_SECRET', 'main_crm_wa_session_secret_2026')));
        $tcpUrl = $baseUrl . '/health';
        $tcpStatus = false;
        $tcpData = null;

        try {
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 2,
                    'ignore_errors' => true,
                    'header' => 'x-session-secret: ' . $secret . "\r\n",
                ],
            ]);
            $res = @file_get_contents($tcpUrl, false, $ctx);
            if ($res) {
                $decoded = json_decode($res, true);
                if (isset($decoded['status']) && $decoded['status'] === 'ok') {
                    $tcpStatus = true;
                    $tcpData = $decoded;
                }
            }
        } catch (\Throwable $e) {
            $tcpStatus = false;
        }

        if ($tcpStatus) {
            $uptime = isset($tcpData['uptime']) ? round($tcpData['uptime']) . 's' : 'N/A';
            $sessions = $tcpData['active_sessions'] ?? 0;
            $this->line("TCP ({$tcpUrl}): <info>ONLINE</info> (Uptime: {$uptime}, Active Sessions: {$sessions})");
        } else {
            $this->line("TCP ({$tcpUrl}): <comment>Blocked/Offline (Normal on some shared hosts; traffic may use UNIX socket)</comment>");
        }

        if ($isBridgeOnline) {
            $this->line('Laravel API Bridge: <info>CONNECTED & OPERATIONAL</info>');
        } else {
            $this->line('Laravel API Bridge: <error>DISCONNECTED</error>');
        }

        $processFound = false;
        $pids = [];
        if (function_exists('exec')) {
            if (PHP_OS_FAMILY === 'Windows') {
                @exec('tasklist /FI "IMAGENAME eq node.exe" 2>NUL', $pids);
                if (count($pids) > 2) {
                    $processFound = true;
                    $this->line('Process: <info>Running (node.exe detected on Windows)</info>');
                }
            } else {
                @exec('pgrep -f ' . escapeshellarg($serverFile) . ' 2>/dev/null', $pids);
                if (empty($pids)) {
                    @exec('pgrep -f "whatsapp-session-server/server.js" 2>/dev/null', $pids);
                }
                $pids = array_values(array_filter($pids, static fn ($p) => (int) $p !== getmypid()));
                if (!empty($pids)) {
                    $processFound = true;
                    $this->line('Process: <info>Running</info> (PIDs: ' . implode(', ', $pids) . ')');
                }
            }
        }

        if (!$processFound) {
            $this->line('Process: <comment>No active server.js process found</comment>');
        }

        $isHealthy = $isBridgeOnline || ($socketExists && $processFound) || $tcpStatus;
        $forceRestart = (bool) $this->option('restart');

        $this->newLine();
        if ($isHealthy && !$forceRestart) {
            $this->info('WhatsApp Session Bridge is HEALTHY and operational!');
        } else {
            if ($forceRestart) {
                $this->warn('Force restart requested via [--restart]. Stopping and reloading server.js...');
            } else {
                $this->error('WhatsApp Session Bridge is DOWN / OFFLINE!');
            }

            if ($forceRestart || $this->confirm('Would you like to start the Node server now?', true)) {
                $this->line('Starting Node server in background...');
                $result = $sessionService->restartServer();
                if (!empty($result['bridgeOnline'])) {
                    $this->info('SUCCESS! Node server is now ONLINE & Bridge is CONNECTED!');
                    $isBridgeOnline = true;
                } else {
                    $this->warn($result['message'] ?? 'Bridge not responding yet. Check recent logs below.');
                }
            }
        }

        if (file_exists($logFile)) {
            $this->newLine();
            $this->line("<comment>Recent Logs ({$logFile}):</comment>");
            $lines = file($logFile);
            $lastLines = array_slice($lines, -8);
            foreach ($lastLines as $l) {
                $this->line('  ' . trim($l));
            }
        }

        $this->newLine();
        return ($isBridgeOnline || $tcpStatus) ? Command::SUCCESS : Command::FAILURE;
    }
}
