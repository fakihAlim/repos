<?php

namespace App\Models;

use App\Enums\AccessLevel;
use App\Enums\RenderStatus;
use App\Enums\ReviewStatus;
use App\Enums\SectionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DocumentFile extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'uuid',
        'submission_id',
        'section_type',
        'sort_order',
        'storage_disk',
        'stored_path',
        'original_name',
        'mime_type',
        'file_size',
        'access_level',
        'embargo_until',
        'review_status',
        'revision_note',
        'page_count',
        'render_status',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $file): void {
            if (empty($file->uuid)) {
                $file->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'section_type' => SectionType::class,
            'sort_order' => 'integer',
            'file_size' => 'integer',
            'access_level' => AccessLevel::class,
            'embargo_until' => 'date',
            'review_status' => ReviewStatus::class,
            'page_count' => 'integer',
            'render_status' => RenderStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['access_level', 'embargo_until', 'review_status', 'revision_note', 'stored_path'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function pagesDirectory(): string
    {
        return "pages/{$this->uuid}";
    }

    public function pageWebpPath(int $page): string
    {
        return "{$this->pagesDirectory()}/page-{$page}.webp";
    }

    public function formattedSize(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024))).' KB';
    }

    public function isEmbargoActive(): bool
    {
        return $this->embargo_until !== null && $this->embargo_until->isFuture();
    }
}
