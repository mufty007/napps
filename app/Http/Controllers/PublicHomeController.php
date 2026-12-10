<?php

namespace App\Http\Controllers;

use App\Enums\MembershipStatus;
use App\Models\School;
use App\Support\ChapterDirectory;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * The public landing page: association figures from config, plus the live
 * count of member schools on this platform and the state chapters.
 */
class PublicHomeController extends Controller
{
    public function __invoke(): View
    {
        $schools = Cache::remember('public.home.schools', now()->addMinutes(15), fn (): int => School::withoutGlobalScopes()
            ->whereIn('membership_status', MembershipStatus::members())
            ->count());

        return view('public.home', [
            'schools' => $schools,
            'states' => ChapterDirectory::all(),
        ]);
    }
}
