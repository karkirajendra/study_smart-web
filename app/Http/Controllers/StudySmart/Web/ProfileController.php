<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        $profile = $user->profile;

        return Inertia::render('Profile', [
            'profile' => ['name' => $user->name, 'email' => $user->email, 'timezone' => $user->timezone],
            'study' => [
                'semester' => $profile?->semester,
                'weekly_target_hours' => $profile ? round($profile->weekly_target_minutes / 60, 1) : 10,
                'goals' => $profile?->goals,
                'preferred_resource_type' => $profile?->preferred_resource_type,
                'resource_types' => StudentProfile::RESOURCE_TYPES,
                'reminders_enabled' => $profile?->reminders_enabled ?? true,
                'reminder_time' => $profile ? substr((string) $profile->reminder_time, 0, 5) : '08:00',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'timezone'],
        ]);
        $request->user()->forceFill($data)->save();

        $study = $request->validate([
            'semester' => ['nullable', 'integer', 'between:1,8'],
            'weekly_target_hours' => ['required', 'numeric', 'between:1,80'],
            'goals' => ['nullable', 'string', 'max:1000'],
            'preferred_resource_type' => ['nullable', 'in:'.implode(',', StudentProfile::RESOURCE_TYPES)],
            'reminders_enabled' => ['sometimes', 'boolean'],
            'reminder_time' => ['sometimes', 'date_format:H:i'],
        ]);
        $request->user()->profile()->updateOrCreate(['user_id' => $request->user()->id], [
            'semester' => $study['semester'] ?? null,
            'weekly_target_minutes' => (int) round($study['weekly_target_hours'] * 60),
            'goals' => $study['goals'] ?? null,
            'preferred_resource_type' => $study['preferred_resource_type'] ?? null,
            'reminders_enabled' => $study['reminders_enabled'] ?? true,
            'reminder_time' => ($study['reminder_time'] ?? '08:00').':00',
        ]);

        return back()->with('status', 'Profile updated.');
    }
}
