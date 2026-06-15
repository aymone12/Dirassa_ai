<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\PlannerVideoRecommendation;
use App\Services\YouTubeThumbnailService;
use Illuminate\Console\Command;

class RepairYouTubeThumbnails extends Command
{
    protected $signature = 'youtube:repair-thumbnails';

    protected $description = 'Normalize stored YouTube thumbnails and clear invalid placeholder video thumbnails.';

    public function handle(YouTubeThumbnailService $thumbnails): int
    {
        $courses = 0;
        $recommendations = 0;

        Course::query()->chunkById(100, function ($rows) use ($thumbnails, &$courses) {
            /** @var Course $course */
            foreach ($rows as $course) {
                $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
                $videoId = $metadata['id'] ?? $thumbnails->videoIdFromUrl($course->youtube_link);
                $thumbnail = $thumbnails->normalize($course->thumbnail_url, $videoId, $course->youtube_link);

                if (($metadata['thumbnail'] ?? null) !== $thumbnail) {
                    $metadata['thumbnail'] = $thumbnail;
                }

                $course->forceFill([
                    'thumbnail_url' => $thumbnail,
                    'youtube_metadata' => $metadata,
                ])->save();

                $courses++;
            }
        });

        PlannerVideoRecommendation::query()->chunkById(100, function ($rows) use ($thumbnails, &$recommendations) {
            /** @var PlannerVideoRecommendation $recommendation */
            foreach ($rows as $recommendation) {
                $thumbnail = $thumbnails->normalize(
                    $recommendation->thumbnail,
                    $recommendation->video_id,
                    $recommendation->youtube_url,
                );

                $recommendation->forceFill([
                    'thumbnail' => $thumbnail,
                    'has_trusted_video' => $thumbnail !== null && $recommendation->video_id !== null,
                    'is_approved' => $thumbnail !== null && $recommendation->video_id !== null,
                ])->save();

                $recommendations++;
            }
        });

        $this->info("Repaired {$courses} courses and {$recommendations} planner video recommendations.");

        return 0;
    }
}
