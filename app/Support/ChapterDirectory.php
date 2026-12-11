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
    public const CACHE_KEY = 'public.chapters.v2';

    /**
     * Nigeria's six geopolitical zones, by ISO 3166-2:NG state code.
     *
     * @var array<string, list<string>>
     */
    public const ZONES = [
        'north-central' => ['BE', 'FC', 'KO', 'KW', 'NA', 'NI', 'PL'],
        'north-east' => ['AD', 'BA', 'BO', 'GO', 'TA', 'YO'],
        'north-west' => ['JI', 'KD', 'KE', 'KN', 'KT', 'SO', 'ZA'],
        'south-east' => ['AB', 'AN', 'EB', 'EN', 'IM'],
        'south-south' => ['AK', 'BY', 'CR', 'DE', 'ED', 'RI'],
        'south-west' => ['EK', 'LA', 'OG', 'ON', 'OS', 'OY'],
    ];

    /**
     * @return array<string, string>
     */
    public static function zoneLabels(): array
    {
        return [
            'north-central' => __('North Central'),
            'north-east' => __('North East'),
            'north-west' => __('North West'),
            'south-east' => __('South East'),
            'south-south' => __('South South'),
            'south-west' => __('South West'),
        ];
    }

    public static function zoneOf(string $code): ?string
    {
        foreach (self::ZONES as $zone => $codes) {
            if (in_array(strtoupper($code), $codes, true)) {
                return $zone;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: int, code: string, name: string, zone: string|null, chapters: list<string>, schools: int}>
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
                    'zone' => self::zoneOf((string) $state->code),
                    'chapters' => $chapters->get($state->id, collect())->pluck('name')->map(fn ($name): string => (string) $name)->values()->all(),
                    'schools' => (int) ($schools[$state->id] ?? 0),
                ])
                ->values()
                ->all();
        });
    }
}
