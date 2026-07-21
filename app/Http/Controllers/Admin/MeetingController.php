<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class AvailabilityController extends Controller
{
    public function fetch(Request $r)
    {
        $r->validate([
            'date'     => ['required','date'],             // e.g. 2025-08-18
            'start'    => ['nullable'],                    // e.g. 09:00
            'end'      => ['nullable'],                    // e.g. 17:00
            'interval' => ['nullable','integer','min:5'],  // GRID minutes for availabilityView
            'duration' => ['nullable','integer','min:5'],  // slot length minutes
            'gap'      => ['nullable','integer','min:0'],  // minutes after each slot
        ]);

        $tz        = auth()->user()->ms_timezone ?: 'Asia/Karachi';
        $date      = $r->date;
        $startTime = Carbon::parse(($date).' '.($r->start ?? '09:00'), $tz);
        $endTime   = Carbon::parse(($date).' '.($r->end   ?? '17:00'), $tz);

        // GRID = availabilityViewInterval (granularity)
        // Example for 30-min slots with 10-min gap: interval=10, duration=30, gap=10
        $grid     = (int)($r->input('interval', 10));  // minutes
        $duration = (int)($r->input('duration', 30));  // minutes
        $gap      = (int)($r->input('gap', 0));        // minutes

        // Safety: duration must be a multiple of grid (and gap ideally too)
        if ($duration % $grid !== 0) {
            return response()->json([
                'slots' => [],
                'error' => 'Duration must be a multiple of interval (grid) minutes.',
            ], 422);
        }

        $token = MsGraphController::token();

        $payload = [
            'schedules' => ['me'],
            'startTime' => [
                'dateTime' => $startTime->format('Y-m-d\TH:i:s'),
                'timeZone' => $tz
            ],
            'endTime'   => [
                'dateTime' => $endTime->format('Y-m-d\TH:i:s'),
                'timeZone' => $tz
            ],
            'availabilityViewInterval' => $grid,
        ];

        $resp = Http::withToken($token)
            ->post('https://graph.microsoft.com/v1.0/me/calendar/getSchedule', $payload);

        if (!$resp->ok()) {
            return response()->json([
                'slots' => [],
                'error' => 'Graph error: '.$resp->status(),
                'detail'=> $resp->json(),
            ], 502);
        }

        $data = $resp->json();
        $view = $data['value'][0]['availabilityView'] ?? ''; // string like "001001..."

        $slots = [];
        if ($view !== '') {
            $chars      = str_split($view);
            $totalSteps = count($chars);            // number of grid slots in the window
            $durSteps   = (int)($duration / $grid); // how many grid steps fit one slot
            $gapSteps   = $gap > 0 ? (int)ceil($gap / $grid) : 0;

            // Walk across the day in grid-steps
            $i = 0;
            while ($i + $durSteps <= $totalSteps) {
                // Check if next durSteps are free (all '0')
                $isFree = true;
                for ($k = 0; $k < $durSteps; $k++) {
                    if ($chars[$i + $k] !== '0') { $isFree = false; break; }
                }

                if ($isFree) {
                    $slotStart = $startTime->copy()->addMinutes($i * $grid);
                    $slotEnd   = $slotStart->copy()->addMinutes($duration);

                    $slots[] = [
                        'start' => $slotStart->toIso8601String(),
                        'end'   => $slotEnd->toIso8601String(),
                        'label' => $slotStart->format('D, d M · g:i A') . '–' . $slotEnd->format('g:i A'),
                    ];

                    // jump by duration + gap
                    $i += $durSteps + $gapSteps;
                } else {
                    // try next grid step
                    $i++;
                }
            }
        }

        return response()->json([
            'slots'    => $slots,
            'timezone' => $tz,
        ]);
    }
}
