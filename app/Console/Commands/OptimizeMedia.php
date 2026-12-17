<?php

namespace App\Console\Commands;

use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Shrinks photos that were stored before uploads were optimised: same file name and format,
 * so every link keeps working — only smaller (resized, hidden data incl. GPS removed).
 *
 *   php artisan media:optimize           → report only, changes nothing
 *   php artisan media:optimize --apply   → shrink the files
 */
class OptimizeMedia extends Command
{
    protected $signature = 'media:optimize {--apply : Actually rewrite the files (without it, only a report is shown)}';

    protected $description = 'Shrink stored photos (resize + strip metadata). Dry run unless --apply is given.';

    /** folder on the public disk => longest side kept */
    private const FOLDERS = [
        'job-starts' => ImageOptimizer::PHOTO,
        'job-completions' => ImageOptimizer::PHOTO,
        'material-requests' => ImageOptimizer::PHOTO,
        'team' => ImageOptimizer::AVATAR,
        'users' => ImageOptimizer::AVATAR,
        'casual-job-quotations' => ImageOptimizer::DOCUMENT,
        'contracts' => ImageOptimizer::DOCUMENT,
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $this->line($apply ? '<comment>Shrinking photos…</comment>' : '<comment>Dry run — nothing is changed. Add --apply to shrink.</comment>');

        $rows = [];
        $totalBefore = $totalAfter = $count = 0;

        $targets = [];
        foreach (self::FOLDERS as $dir => $max) {
            foreach (Storage::disk('public')->allFiles($dir) as $f) {
                $targets[] = [$dir, Storage::disk('public')->path($f), $max];
            }
        }
        // profile photos saved by the old profile form under public/uploads/users
        foreach (glob(public_path('uploads/users/*')) ?: [] as $f) {
            $targets[] = ['uploads/users', $f, ImageOptimizer::AVATAR];
        }

        $byDir = [];
        foreach ($targets as [$dir, $abs, $max]) {
            $byDir[$dir] ??= ['files' => 0, 'shrunk' => 0, 'before' => 0, 'after' => 0];
            $byDir[$dir]['files']++;
            $size = (int) @filesize($abs);
            $res = ImageOptimizer::shrinkFile($abs, $max, $apply);
            $byDir[$dir]['before'] += $size;
            $byDir[$dir]['after'] += $res ? $res[1] : $size;
            if ($res) {
                $byDir[$dir]['shrunk']++;
                ImageOptimizer::forgetThumbnails(str_starts_with($abs, Storage::disk('public')->path('')) ? ltrim(substr($abs, strlen(Storage::disk('public')->path(''))), '/\\') : null);
            }
        }

        foreach ($byDir as $dir => $d) {
            $rows[] = [$dir, $d['files'], $d['shrunk'], $this->mb($d['before']), $this->mb($d['after'])];
            $totalBefore += $d['before'];
            $totalAfter += $d['after'];
            $count += $d['shrunk'];
        }
        $this->table(['Folder', 'Files', $apply ? 'Shrunk' : 'Would shrink', 'Size now', $apply ? 'Size after' : 'Size after (est.)'], $rows);
        $this->info(sprintf('%d file(s) %s: %s → %s (saves %s).', $count, $apply ? 'shrunk' : 'can be shrunk',
            $this->mb($totalBefore), $this->mb($totalAfter), $this->mb($totalBefore - $totalAfter)));

        return self::SUCCESS;
    }

    private function mb(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
    }
}
