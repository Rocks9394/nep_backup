<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Activity;

class DownloadRemoteImages extends Command
{
    protected $signature = 'images:download-remote';
    protected $description = 'Fetch third-party images from fitness365.me and save them locally';

    public function handle()
    {
        // Fetch matching records ensuring the image field is not null or empty
        $records = Activity::whereNotNull('image')
            ->where('image', '!=', '')
            ->where('image', 'LIKE', '%fitness365.me/wp-content/uploads%')
            ->get();

        $totalRecords = $records->count();

        if ($totalRecords === 0) {
            $this->info('No matching image URLs found in the database.');
            return;
        }

        $this->info("Found {$totalRecords} images to process. Starting download...");

        $bar = $this->output->createProgressBar($totalRecords);
        $bar->start();

        $successCount = 0;
        $failCount = 0;

        foreach ($records as $record) {
            $url = trim($record->image);

            // Double check to prevent processing empty strings
            if (empty($url)) {
                $bar->advance();
                continue;
            }

            try {
                $response = Http::timeout(15)->get($url);

                if ($response->successful()) {
                    $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';

                    $activity_id = $record->id;
                    $relativePath = 'activities/' .  'activity-' . $activity_id . '.' . $extension;

                    Storage::disk('public')->put($relativePath, $response->body());

                    $record->image_url = 'storage/' . $relativePath;
                    $record->save();

                    $successCount++;
                } else {
                    $failCount++;
                }
            } catch (\Exception $e) {
                $failCount++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Process completed!");
        $this->info("Successfully downloaded: {$successCount}");
        if ($failCount > 0) {
            $this->warn("Failed downloads: {$failCount}");
        }
    }
}