<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Opportunity;
use App\Services\OpportunityNewsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(OpportunityNewsService $newsService): View
    {
        return view('home', [
            'opportunityCount' => Opportunity::count(),
            'courseCount' => Course::count(),
            'featuredCourses' => Course::query()
                ->where('is_published', true)
                ->with('teacher')
                ->withCount(['lessons', 'enrollments'])
                ->latest()
                ->take(3)
                ->get(),
            'featuredOpportunities' => Opportunity::query()
                ->whereDate('deadline', '>=', now()->toDateString())
                ->orderBy('deadline')
                ->take(3)
                ->get(),
            'newsItems' => $newsService->latest(3),
        ]);
    }
}
