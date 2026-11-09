<?php

namespace App\Jobs;

use App\Services\ExternalNewsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncExternalNewsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public int $uniqueFor = 600;

    public function uniqueId(): string
    {
        return 'external-news-sync';
    }

    public function handle(ExternalNewsService $news): void
    {
        $result = $news->sync();

        Log::info('Scheduled news synchronization completed.', [
            'imported' => $result['imported'],
            'successful_sources' => count($result['successful']),
            'failed_sources' => count($result['failed']),
        ]);
    }
}
