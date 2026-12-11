<?php

namespace App\Http\Controllers;

use App\Support\ChapterDirectory;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Public directory of NAPPS state chapters: filter by geopolitical zone or
 * search a state, its code or a chapter name, twelve states a page.
 */
class PublicChaptersController extends Controller
{
    private const PER_PAGE = 12;

    public function __invoke(Request $request): View
    {
        $all = ChapterDirectory::all();
        $zones = ChapterDirectory::zoneLabels();

        $filters = [
            'zone' => array_key_exists((string) $request->query('zone'), $zones) ? (string) $request->query('zone') : '',
            'q' => mb_substr(trim((string) $request->query('q')), 0, 80),
        ];

        $needle = mb_strtolower($filters['q']);
        $searched = array_values(array_filter($all, fn (array $state): bool => $needle === ''
            || str_contains(mb_strtolower($state['name'].' '.$state['code'].' '.implode(' ', $state['chapters'])), $needle)));

        // States per zone for the filter column (the search applies, the zone does not).
        $zoneCounts = array_count_values(array_filter(array_column($searched, 'zone')));

        $matches = array_values(array_filter($searched, fn (array $state): bool => $filters['zone'] === '' || $state['zone'] === $filters['zone']));

        $page = LengthAwarePaginator::resolveCurrentPage();
        $states = new LengthAwarePaginator(
            array_slice($matches, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($matches),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('public.chapters', [
            'states' => $states,
            'all' => $all,
            'zones' => $zones,
            'zoneCounts' => $zoneCounts,
            'searchedCount' => count($searched),
            'filters' => $filters,
            'filtered' => $filters['zone'] !== '' || $filters['q'] !== '',
        ]);
    }
}
