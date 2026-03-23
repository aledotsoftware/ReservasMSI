<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DemoSettingsController extends Controller
{
    private const CACHE_KEY = 'demo_settings';

    public function show()
    {
        return response()->json([
            'data' => $this->currentSettings(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'last_call_buffer' => ['required', 'integer', 'min:15', 'max:240'],
            'allow_feriados' => ['required', 'boolean'],
            'holiday_dates' => ['nullable', 'array'],
            'holiday_dates.*' => ['date_format:Y-m-d'],
        ]);

        Cache::forever(self::CACHE_KEY, [
            'last_call_buffer' => (int) $validated['last_call_buffer'],
            'allow_feriados' => (bool) $validated['allow_feriados'],
            'holiday_dates' => collect($validated['holiday_dates'] ?? [])
                ->map(fn ($date) => (string) $date)
                ->unique()
                ->values()
                ->all(),
        ]);

        return response()->json([
            'message' => 'Configuracion demo actualizada correctamente.',
            'data' => $this->currentSettings(),
        ]);
    }

    private function currentSettings(): array
    {
        $cached = Cache::get(self::CACHE_KEY, []);

        return [
            'last_call_buffer' => (int) ($cached['last_call_buffer'] ?? config('app.last_call_buffer', 15)),
            'allow_feriados' => filter_var(
                $cached['allow_feriados'] ?? config('app.allow_feriados', false),
                FILTER_VALIDATE_BOOLEAN
            ),
            'holiday_dates' => collect($cached['holiday_dates'] ?? [])->values()->all(),
            'timezone' => config('app.reservation_timezone'),
            'current_time' => now(config('app.reservation_timezone'))->toIso8601String(),
        ];
    }
}
