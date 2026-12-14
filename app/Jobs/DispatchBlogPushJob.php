<?php

namespace App\Jobs;

use App\Models\Blog;
use App\Models\PushToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DispatchBlogPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $blogId
    ) {}

    public function handle()
    {
        $blog = Blog::findOrFail($this->blogId);

        $tokens = PushToken::where('disabled', false)
            ->pluck('expo_token');

        $totalTokens = $tokens->count();
        $batchIndex = 0;

        Log::info('------------------------------');
        Log::info('Inicio despacho push blog', [
            'blog_id' => $blog->id,
            'total_tokens' => $totalTokens,
        ]);

        foreach ($tokens->chunk(100) as $chunk) {

            $messages = $chunk->map(fn ($token) => [
                'to' => $token,
                'title' => str()->limit($blog->title, 95, '...'),
                'body' => str()->limit(trim(html_entity_decode(strip_tags($blog->short_description))),95,'...'),
                'sound' => 'default',
                'priority' => 'high',
                'channelId' => 'default',
                'data' => [
                    'blog_id' => $blog->id,
                    'messageType' => 'noticias',
                    'url' => "myapp://noticia/{$blog->id}",
                ],
            ])->toArray();
            
            
            SendExpoPushChunkJob::dispatch(
                $messages,
                ++$batchIndex,
                $blog->id
            )->onQueue('expo');
        }

        Log::info('Despacho de push completado', [
            'blog_id' => $blog->id,
            'total_batches' => $batchIndex,
        ]);
    }
}
