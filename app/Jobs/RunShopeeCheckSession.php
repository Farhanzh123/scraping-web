<?php

namespace App\Jobs;

use App\Models\ShopeeSessionStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Exception;

class RunShopeeCheckSession implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public function handle(): void
    {
        $sshKeyPath = storage_path('app/ssh/id_ed25519');
        $knownHostsPath = storage_path('app/ssh/known_hosts');
        $remoteTarget = 'root@python';
        $remoteDir = '/app/scraping-web/python';
        $remoteScript = '/app/scraping-web/python/check_session.py';

        $remoteCommand = 'cd ' . escapeshellarg($remoteDir) . ' && /usr/local/bin/python3 ' . escapeshellarg($remoteScript);

        $process = new Process([
            'ssh',
            '-i',
            $sshKeyPath,
            '-p',
            '22',
            '-o',
            'UserKnownHostsFile=' . $knownHostsPath,
            '-o',
            'StrictHostKeyChecking=accept-new',
            '-o',
            'BatchMode=yes',
            $remoteTarget,
            $remoteCommand,
        ]);

        $process->setTimeout(45);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = trim($process->getOutput());
        $data = json_decode($output, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new Exception('Output check_session.py bukan JSON valid: ' . $output);
        }

        ShopeeSessionStatus::updateOrCreate(
            ['id' => 1],
            [
                'session_state' => $data['session_state'] ?? 'disconnected',
                'status_message' => $data['status_message'] ?? 'Pengecekan selesai.',
                'chrome_connected' => (bool) ($data['chrome_connected'] ?? false),
                'affiliate_logged_in' => (bool) ($data['affiliate_logged_in'] ?? false),
                'last_checked_at' => now(),
            ]
        );

        Log::info('Shopee Auto Check Session:', $data);
    }
}