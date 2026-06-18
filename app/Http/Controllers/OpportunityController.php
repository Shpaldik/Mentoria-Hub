<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Models\CommunityPost;
use App\Services\OpportunityNewsService;
use App\Services\OpportunityFitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OpportunityController extends Controller
{
    public function index(OpportunityFitService $fitService, OpportunityNewsService $newsService): View
    {
        $opportunities = Opportunity::query()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get();

        $user = auth()->user();
        $savedIds = auth()->check()
            ? auth()->user()->savedOpportunities()->pluck('opportunities.id')
            : collect();

        return view('opportunities.index', [
            'opportunities' => $opportunities,
            'opportunitiesPayload' => $opportunities->map(fn (Opportunity $opportunity) => [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'description' => Str::limit($opportunity->description, 150),
                'category' => $opportunity->category,
                'format' => $opportunity->format,
                'grade_min' => $opportunity->grade_min,
                'grade_max' => $opportunity->grade_max,
                'deadline' => $opportunity->deadline->format('Y-m-d'),
                'deadline_label' => $opportunity->deadline->translatedFormat('d M Y'),
                'image_url' => $opportunity->cover_image_url,
                'tags' => $opportunity->tags ?? [],
                'fit' => $fitService->analyzeOpportunity($opportunity, $user),
                'saved' => $savedIds->contains($opportunity->id),
                'show_url' => route('opportunities.show', $opportunity),
                'save_url' => route('opportunities.toggle-save', $opportunity),
            ])->values(),
            'categories' => ['Business', 'STEM', 'Social Impact', 'Finance', 'Programming', 'Science'],
            'formats' => ['online', 'offline', 'hybrid'],
            'grades' => [8, 9, 10, 11],
            'directions' => ['English/IELTS', 'SAT-prep', 'Leadership', 'Research', 'AI', 'hackathon'],
            'newsItems' => $newsService->latest(),
        ]);
    }

    public function show(Opportunity $opportunity, OpportunityFitService $fitService): View
    {
        $isSaved = auth()->check()
            ? auth()->user()->savedOpportunities()->where('opportunity_id', $opportunity->id)->exists()
            : false;
        $application = auth()->check()
            ? auth()->user()->opportunityApplications()->where('opportunity_id', $opportunity->id)->first()
            : null;
        $fit = $fitService->analyzeOpportunity($opportunity, auth()->user());
        $readiness = $fitService->readiness($opportunity, auth()->user(), $application);
        $opportunityComments = $opportunity->comments()
            ->whereNull('parent_id')
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();

        return view('opportunities.show', compact('opportunity', 'isSaved', 'application', 'fit', 'readiness', 'opportunityComments'));
    }

    public function apply(Opportunity $opportunity, OpportunityFitService $fitService): View
    {
        $application = auth()->user()
            ->opportunityApplications()
            ->where('opportunity_id', $opportunity->id)
            ->first();
        $fit = $fitService->analyzeOpportunity($opportunity, auth()->user());
        $readiness = $fitService->readiness($opportunity, auth()->user(), $application);

        return view('opportunities.apply', compact('opportunity', 'application', 'fit', 'readiness'));
    }

    public function submitApplication(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $data = $request->validate([
            'motivation' => ['required', 'string', 'min:40', 'max:2000'],
            'experience' => ['nullable', 'string', 'max:2000'],
            'portfolio_link' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
        ]);

        auth()->user()->opportunityApplications()->updateOrCreate(
            ['opportunity_id' => $opportunity->id],
            [
                ...$data,
                'status' => 'submitted',
                'submitted_at' => now(),
            ],
        );

        return redirect()
            ->route('opportunities.show', $opportunity)
            ->with('status', __('messages.application_submitted'));
    }

    public function toggleSave(Opportunity $opportunity): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $exists = $user->savedOpportunities()->where('opportunity_id', $opportunity->id)->exists();

        if ($exists) {
            $user->savedOpportunities()->detach($opportunity->id);
        } else {
            $user->savedOpportunities()->attach($opportunity->id);
        }

        if (request()->expectsJson()) {
            return response()->json(['saved' => ! $exists]);
        }

        return back()->with('status', ! $exists ? __('messages.saved') : __('messages.removed_from_saved'));
    }

    public function storeComment(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1200'],
            'sticker' => ['nullable', 'string', 'in:'.implode(',', CommunityPost::STICKERS)],
            'parent_id' => ['nullable', 'integer', 'exists:community_posts,id'],
        ]);
        $parent = $this->resolveParentPost($data['parent_id'] ?? null, $opportunity);

        $opportunity->communityPosts()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'type' => 'opportunity_comment',
            'sticker' => $data['sticker'] ?? null,
            'body' => $data['body'],
        ]);

        return redirect()
            ->to(route('opportunities.show', $opportunity).'#comments')
            ->with('status', $parent ? __('messages.reply_added') : __('messages.comment_added'));
    }

    private function resolveParentPost(?int $parentId, Opportunity $opportunity): ?CommunityPost
    {
        if (! $parentId) {
            return null;
        }

        abort_unless(auth()->user()?->hasRole(['admin', 'teacher']), 403);

        return CommunityPost::query()
            ->whereKey($parentId)
            ->where('type', 'opportunity_comment')
            ->whereNull('parent_id')
            ->where('commentable_type', $opportunity->getMorphClass())
            ->where('commentable_id', $opportunity->id)
            ->firstOrFail();
    }
}
