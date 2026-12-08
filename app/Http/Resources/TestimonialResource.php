<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestimonialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = $request->query('locale', app()->getLocale());
        $locale = in_array($locale, ['az', 'en', 'ru'], true) ? $locale : 'az';
        $project = $this->project?->is_published ? $this->project : null;

        return [
            'id' => $this->id,
            'authorName' => $this->author_name,
            'company' => $this->company ? ['id' => $this->company->id, 'name' => $this->company->name] : null,
            'position' => $this->getTranslation('position', $locale, false) ?: $this->getTranslation('position', 'az', false),
            'avatarUrl' => $this->avatar?->url,
            'rating' => $this->rating,
            'body' => $this->getTranslation('body', $locale, false) ?: $this->getTranslation('body', 'az', false),
            'project' => $project ? [
                'id' => $project->project_code,
                'title' => $project->getTranslation('title', $locale) ?: $project->title,
                'slug' => $project->localizedSlugs()[$locale],
            ] : null,
        ];
    }
}
