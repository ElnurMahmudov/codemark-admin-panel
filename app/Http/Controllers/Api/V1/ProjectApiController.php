<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TestimonialResource;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = $request->get('locale', app()->getLocale() ?: 'az');
        $categorySlug = $request->get('category');
        $featuredOnly = $request->boolean('featured');
        $page = max(1, $request->integer('page', 1));
        $perPage = min(100, max(1, $request->integer('per_page', 8)));

        $query = Project::query()
            ->with(['category', 'tags', 'customer', 'imageMedia'])
            ->published();

        if ($featuredOnly) {
            $query->where('is_featured', true);
        }

        if ($categorySlug) {
            $query->whereHas('category', function ($q) use ($categorySlug, $locale) {
                $q->where("slug->{$locale}", $categorySlug)
                  ->orWhere('slug->az', $categorySlug);
            });
        }

        $pageOfProjects = $query->orderBy('id')->paginate($perPage, page: $page);
        $projects = $pageOfProjects->getCollection()->map(function ($project) use ($locale) {
            $slugs = $project->localizedSlugs();

            return [
                'id' => $project->project_code,
                'slug' => $slugs[$locale] ?? $project->project_code,
                'slugs' => $slugs,
                'title' => $project->getTranslation('title', $locale) ?: $project->title,
                'client' => $project->client_name,
                'category' => $project->category ? ($project->category->getTranslation('name', $locale) ?: $project->category->name) : null,
                'description' => $project->getTranslation('description', $locale) ?: $project->description,
                'image' => $project->image_url,
                'tags' => $project->tags->map(fn ($tag) => $tag->getTranslation('name', $locale) ?: (is_array($tag->name) ? ($tag->name[$locale] ?? reset($tag->name)) : $tag->name))->values()->all(),
                'bgLight' => $project->bg_light,
                'bgDark' => $project->bg_dark,
                'year' => $project->year,
                'specs' => $project->getTranslation('specs', $locale) ?: ($project->specs ?? []),
                'challenge' => $project->getTranslation('challenge', $locale) ?: $project->challenge,
                'solution' => $project->getTranslation('solution', $locale) ?: $project->solution,
                'overview' => $project->getTranslation('overview', $locale) ?: ($project->overview ?? []),
                'features' => $project->getTranslation('features', $locale) ?: ($project->features ?? []),
                'results' => $project->getTranslation('results', $locale) ?: ($project->results ?? []),
                'viewsCount' => $project->views_count,
                'websiteUrl' => $project->website_url,
                'gallery' => $project->gallery_urls,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $projects,
            'meta' => [
                'currentPage' => $pageOfProjects->currentPage(),
                'lastPage' => $pageOfProjects->lastPage(),
                'perPage' => $pageOfProjects->perPage(),
                'total' => $pageOfProjects->total(),
            ],
        ]);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $locale = $request->get('locale', app()->getLocale() ?: 'az');

        $locale = in_array($locale, ['az', 'en', 'ru'], true) ? $locale : 'az';
        $projects = Project::query()->with(['category', 'tags', 'customer', 'imageMedia'])->where('is_published', true);
        $project = (clone $projects)->where("slug->{$locale}", $code)->first()
            ?? (clone $projects)->where('project_code', $code)->first()
            ?? (clone $projects)->where(function ($query) use ($code) {
                $query->where('slug->az', $code)->orWhere('slug->en', $code)->orWhere('slug->ru', $code);
            })->first()
            ?? $projects->whereIn('id', function ($query) use ($locale, $code) {
                $query->select('project_id')->from('project_url_aliases')
                    ->where('locale', $locale)->where('slug', $code);
            })->firstOrFail();
        $slugs = $project->localizedSlugs();
        $testimonials = Testimonial::query()->active()->visibleOnProject($project)
            ->with(['company', 'project', 'avatar'])->get();
        $relatedProjects = $project->customer_logo_id === null ? [] : Project::query()
            ->published()
            ->where('customer_logo_id', $project->customer_logo_id)
            ->whereKeyNot($project->getKey())
            ->orderBy('id')
            ->with('imageMedia')
            ->get()
            ->map(fn (Project $related) => [
                'id' => $related->project_code,
                'slug' => $related->localizedSlugs()[$locale],
                'title' => $related->getTranslation('title', $locale) ?: $related->title,
                'image' => $related->image_url,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $project->project_code,
                'slug' => $slugs[$locale] ?? $project->project_code,
                'slugs' => $slugs,
                'title' => $project->getTranslation('title', $locale) ?: $project->title,
                'client' => $project->client_name,
                'category' => $project->category ? ($project->category->getTranslation('name', $locale) ?: $project->category->name) : null,
                'description' => $project->getTranslation('description', $locale) ?: $project->description,
                'image' => $project->image_url,
                'tags' => $project->tags->map(fn ($tag) => $tag->getTranslation('name', $locale) ?: (is_array($tag->name) ? ($tag->name[$locale] ?? reset($tag->name)) : $tag->name))->values()->all(),
                'bgLight' => $project->bg_light,
                'bgDark' => $project->bg_dark,
                'year' => $project->year,
                'specs' => $this->detailSpecs($project, $locale),
                'challenge' => $project->getTranslation('challenge', $locale) ?: $project->challenge,
                'solution' => $project->getTranslation('solution', $locale) ?: $project->solution,
                'overview' => $project->getTranslation('overview', $locale) ?: ($project->overview ?? []),
                'features' => $project->getTranslation('features', $locale) ?: ($project->features ?? []),
                'results' => $project->getTranslation('results', $locale) ?: ($project->results ?? []),
                'viewsCount' => $project->views_count,
                'websiteUrl' => $project->website_url,
                'gallery' => $project->gallery_urls,
                'testimonials' => TestimonialResource::collection($testimonials)->resolve($request),
                'relatedProjects' => $relatedProjects,
                'seo' => [
                    'metaTitle' => $project->getTranslation('meta_title', $locale) ?: $project->meta_title,
                    'metaDescription' => $project->getTranslation('meta_description', $locale) ?: $project->meta_description,
                ],
            ],
        ]);
    }

    private function detailSpecs(Project $project, string $locale): array
    {
        $specs = $project->getTranslation('specs', $locale) ?: ($project->specs ?? []);

        foreach ($specs as &$spec) {
            if (in_array(mb_strtolower(trim($spec['label'] ?? '')), ['müştəri', 'client', 'клиент'], true)) {
                $spec['value'] = $project->client_name;
            }
        }

        return $specs;
    }

    public function categories(Request $request): JsonResponse
    {
        $locale = $request->get('locale', app()->getLocale() ?: 'az');

        $categories = ProjectCategory::query()
            ->active()
            ->get()
            ->map(function ($cat) use ($locale) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->getTranslation('name', $locale) ?: $cat->name,
                    'slug' => $cat->getTranslation('slug', $locale) ?: $cat->slug,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }
}
