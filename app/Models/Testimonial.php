<?php

namespace App\Models;

use App\Models\Concerns\InsertsFirstInSortOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\EloquentSortable\Sortable;
use Spatie\Translatable\HasTranslations;

class Testimonial extends Model implements Sortable
{
    use HasTranslations, InsertsFirstInSortOrder;

    public array $translatable = ['position', 'body'];

    protected $fillable = [
        'author_name',
        'customer_logo_id',
        'project_id',
        'position',
        'avatar_media_id',
        'rating',
        'body',
        'order_column',
        'is_active',
    ];

    protected $casts = ['rating' => 'integer', 'order_column' => 'integer', 'is_active' => 'boolean'];

    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::saving(function (Testimonial $testimonial) {
            Validator::make(
                ['rating' => $testimonial->getAttributes()['rating'] ?? null],
                ['rating' => ['required', 'integer', 'between:1,5']],
            )->validate();

            if ($testimonial->customer_logo_id && $testimonial->project_id && ! $testimonial->projectMatchesCompany()) {
                throw ValidationException::withMessages([
                    'project_id' => 'Seçilmiş layihə bu şirkətə aid olmalıdır.',
                ]);
            }
        });
    }

    private function projectMatchesCompany(): bool
    {
        $project = $this->project()->lockForUpdate()->first(['customer_logo_id']);

        return $project && (int) $project->customer_logo_id === (int) $this->customer_logo_id;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CustomerLogo::class, 'customer_logo_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order_column')->orderBy('id');
    }

    public function scopeVisibleOnProject(Builder $query, Project $project): Builder
    {
        return $query->where(function (Builder $query) use ($project) {
            $query->where('project_id', $project->getKey());

            if ($project->customer_logo_id !== null) {
                $query->orWhere(fn (Builder $companyReviews) => $companyReviews
                    ->whereNull('project_id')
                    ->where('customer_logo_id', $project->customer_logo_id));
            }
        });
    }
}
