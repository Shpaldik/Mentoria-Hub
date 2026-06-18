<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (auth()->user()->onboarded) {
            return redirect()->route('dashboard');
        }

        return view('onboarding', [
            'interests' => ['Business', 'STEM', 'Programming', 'Science', 'Social Impact', 'Finance', 'English/IELTS', 'SAT-prep'],
            'subjects' => ['Mathematics', 'English', 'Physics', 'Biology', 'Economics', 'Computer Science', 'SAT', 'IELTS', 'University Admissions'],
            'goals' => ['university', 'olympiads', 'internships', 'scholarships', 'summer_schools'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'grade' => ['required', 'integer', 'between:8,11'],
            'interests' => ['required', 'array', 'min:1'],
            'interests.*' => ['string', 'max:50'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['string', 'max:80'],
            'goals' => ['required', 'array', 'min:1'],
            'goals.*' => ['string', 'max:80'],
            'other_goal' => ['nullable', 'string', 'max:180'],
        ]);

        $goals = $data['goals'];

        if (! empty($data['other_goal'])) {
            $goals[] = $data['other_goal'];
        }

        $request->user()->update([
            'grade' => $data['grade'],
            'interests' => array_values($data['interests']),
            'subjects' => array_values($data['subjects']),
            'goals' => array_values($goals),
            'onboarded' => true,
        ]);

        return redirect()->route('dashboard')->with('status', __('messages.onboarding_saved'));
    }
}
