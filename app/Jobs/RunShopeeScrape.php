<?php

namespace App\Jobs;

use App\Models\AffiliateSetting;
use App\Models\ProductScrape;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class RunShopeeScrape implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    protected string $keyword;
    protected int $limit;
    protected ?string $affiliateId;

    public function __construct(string $keyword, int $limit = 20, ?string $affiliateId = null)
    {
        $this->keyword = $keyword;
        $this->limit = $limit;
        $this->affiliateId = $affiliateId;
    }

    public function handle(): void
    {
        $sshKey = '/var/www/scraping-web/storage/app/ssh/id_ed25519';
        $sshTarget = 'root@python';
        $remoteScriptPath = '/app/scraping-web/python/shopee_scraper.py';
        $remoteWorkDir = '/app/scraping-web/python';

        $affiliateSetting = AffiliateSetting::first();
        $rawAffiliateId = !empty(trim((string) $this->affiliateId))
            ? trim((string) $this->affiliateId)
            : (!empty($affiliateSetting?->affiliate_id) ? (string) $affiliateSetting->affiliate_id : '11316621772');

        $affiliateId = trim(str_replace('an_', '', $rawAffiliateId));
        if ($affiliateId === '') {
            $affiliateId = '11316621772';
        }

        $remoteCommand = sprintf(
            'cd %s && python3 %s %s %s %s',
            escapeshellarg($remoteWorkDir),
            escapeshellarg($remoteScriptPath),
            escapeshellarg($this->keyword),
            escapeshellarg((string) $this->limit),
            escapeshellarg($affiliateId)
        );

        Log::info("Shopee Scraping Dispatch: keyword='{$this->keyword}', limit={$this->limit}, affiliate_id={$affiliateId}, script={$remoteScriptPath}");

        $process = new Process([
            'ssh',
            '-i',
            $sshKey,
            '-p',
            '22',
            '-o',
            'StrictHostKeyChecking=accept-new',
            '-o',
            'BatchMode=yes',
            $sshTarget,
            $remoteCommand,
        ]);

        $process->setTimeout($this->timeout);
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Shopee Scraping Job Failed: ' . $process->getErrorOutput());
            return;
        }

        $rawOutput = trim($process->getOutput());
        $products = json_decode($rawOutput, true);

        if (!is_array($products) || empty($products)) {
            Log::warning('Shopee Scraping: Tidak ada data produk yang ditemukan/dikembalikan.');
            return;
        }

        foreach ($products as $item) {
            $spesifikasiData = $item['spesifikasi'] ?? [];
            $spesifikasiJson = is_string($spesifikasiData) ? $spesifikasiData : json_encode($spesifikasiData);

            ProductScrape::updateOrCreate(
                [
                    'item_id' => (string) $item['item_id'],
                    'shop_id' => (string) $item['shop_id'],
                ],
                [
                    'keyword' => $this->keyword,
                    'judul' => $item['judul'] ?? 'Tanpa Judul',
                    'image_url' => $item['image_url'] ?? null,
                    'spesifikasi' => $spesifikasiJson,
                    'harga' => (int) ($item['harga'] ?? 0),
                    'terjual' => (int) ($item['terjual'] ?? 0),
                    'rating_produk' => (float) ($item['rating_produk'] ?? 0),
                    'total_ulasan_produk' => (int) ($item['total_ulasan_produk'] ?? 0),
                    'toko' => $item['toko'] ?? '-',
                    'rating_toko' => (float) ($item['rating_toko'] ?? 0),
                    'total_ulasan_toko' => (int) ($item['total_ulasan_toko'] ?? 0),
                    'deskripsi' => !empty($item['deskripsi']) ? $item['deskripsi'] : null,
                    'url_asli' => $item['url_asli'] ?? '',
                    'url_afiliasi' => $item['url_afiliasi'] ?? null,
                ],
            );
        }

        Log::info('Shopee Scraping Success: Berhasil menyimpan ' . count($products) . " produk untuk keyword '{$this->keyword}' menggunakan Affiliate ID: {$affiliateId}.");
    }
}
