<?php

namespace App\Services\AiSeo;

use Illuminate\Support\Facades\DB;

final class Activity
{
    public function add(int $actor, string $event, array $details = []): void
    {
        DB::table('su_ai_seo_activity')->insert([
            'actor_id' => $actor, 'event' => $event,
            'details' => json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
