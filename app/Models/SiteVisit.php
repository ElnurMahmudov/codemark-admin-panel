<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteVisit extends Model
{
    private const AI_SOURCES = [
        'chatgpt.com' => ['ChatGPT', ['chatgpt', 'openai', 'openai.com', 'com.openai.chatgpt']],
        'gemini.google.com' => ['Google Gemini', ['gemini', 'google-gemini', 'google_gemini', 'bard', 'bard.google.com', 'com.google.android.apps.bard']],
        'perplexity.ai' => ['Perplexity AI', ['perplexity', 'ai.perplexity.app.android']],
        'claude.ai' => ['Claude AI', ['claude', 'anthropic', 'anthropic.com', 'com.anthropic.claude']],
        'copilot.microsoft.com' => ['MS Copilot', ['copilot', 'microsoft-copilot', 'copilot.cloud.microsoft', 'com.microsoft.copilot']],
        'deepseek.com' => ['DeepSeek', ['deepseek', 'com.deepseek.chat']],
        'poe.com' => ['Poe', ['poe']],
    ];

    protected $fillable = [
        'url',
        'ip_hash',
        'visitable_type',
        'visitable_id',
        'device_type',
        'browser',
        'os',
        'referer',
        'country',
    ];

    public function visitable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', Carbon::today());
    }

    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth(),
        ]);
    }

    public function scopeLastMonth(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [
            Carbon::now()->subMonth()->startOfMonth(),
            Carbon::now()->subMonth()->endOfMonth(),
        ]);
    }

    public function scopeLastDays(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', Carbon::now()->subDays($days)->startOfDay());
    }

    public function scopeFromGoogle(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('referer', 'like', '%google.%')
              ->orWhere('referer', 'like', '%googlequicksearchbox%');
        })->whereNot(fn (Builder $query) => $query->fromAi());
    }

    public function scopeFromAi(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            foreach (self::AI_SOURCES as $host => [, $aliases]) {
                $query->orWhereIn('referer', [$host, ...$aliases]);

                foreach ([$host, ...$aliases] as $domain) {
                    if (str_contains($domain, '.')) {
                        $query->orWhere('referer', 'like', "%.{$domain}");
                    }
                }
            }
        });
    }

    public function scopeFromOtherSearch(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('referer', 'like', '%yandex%')
              ->orWhere('referer', 'like', '%ya.ru%')
              ->orWhere('referer', 'like', '%bing.com%')
              ->orWhere('referer', 'like', '%duckduckgo%')
              ->orWhere('referer', 'like', '%yahoo%')
              ->orWhere('referer', 'like', '%ecosia%')
              ->orWhere('referer', 'like', '%mail.ru%')
              ->orWhere('referer', 'like', '%baidu%');
        })->whereNot(fn (Builder $query) => $query->fromAi());
    }

    public function scopeFromSocial(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('referer', 'like', '%instagram%')
              ->orWhere('referer', 'like', '%linkedin%')
              ->orWhere('referer', 'like', '%lnkd.in%')
              ->orWhere('referer', 'like', '%facebook%')
              ->orWhere('referer', 'like', '%fb.com%')
              ->orWhere('referer', 'like', '%twitter%')
              ->orWhere('referer', 'like', '%x.com%')
              ->orWhere('referer', 't.co')
              ->orWhere('referer', 'like', '%tiktok%')
              ->orWhere('referer', 'like', '%youtube%')
              ->orWhere('referer', 'like', '%telegram%')
              ->orWhere('referer', 'like', '%t.me%')
              ->orWhere('referer', 'like', '%whatsapp%');
        });
    }

    public function scopeDirect(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('referer')
              ->orWhere('referer', 'direct')
              ->orWhere('referer', '');
        });
    }

    /**
     * Categorizes a raw referer string into structured metadata.
     *
     * @return array{type: string, category: string, label: string, icon: string, color: string}
     */
    public static function categorizeReferer(?string $referer): array
    {
        $ref = strtolower(trim($referer ?? ''));

        if (empty($ref) || $ref === 'direct' || $ref === 'none') {
            return [
                'type' => 'direct',
                'category' => 'Birbaşa Giriş',
                'label' => 'Birbaşa (Direct)',
                'icon' => 'heroicon-m-arrow-right-circle',
                'color' => 'gray',
            ];
        }

        if ($aiSource = self::aiSource($ref)) {
            return [
                'type' => 'ai',
                'category' => 'AI Tövsiyəsi',
                'label' => self::AI_SOURCES[$aiSource][0],
                'icon' => 'heroicon-m-sparkles',
                'color' => 'success',
            ];
        }

        if (str_contains($ref, 'google.') || str_contains($ref, 'googlequicksearchbox')) {
            return [
                'type' => 'google',
                'category' => 'Google Axtarış',
                'label' => 'Google',
                'icon' => 'heroicon-m-magnifying-glass',
                'color' => 'info',
            ];
        }

        // Other Search Engines
        if (
            str_contains($ref, 'yandex') || str_contains($ref, 'ya.ru') ||
            str_contains($ref, 'bing') ||
            str_contains($ref, 'duckduckgo') ||
            str_contains($ref, 'yahoo') ||
            str_contains($ref, 'ecosia') ||
            str_contains($ref, 'mail.ru') ||
            str_contains($ref, 'baidu')
        ) {
            $engineName = 'Digər Axtarış';
            if (str_contains($ref, 'yandex') || str_contains($ref, 'ya.ru')) $engineName = 'Yandex';
            elseif (str_contains($ref, 'bing')) $engineName = 'Bing';
            elseif (str_contains($ref, 'duckduckgo')) $engineName = 'DuckDuckGo';
            elseif (str_contains($ref, 'yahoo')) $engineName = 'Yahoo';

            return [
                'type' => 'search',
                'category' => 'Axtarış Platforması',
                'label' => $engineName,
                'icon' => 'heroicon-m-globe-alt',
                'color' => 'warning',
            ];
        }

        // Social Networks
        if (
            str_contains($ref, 'instagram') ||
            str_contains($ref, 'linkedin') || str_contains($ref, 'lnkd') ||
            str_contains($ref, 'facebook') || str_contains($ref, 'fb.com') ||
            str_contains($ref, 'twitter') || str_contains($ref, 'x.com') || $ref === 't.co' ||
            str_contains($ref, 'tiktok') ||
            str_contains($ref, 'youtube') ||
            str_contains($ref, 'telegram') || str_contains($ref, 't.me') ||
            str_contains($ref, 'whatsapp')
        ) {
            $socialName = 'Sosial Şəbəkə';
            if (str_contains($ref, 'instagram')) $socialName = 'Instagram';
            elseif (str_contains($ref, 'linkedin') || str_contains($ref, 'lnkd')) $socialName = 'LinkedIn';
            elseif (str_contains($ref, 'facebook') || str_contains($ref, 'fb')) $socialName = 'Facebook';
            elseif (str_contains($ref, 'twitter') || str_contains($ref, 'x.com') || $ref === 't.co') $socialName = 'X (Twitter)';
            elseif (str_contains($ref, 'tiktok')) $socialName = 'TikTok';
            elseif (str_contains($ref, 'youtube')) $socialName = 'YouTube';
            elseif (str_contains($ref, 'telegram') || str_contains($ref, 't.me')) $socialName = 'Telegram';
            elseif (str_contains($ref, 'whatsapp')) $socialName = 'WhatsApp';

            return [
                'type' => 'social',
                'category' => 'Sosial Şəbəkə',
                'label' => $socialName,
                'icon' => 'heroicon-m-share',
                'color' => 'danger',
            ];
        }

        return [
            'type' => 'referral',
            'category' => 'Xarici Keçid',
            'label' => $ref,
            'icon' => 'heroicon-m-arrow-top-right-on-square',
            'color' => 'primary',
        ];
    }

    private static function aiSource(string $source): ?string
    {
        $source = strtolower(rtrim(trim($source), '.'));

        foreach (self::AI_SOURCES as $host => [, $aliases]) {
            foreach ([$host, ...$aliases] as $domain) {
                if ($source === $domain || (str_contains($domain, '.') && str_ends_with($source, ".{$domain}"))) {
                    return $host;
                }
            }
        }

        return null;
    }

    private static function publicPath(string $url): string
    {
        $path = rawurldecode(parse_url($url, PHP_URL_PATH) ?: '/');

        return '/'.trim(preg_replace('#^/api/v1(?=/)#', '', $path), '/');
    }

    public static function resolveVisitable(string $url, bool $publishedOnly = false): BlogPost|Project|null
    {
        if (! preg_match('#^/(?:(?:az|en|ru)/)?(projects|layiheler|layihələr|proekty|blog|bloq)/([^/]+)$#', self::publicPath($url), $matches)) {
            return null;
        }

        [, $section, $slug] = $matches;
        $isBlog = in_array($section, ['blog', 'bloq'], true);
        $model = $isBlog ? BlogPost::class : Project::class;

        return $model::query()
            ->when($publishedOnly, fn (Builder $query) => $query->where('is_published', true))
            ->where(function (Builder $query) use ($slug, $isBlog) {
                $query->where('slug->az', $slug)->orWhere('slug->en', $slug)->orWhere('slug->ru', $slug);

                if (! $isBlog) {
                    $query->orWhere('project_code', $slug)
                        ->orWhereIn('id', fn ($aliases) => $aliases->select('project_id')->from('project_url_aliases')->where('slug', $slug));
                }
            })->first();
    }

    /**
     * @return array{name: string, type: string, color: string, path: string}
     */
    public static function resolvePageInfo(string $url, ?Model $visitable = null): array
    {
        $path = self::publicPath($url);
        $visitable ??= self::resolveVisitable($path);

        if ($visitable instanceof Project) {
            return [
                'name' => $visitable->getTranslation('title', 'az') ?: $visitable->project_code,
                'type' => 'Layihə Səhifəsi',
                'color' => 'warning',
                'path' => str_starts_with($url, '/api/') ? '/layiheler/'.$visitable->localizedSlugs()['az'] : $path,
            ];
        }

        if ($visitable instanceof BlogPost) {
            return [
                'name' => $visitable->getTranslation('title', 'az') ?: $visitable->slug,
                'type' => 'Bloq Məqaləsi',
                'color' => 'primary',
                'path' => str_starts_with($url, '/api/') ? '/bloq/'.$visitable->getTranslation('slug', 'az') : $path,
            ];
        }

        $section = preg_replace('#^/(az|en|ru)(?=/|$)#', '', $path) ?: '/';
        $name = match ($section) {
            '/' => 'Ana səhifə',
            '/projects', '/layiheler', '/layihələr', '/proekty' => 'Layihələr kataloqu',
            '/blog', '/bloq', '/articles', '/meqaleler', '/məqalələr' => 'Bloq / Məqalələr',
            '/about', '/about-us', '/haqqimizda', '/haqqımızda', '/o-nas' => 'Haqqımızda',
            '/services', '/xidmetler', '/xidmətlər', '/uslugi' => 'Xidmətlər',
            '/contact', '/elaqe', '/əlaqə', '/kontakty' => 'Əlaqə',
            '/faq', '/chasto-zadavaemye-voprosy' => 'Tez-tez verilən suallar',
            '/kariyera', '/careers', '/karera' => 'Karyera',
            '/qiymet-teklifi-al', '/get-a-quote', '/zaprosit-stoimost' => 'Qiymət təklifi',
            '/veb-sayt-hazirlanmasi', '/web-development', '/sozdanie-saytov' => 'Veb sayt hazırlanması',
            '/mobil-tetbiq-hazirlanmasi', '/mobile-app-development', '/razrabotka-mobilnyh-prilozheniy' => 'Mobil tətbiq hazırlanması',
            '/proqram-teminatinin-hazirlanmasi', '/software-development', '/razrabotka-programmnogo-obespecheniya' => 'Proqram təminatının hazırlanması',
            '/suni-intellekt-helleri', '/ai-solutions', '/resheniya-iskusstvennogo-intellekta' => 'Süni intellekt həlləri',
            '/smm-xidmeti', '/smm-services', '/smm-prodvizhenie' => 'SMM xidməti',
            '/seo-xidmeti', '/seo-services', '/seo-optimizaciya' => 'SEO xidməti',
            '/domen-hostinq', '/domain-hosting', '/domen-i-hosting' => 'Domen və hostinq',
            '/veb-saytlara-texniki-destek', '/technical-support', '/tehnicheskaya-podderzhka-saytov' => 'Texniki dəstək',
            '/korporativ-email', '/corporate-email', '/korporativnaya-pochta' => 'Korporativ e-poçt',
            '/mexfilik-siyaseti', '/privacy-policy', '/politika-konfidencialnosti' => 'Məxfilik siyasəti',
            '/sertler-ve-qaydalar', '/terms-and-conditions', '/usloviya-i-pravila' => 'Şərtlər və qaydalar',
            default => Str::headline(Str::afterLast($section, '/')),
        };

        return ['name' => $name, 'type' => 'Daxili səhifə', 'color' => 'gray', 'path' => $path];
    }

    private static function visitReferer(Request $request, string $url): string
    {
        parse_str(parse_url($url, PHP_URL_QUERY) ?: '', $tracking);
        $source = $tracking['utm_source'] ?? null;

        if (is_string($source) && ($aiSource = self::aiSource($source))) {
            return $aiSource;
        }

        foreach ([$request->input('referer'), $request->header('referer')] as $referer) {
            if (! is_string($referer) || ! $referer) {
                continue;
            }

            $host = strtolower(rtrim(parse_url($referer, PHP_URL_HOST) ?: '', '.'));
            $host = Str::chopStart($host, 'www.');

            if ($host && ! in_array($host, ['codemark.az', 'localhost', '127.0.0.1'], true) && ! str_ends_with($host, '.codemark.az')) {
                return self::aiSource($host) ?? mb_substr($host, 0, 255);
            }
        }

        return 'direct';
    }

    /**
     * Records a site visit from an HTTP request.
     */
    public static function recordVisit(Request $request, ?Model $visitable = null): self
    {
        $userAgent = $request->userAgent() ?? '';
        $url = $request->input('url') ?: '/';
        $urlPath = mb_substr('/'.trim(parse_url($url, PHP_URL_PATH) ?: '/', '/'), 0, 255);
        $refererHost = self::visitReferer($request, $url);

        // Detect device
        $device = 'desktop';
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) {
            $device = 'tablet';
        } elseif (preg_match('/(mobile|ipod|iphone|android|blackberry|iemobile)/i', $userAgent)) {
            $device = 'mobile';
        }

        // Detect browser
        $browser = 'Other';
        if (preg_match('/edg/i', $userAgent)) {
            $browser = 'Edge';
        } elseif (preg_match('/chrome|crios/i', $userAgent)) {
            $browser = 'Chrome';
        } elseif (preg_match('/safari/i', $userAgent)) {
            $browser = 'Safari';
        } elseif (preg_match('/firefox|fxios/i', $userAgent)) {
            $browser = 'Firefox';
        } elseif (preg_match('/opera|opr/i', $userAgent)) {
            $browser = 'Opera';
        }

        // Detect OS
        $os = 'Other';
        if (preg_match('/windows/i', $userAgent)) {
            $os = 'Windows';
        } elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) {
            $os = 'iOS';
        } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
            $os = 'macOS';
        } elseif (preg_match('/android/i', $userAgent)) {
            $os = 'Android';
        } elseif (preg_match('/linux/i', $userAgent)) {
            $os = 'Linux';
        }

        $ipHash = hash('sha256', ($request->ip() ?? '127.0.0.1') . config('app.key'));

        return static::create([
            'url' => $urlPath,
            'ip_hash' => $ipHash,
            'visitable_type' => $visitable ? get_class($visitable) : null,
            'visitable_id' => $visitable?->getKey(),
            'device_type' => $device,
            'browser' => $browser,
            'os' => $os,
            'referer' => $refererHost,
            'country' => $request->header('CF-IPCountry') ?: null,
        ]);
    }
}
