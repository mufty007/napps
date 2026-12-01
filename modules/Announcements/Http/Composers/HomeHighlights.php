<?php

namespace Modules\Announcements\Http\Composers;

use Illuminate\View\View;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\NewsPost;

/**
 * Feeds the public landing page's "What's on" and "News" strips, so the
 * kernel's home page never reads this module's tables itself.
 */
class HomeHighlights
{
    public function compose(View $view): void
    {
        $view->with('homeEvents', Event::query()
            ->published()
            ->upcoming()
            ->whereNull('cancelled_at')
            ->with(['state:id,name', 'chapter:id,name', 'media'])
            ->withGoingCount()
            ->orderBy('starts_at')
            ->limit(3)
            ->get());

        $view->with('homeNews', NewsPost::query()
            ->published()
            ->where('audience', 'public')
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'slug', 'title', 'category', 'excerpt', 'body', 'published_at']));
    }
}
