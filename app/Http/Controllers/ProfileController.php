<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const INTEREST_OPTIONS = ['Business', 'STEM', 'Programming', 'Science', 'Social Impact', 'Finance', 'English/IELTS', 'SAT-prep'];

    private const SUBJECT_OPTIONS = ['Mathematics', 'English', 'Physics', 'Biology', 'Economics', 'Computer Science', 'SAT', 'IELTS', 'University Admissions'];

    private const GOAL_OPTIONS = ['university', 'olympiads', 'internships', 'scholarships', 'summer_schools'];

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $customGoals = collect($request->user()->goals ?? [])
            ->reject(fn (string $goal): bool => in_array($goal, self::GOAL_OPTIONS, true))
            ->values()
            ->all();

        return view('profile.edit', [
            'user' => $request->user(),
            'interestOptions' => self::INTEREST_OPTIONS,
            'subjectOptions' => self::SUBJECT_OPTIONS,
            'goalOptions' => self::GOAL_OPTIONS,
            'customGoal' => implode(', ', $customGoals),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $request->user()->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $goals = $data['goals'];

        if (! empty($data['other_goal'])) {
            $goals[] = $data['other_goal'];
        }

        $request->user()->fill([
            'grade' => $data['grade'],
            'interests' => array_values($data['interests']),
            'subjects' => array_values($data['subjects']),
            'goals' => array_values($goals),
            'onboarded' => true,
        ]);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
