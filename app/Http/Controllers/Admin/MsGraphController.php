<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class MsGraphController extends Controller
{
    public function connect()
    {
        // Add OnlineMeetings.ReadWrite so we can create Teams meetings
        $params = [
            'client_id'     => env('MS_CLIENT_ID'),
            'response_type' => 'code',
            'redirect_uri'  => env('MS_REDIRECT_URI'),
            'response_mode' => 'query',
            'scope'         => 'offline_access User.Read Calendars.Read Calendars.ReadWrite OnlineMeetings.ReadWrite',
            'state'         => csrf_token(),
        ];

        $url = 'https://login.microsoftonline.com/' . env('MS_TENANT_ID') . '/oauth2/v2.0/authorize?' . http_build_query($params);
        return redirect($url);
    }

    public function callback(Request $r)
    {
        $code = $r->query('code');
        abort_unless($code, 400, 'Missing code');

        $resp = Http::asForm()->post(
            'https://login.microsoftonline.com/' . env('MS_TENANT_ID') . '/oauth2/v2.0/token',
            [
                'client_id'     => env('MS_CLIENT_ID'),
                'client_secret' => env('MS_CLIENT_SECRET'),
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => env('MS_REDIRECT_URI'),
            ]
        )->json();

        $u = auth()->user();
        $u->ms_access_token  = $resp['access_token']  ?? null;
        $u->ms_refresh_token = $resp['refresh_token'] ?? null;
        $u->ms_expires_at    = now()->addSeconds($resp['expires_in'] ?? 3600);
        $u->ms_timezone      = $u->ms_timezone ?: 'Asia/Karachi';
        $u->save();

        return redirect()->route('admin.dashboard')->with('ok', 'Microsoft Calendar connected!');
    }

    /** Always return a fresh access token for current admin */
    public static function token(): string
    {
        $u = auth()->user();
        abort_unless($u && $u->ms_access_token, 403, 'Connect Microsoft first');

        if ($u->ms_expires_at && now()->lt($u->ms_expires_at)) {
            return $u->ms_access_token;
        }

        $resp = Http::asForm()->post(
            'https://login.microsoftonline.com/' . env('MS_TENANT_ID') . '/oauth2/v2.0/token',
            [
                'client_id'     => env('MS_CLIENT_ID'),
                'client_secret' => env('MS_CLIENT_SECRET'),
                'grant_type'    => 'refresh_token',
                'refresh_token' => $u->ms_refresh_token,
                'redirect_uri'  => env('MS_REDIRECT_URI'),
            ]
        )->json();

        $u->ms_access_token  = $resp['access_token']  ?? $u->ms_access_token;
        $u->ms_refresh_token = $resp['refresh_token'] ?? $u->ms_refresh_token;
        $u->ms_expires_at    = now()->addSeconds($resp['expires_in'] ?? 3600);
        $u->save();

        return $u->ms_access_token;
    }

    /**
     * POST /ms365/availability   (route name: ms.availability)
     * Body (JSON):
     * {
     *   tz: "Asia/Karachi",
     *   startIso: "...", endIso: "...",
     *   interval: 10,        // grid minutes for availabilityView
     *   duration: 30,        // slot length in minutes
     *   gap: 10              // minutes to skip after each slot
     * }
     */
    public function getAvailability(Request $r)
    {
        $r->validate([
            'tz'       => ['nullable','string'],
            'startIso' => ['required','string'],
            'endIso'   => ['required','string'],
            'interval' => ['nullable','integer','min:5'],  // grid
            'duration' => ['nullable','integer','min:5'],  // slot length
            'gap'      => ['nullable','integer','min:0'],  // break after slot
        ]);

        $tz       = $r->input('tz', auth()->user()->ms_timezone ?? 'UTC');
        $startIso = Carbon::parse($r->input('startIso'))->setTimezone($tz);
        $endIso   = Carbon::parse($r->input('endIso'))->setTimezone($tz);

        $grid     = (int)($r->input('interval', 10)); // availabilityView granularity
        $duration = (int)($r->input('duration', 30));
        $gap      = (int)($r->input('gap', 0));

        if ($duration % $grid !== 0) {
            return response()->json([
                'slots' => [],
                'error' => 'Duration must be a multiple of interval (grid) minutes.'
            ], 422);
        }

        $token = self::token();

        $payload = [
            'schedules' => ['me'],
            'startTime' => ['dateTime' => $startIso->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'endTime'   => ['dateTime' => $endIso->format('Y-m-d\TH:i:s'),   'timeZone' => $tz],
            'availabilityViewInterval' => $grid,
        ];

        $resp = Http::withToken($token)
            ->post('https://graph.microsoft.com/v1.0/me/calendar/getSchedule', $payload);

        if (!$resp->ok()) {
            return response()->json([
                'slots' => [],
                'error' => 'Graph error '.$resp->status(),
                'detail'=> $resp->json(),
            ], 502);
        }

        $view = data_get($resp->json(), 'value.0.availabilityView', ''); // e.g. "001001..."
        $slots = [];

        if ($view !== '') {
            $chars      = str_split($view);
            $totalSteps = count($chars);
            $durSteps   = (int) ($duration / $grid);
            $gapSteps   = $gap > 0 ? (int) ceil($gap / $grid) : 0;

            $i = 0;
            while ($i + $durSteps <= $totalSteps) {
                $isFree = true;
                for ($k=0; $k<$durSteps; $k++) {
                    if ($chars[$i + $k] !== '0') { $isFree = false; break; }
                }

                if ($isFree) {
                    $slotStart = $startIso->copy()->addMinutes($i * $grid);
                    $slotEnd   = $slotStart->copy()->addMinutes($duration);

                    $slots[] = [
                        'start' => $slotStart->toIso8601String(),
                        'end'   => $slotEnd->toIso8601String(),
                        'label' => $slotStart->format('D, d M · g:i A') . '–' . $slotEnd->format('g:i A'),
                    ];

                    // move by duration + gap
                    $i += $durSteps + $gapSteps;
                } else {
                    $i++;
                }
            }
        }

        return response()->json([
            'slots'    => $slots,
            'timezone' => $tz,
        ]);
    }

    /**
     * POST /ms365/invite  (route name: ms.invite)
     * Body (JSON):
     * {
     *   subject: "Interview ...",
     *   bodyHtml: "<p>...</p>",
     *   startIso: "...", endIso: "...",
     *   timeZone: "Asia/Karachi",
     *   attendees: ["user@example.com"],
     *   location: "Online"
     * }
     */
    public function sendInvite(Request $r)
    {
        $r->validate([
            'subject'   => ['required','string'],
            'bodyHtml'  => ['nullable','string'],
            'startIso'  => ['required','string'],
            'endIso'    => ['required','string'],
            'timeZone'  => ['required','string'],
            'attendees' => ['required','array','min:1'],
            'attendees.*' => ['email'],
            'location'  => ['nullable','string'],
        ]);

        $token = self::token();

        $att = collect($r->input('attendees', []))->map(function ($email) {
            return [
                'emailAddress' => ['address' => $email, 'name' => $email],
                'type' => 'required',
            ];
        })->values()->all();

        $event = [
            'subject' => $r->input('subject'),
            'body'    => [
                'contentType' => 'HTML',
                'content'     => $r->input('bodyHtml', ''),
            ],
            'start'   => ['dateTime' => Carbon::parse($r->input('startIso'))->format('Y-m-d\TH:i:s'),
                         'timeZone' => $r->input('timeZone')],
            'end'     => ['dateTime' => Carbon::parse($r->input('endIso'))->format('Y-m-d\TH:i:s'),
                         'timeZone' => $r->input('timeZone')],
            'attendees' => $att,
            'location'  => ['displayName' => $r->input('location', 'Online')],
            'isOnlineMeeting'       => true,
            'onlineMeetingProvider' => 'teamsForBusiness',
            // Optional: send updates
            'transactionId' => (string) \Str::uuid(),
        ];

        $resp = Http::withToken($token)
            ->post('https://graph.microsoft.com/v1.0/me/events', $event);

        if (!$resp->created() && !$resp->ok()) {
            return response()->json([
                'ok'     => false,
                'error'  => 'Graph error '.$resp->status(),
                'detail' => $resp->json(),
            ], 502);
        }

        return response()->json([
            'ok'    => true,
            'event' => $resp->json(),
        ]);
    }
}
