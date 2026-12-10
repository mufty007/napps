<?php

namespace App\Http\Controllers;

use App\Support\ChapterDirectory;
use Illuminate\View\View;

/**
 * Public directory of NAPPS state chapters.
 */
class PublicChaptersController extends Controller
{
    public function __invoke(): View
    {
        return view('public.chapters', ['states' => ChapterDirectory::all()]);
    }
}
