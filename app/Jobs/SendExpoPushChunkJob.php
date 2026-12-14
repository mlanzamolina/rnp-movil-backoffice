<?php

namespace App\Jobs;

use App\Services\ExpoPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendExpoPushChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        private array $messages,
        private int $batchIndex,
        private int $blogId
    ) {}

    public function handle(ExpoPushService $expo)
    {
        try {
            $expo->send($this->messages);

            Log::info('Expo chunk enviado', [
                'blog_id' => $this->blogId,
                'batch' => $this->batchIndex,
                'messages' => count($this->messages),
            ]);

        } catch (Throwable $e) {

            Log::error('Error enviando chunk Expo', [
                'blog_id' => $this->blogId,
                'batch' => $this->batchIndex,
                'error' => $e->getMessage(),
            ]);

            throw $e; // permite retry automático
        }
    }
}
