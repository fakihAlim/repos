<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Submission extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'uuid',
        'type',
        'author_id',
        'submitted_by_id',
        'title',
        'abstract_id',
        'abstract_en',
        'keywords',
        'year',
        'status',
        'advisors',
        'authors_list',
        'journal_name',
        'volume_issue',
        'doi_url',
        'validated_by_id',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $submission): void {
            if (empty($submission->uuid)) {
                $submission->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => SubmissionType::class,
            'status' => SubmissionStatus::class,
            'year' => 'integer',
            'advisors' => 'array',
            'authors_list' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'title', 'year', 'validated_by_id', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class)->orderBy('sort_order');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', SubmissionStatus::Published->value);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
        $isPgsql = DB::connection($this->getConnectionName())->getDriverName() === 'pgsql';

        return $query->where(function (Builder $q) use ($term, $like, $isPgsql): void {
            if ($isPgsql) {
                $q->whereRaw(
                    "to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(keywords, '') || ' ' || coalesce(abstract_id, '') || ' ' || coalesce(abstract_en, '')) @@ plainto_tsquery('simple', ?)",
                    [$term]
                );
            } else {
                $q->where('title', 'like', $like)
                    ->orWhere('keywords', 'like', $like)
                    ->orWhere('abstract_id', 'like', $like)
                    ->orWhere('abstract_en', 'like', $like)
                    ->orWhere('journal_name', 'like', $like);
            }

            $q->orWhereHas('author', function (Builder $authorQuery) use ($like): void {
                $authorQuery->where('name', 'like', $like)
                    ->orWhere('nim_nidn', 'like', $like)
                    ->orWhere('prodi', 'like', $like);
            });
        });
    }

    /**
     * @return list<string>
     */
    public function keywordList(): array
    {
        if (empty($this->keywords)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->keywords))));
    }

    /**
     * @return list<string>
     */
    public function authorNamesForCitation(): array
    {
        if ($this->type === SubmissionType::Jurnal && ! empty($this->authors_list)) {
            return array_values(array_filter(array_map('trim', $this->authors_list)));
        }

        return array_filter([$this->author?->name]);
    }
}
