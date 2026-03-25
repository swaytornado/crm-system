<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Read-only settings
        $settings = [
            'available_timezones' => Config::get('app.timezones', ['UTC']),
            'available_locales' => Config::get('app.locales', ['en', 'ru']),
            'user_preferences' => [
                'ui_preferences' => $user->settings->ui_preferences ?? [],
                'notification_preferences' => $user->settings->notification_preferences ?? [],
                'pipeline_views' => $user->settings->pipeline_views ?? [],
            ],
        ];

        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'ui_preferences' => 'nullable|array',
            'notification_preferences' => 'nullable|array',
            'pipeline_views' => 'nullable|array',
        ]);

        $user = $request->user();

        // Store user settings (assuming a one-to-one relation)
        $user->settings()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'ui_preferences' => $validated['ui_preferences'] ?? $user->settings->ui_preferences ?? [],
                'notification_preferences' => $validated['notification_preferences'] ?? $user->settings->notification_preferences ?? [],
                'pipeline_views' => $validated['pipeline_views'] ?? $user->settings->pipeline_views ?? [],
            ]
        );

        return response()->json([
            'message' => 'Settings updated successfully',
        ]);
    }
}
