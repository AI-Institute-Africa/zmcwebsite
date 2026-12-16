<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Notice;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Notices and events exactly as the public website shows them, so the applicant
 * portal never shows different (or badly formatted) content.
 *
 * Visibility rules mirror Api\WebsiteApiController::notices()/events().
 */
class WebsiteContent
{
    public static function notices(int $limit = 20): Collection
    {
        return Notice::where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString()))
            ->orderByDesc('stick_to_top')
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public static function events(int $limit = 20): Collection
    {
        return Event::where('is_published', true)
            ->orderBy('starts_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public static function websiteUrl(string $path = ''): string
    {
        return rtrim((string) config('app.website_url'), '/') . '/' . ltrim($path, '/');
    }

    public static function noticeUrl(Notice $notice): string
    {
        return self::websiteUrl('notices/' . $notice->id);
    }

    public static function eventUrl(Event $event): string
    {
        return self::websiteUrl('events/' . $event->id);
    }

    public static function imageUrl(?string $path): ?string
    {
        return $path ? asset('storage/' . ltrim($path, '/')) : null;
    }

    /** Plain-text snippet: rich-text descriptions are HTML, never show raw tags or entities. */
    public static function snippet(?string $html, int $limit = 160): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/li|\/div|\/h[1-6])\b[^>]*>/i', ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, $limit);
    }
}
