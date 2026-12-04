<?php

namespace App\Console\Commands;

use App\Enums\AccessLevel;
use App\Enums\SubmissionStatus;
use App\Models\DocumentFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ReleaseEmbargoesCommand extends Command
{
    protected $signature = 'repository:release-embargoes';

    protected $description = 'Membuka akses bab dokumen menjadi publik ketika tanggal embargo telah terlewati';

    public function handle(): int
    {
        $today = now()->toDateString();

        $files = DocumentFile::query()
            ->with('submission')
            ->whereNotNull('embargo_until')
            ->whereDate('embargo_until', '<=', $today)
            ->where('access_level', '!=', AccessLevel::Public->value)
            ->whereHas('submission', function ($query): void {
                $query->where('status', SubmissionStatus::Published->value);
            })
            ->get();

        $count = 0;
        foreach ($files as $file) {
            $oldLevel = $file->access_level->value;

            $file->update([
                'access_level' => AccessLevel::Public,
                'embargo_until' => null,
            ]);

            activity()
                ->performedOn($file)
                ->withProperties([
                    'reason' => 'embargo_expired',
                    'from_access_level' => $oldLevel,
                    'to_access_level' => AccessLevel::Public->value,
                ])
                ->log('Akses bab dibuka otomatis setelah masa embargo berakhir');

            Cache::forget("repository:work:{$file->submission->uuid}");
            $count++;
        }

        $this->info("Embargo dilepaskan untuk {$count} file bab.");

        return self::SUCCESS;
    }
}
