<?php

// app/Http/Controllers/Admin/AvailabilityController.php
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
            'date' => ['required','date'],          // e.g. 2025-08-15
            'start' => ['nullable'],                // e.g. 09:00
            'end'   => ['nullable'],                // e.g. 17:00
            'interval' => ['nullable','integer'],   // minutes
        ]);

        $tz = auth()->user()->ms_timezone ?: 'Asia/Karachi';
        $startTime = Carbon::parse(($r->date).' '.($r->start ?? '09:00'), $tz);
        $endTime   = Carbon::parse(($r->date).' '.($r->end   ?? '17:00'), $tz);
        $interval  = (int)($r->interval ?? 30);

        $token = MsGraphController::token();

        $payload = [
            'schedules' => ['me'],
            'startTime' => ['dateTime'=>$startTime->format('Y-m-d\TH:i:s'), 'timeZone'=>$tz],
            'endTime'   => ['dateTime'=>$endTime->format('Y-m-d\TH:i:s'),   'timeZone'=>$tz],
            'availabilityViewInterval' => $interval
        ];

        $resp = Http::withToken($token)
            ->post('https://graph.microsoft.com/v1.0/me/calendar/getSchedule', $payload)
            ->json();

        $view = $resp['value'][0]['availabilityView'] ?? '';
        $slots = [];
        if ($view) {
            $cursor = $startTime->copy();
            foreach (str_split($view) as $ch) {
                if ($ch === '0') { // free
                    $slots[] = [
                        'start' => $cursor->format('Y-m-d H:i'),
                        'label' => $cursor->format('g:i A'),
                    ];
                }
                $cursor->addMinutes($interval);
            }
        }

        return response()->json([
            'slots' => $slots,
            'timezone' => $tz,
        ]);
    }
}
