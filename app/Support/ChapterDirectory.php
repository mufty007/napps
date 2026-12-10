<?php

namespace App\Support;

use App\Enums\MembershipStatus;
use App\Models\Chapter;
use App\Models\School;
use App\Models\State;
use Illuminate\Support\Facades\Cache;

/**
 * The public list of state chapters (36 states and the FCT) with live counts,
 * for the landing page and /chapters. Cached as plain arrays: the cache never
 * unserialises models. Counts ignore the visitor's role scope on purpose.
 */
final class ChapterDirectory
{
    public const CACHE_KEY = 'public.chapters';

    /**
     * @return list<array{id: int, code: string, name: string, chapters: list<string>, schools: int}>
     */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(15), function (): array {
            $schools = School::withoutGlobalScopes()
                ->whereIn('membership_status', MembershipStatus::members())
                ->selectRaw('state_id, count(*) as aggregate')
                ->groupBy('state_id')
                ->pluck('aggregate', 'state_id');

            $chapters = Chapter::query()->orderBy('name')->get(['state_id', 'name'])->groupBy('state_id');

            return State::query()->orderBy('name')->get(['id', 'code', 'name'])
                ->map(fn (State $state): array => [
                    'id' => (int) $state->id,
                    'code' => (string) $state->code,
                    'name' => (string) $state->name,
                    'chapters' => $chapters->get($state->id, collect())->pluck('name')->map(fn ($name): string => (string) $name)->values()->all(),
                    'schools' => (int) ($schools[$state->id] ?? 0),
                ])
                ->values()
                ->all();
        });
    }
}
