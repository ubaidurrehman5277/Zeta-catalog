<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class ClearProductCache implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        Cache::forget('enabled_attributes');
        Cache::forget('active_regions');
        Cache::forget('title_attribute');
        Cache::forget('has_attribute_sorting');

        // Clear all product count caches
        Cache::flush(); // Or implement more granular clearing
    }
}
