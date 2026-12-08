<?php

namespace App\Observers;

use App\Models\BlogPost;
use App\Models\CustomerLogo;
use App\Models\Project;
use App\Models\Testimonial;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ContentRevalidationObserver
{
    public function saved($model): void
    {
        $this->triggerNextjsRevalidation($model);
    }

    public function deleted($model): void
    {
        $this->triggerNextjsRevalidation($model);
    }

    protected function triggerNextjsRevalidation($model): void
    {
        $tag = match (get_class($model)) {
            BlogPost::class => 'blog',
            Project::class, Testimonial::class => 'projects',
            CustomerLogo::class => 'all',
            default => 'all',
        };

        $connection = $model->getConnection();
        if ($connection->transactionLevel() > 0) {
            $connection->afterCommit(fn () => $this->revalidate($tag));

            return;
        }

        $this->revalidate($tag);
    }

    public function revalidate(string $tag): void
    {
        $secret = config('services.nextjs.revalidation_secret');
        $frontendUrl = config('services.nextjs.url'); // https://codemark.az

        if (! $frontendUrl || ! $secret) {
            return;
        }

        try {
            Http::timeout(3)->post("{$frontendUrl}/api/revalidate", [
                'secret' => $secret,
                'tag' => $tag,
            ]);
        } catch (Exception $e) {
            Log::error("Next.js revalidation failed: " . $e->getMessage());
        }
    }
}
