<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class RunShopeeLogin implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $sshHost = env('PYTHON_SSH_HOST', 'python');
        $sshPort = env('PYTHON_SSH_PORT', '22');
        $sshUser = env('PYTHON_SSH_USER', 'root');
        $sshKey = env('PYTHON_SSH_KEY', '/root/.ssh/id_ed25519');
        $remoteScript = env('PYTHON_LOGIN_SCRIPT', '/app/scraping-web/python/shopee_login.py');
        $remoteDir = dirname($remoteScript);

        $remoteCommand = sprintf(
            'cd %s && python3 %s',
            escapeshellarg($remoteDir),
            escapeshellarg($remoteScript)
        );

        $process = new Process([
            'ssh',
            '-i', $sshKey,
            '-p', (string) $sshPort,
            '-o', 'StrictHostKeyChecking=accept-new',
            '-o', 'BatchMode=yes',
            "{$sshUser}@{$sshHost}",
            $remoteCommand,
        ]);

        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
    }
}