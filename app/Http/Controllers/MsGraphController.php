<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\MsToken;

class MsGraphController extends Controller
{
    /* =========================
     * OAuth: CONNECT + CALLBACK
     * ========================= */

    public function connect()
    {
        // Random state (CSRF + replay protection)
        $state = Str::random(40);
        session(['ms_oauth_state' => $state]);

        $params = http_build_query([
            'client_id'     => env('MS_CLIENT_ID'),
            'response_type' => 'code',
            'redirect_uri'  => env('MS_REDIRECT_URI'),
            'response_mode' => 'query',
            'scope'         => env('MS_SCOPES'),
            'state'         => $state,
        ]);

        $tenant = env('MS_TENANT_ID', 'common');
        return redirect("https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize?{$params}");
    }

    public function callback(Request $req)
    {
        // 1) error from Microsoft
        if ($req->has('error')) {
            return redirect()->route('ms.connect')
                ->withErrors($req->get('error_description', 'Authorization failed'));
        }

        // 2) state guard
        $expected = session('ms_oauth_state');
        session()->forget('ms_oauth_state');
        if (!$expected || $req->state !== $expected) {
            return redirect()->route('ms.connect')
                ->withErrors('State mismatch. Please try again.');
        }

        // 3) prevent redeeming same code twice (refresh/back)
        if (session('ms_oauth_last_code') === $req->code) {
            return redirect()->route('admin.applicants.index')
                ->with('ok', 'Microsoft 365 already connected.');
        }
        session(['ms_oauth_last_code' => $req->code]);

        // 4) exchange code for tokens
        try {
            $token = Http::asForm()->post(
                "https://login.microsoftonline.com/" . env('MS_TENANT_ID') . "/oauth2/v2.0/token",
                [
                    'client_id'     => env('MS_CLIENT_ID'),
                    'client_secret' => env('MS_CLIENT_SECRET'),
                    'grant_type'    => 'authorization_code',
                    'code'          => $req->code,
                    'redirect_uri'  => env('MS_REDIRECT_URI'),
                ]
            )->throw()->json();

            MsToken::updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'access_token'  => $token['access_token'],
                    'refresh_token' => $token['refresh_token'] ?? null,
                    'expires_at'    => now()->addSeconds($token['expires_in'] ?? 3600),
                    'scope'         => $token['scope'] ?? '',
                    'tenant_id'     => env('MS_TENANT_ID'),
                ]
            );

            // 5) redirect to a clean page (no ?code in bar)
            return redirect()->route('admin.applicants.index')
                ->with('ok', 'Microsoft 365 connected!');
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $body = $e->response?->json();
            if (!empty($body['error']) && $body['error'] === 'invalid_grant') {
                // e.g., AADSTS54005: code already redeemed
                return redirect()->route('ms.connect')
                    ->withErrors('Sign-in expired or code already used. Please connect again.');
            }
            throw $e;
        }
    }

    /* =========================
     * Availability + Invite APIs
     * Routes:
     *  POST /ms365/availability  -> getAvailability()
     *  POST /ms365/invite        -> sendInvite()
     * ========================= */

     public function getAvailability(Request $r)
     {
         $r->validate([
             'tz'       => 'required|string',
             'startIso' => 'required|date',
             'endIso'   => 'required|date',
             'interval' => 'nullable|integer|min:5|max:120',
         ]);
     
         $interval = (int)($r->interval ?? 30);
         $tz       = $r->tz;
     
         // 1) current signed-in user (organizer) ka mailbox/email nikaalo
         //   /me se 'mail' ya 'userPrincipalName'
         $me = $this->graphRequest('GET', '/me');
         $organizer = $me['mail'] ?? $me['userPrincipalName'] ?? null;
         if (!$organizer) {
             return response()->json(['slots' => []]);
         }
     
         // 2) getSchedule for *organizer* (NOT applicant)
         $payload = [
             'schedules' => [$organizer],
             'startTime' => ['dateTime' => $r->startIso, 'timeZone' => $tz],
             'endTime'   => ['dateTime' => $r->endIso,  'timeZone' => $tz],
             'availabilityViewInterval' => $interval,
         ];
     
         $resp = $this->graphRequest('POST', '/me/calendar/getSchedule', $payload);
     
         $slots = [];
         $start = \Carbon\Carbon::parse($r->startIso, $tz);
         $end   = \Carbon\Carbon::parse($r->endIso,   $tz);
         $now   = now()->setTimezone($tz);
     
         $view = $resp['value'][0]['availabilityView'] ?? null; // string of 0/1/2
     
         if (is_string($view) && strlen($view) > 0) {
             $buckets = strlen($view);
             for ($i = 0; $i < $buckets; $i++) {
                 if ($view[$i] !== '0') continue; // free only
                 $slotStart = (clone $start)->addMinutes($i * $interval);
                 $slotEnd   = (clone $slotStart)->addMinutes($interval);
                 if ($slotEnd->gt($end)) break;
                 if ($slotStart->lt($now)) continue; // past slots skip
     
                 $slots[] = [
                     'start' => $slotStart->toIso8601String(),
                     'end'   => $slotEnd->toIso8601String(),
                     'label' => $slotStart->format('D, d M · g:i') . '–' . $slotEnd->format('g:i A'),
                 ];
             }
         }
     
         return response()->json(['slots' => $slots]);
     }
     
    public function sendInvite(Request $r)
    {
        $r->validate([
            'subject'   => 'required|string',
            'bodyHtml'  => 'nullable|string',
            'startIso'  => 'required|date',
            'endIso'    => 'required|date',
            'timeZone'  => 'required|string',
            'attendees' => 'required|array|min:1',
            'location'  => 'nullable|string',
        ]);

        $attendees = array_map(function ($mail) {
            return [
                'emailAddress' => ['address' => $mail],
                'type' => 'required',
            ];
        }, $r->attendees);

        $payload = [
            'subject' => $r->subject,
            'body'    => ['contentType' => 'HTML', 'content' => $r->bodyHtml ?? ''],
            'start'   => ['dateTime' => $r->startIso, 'timeZone' => $r->timeZone],
            'end'     => ['dateTime' => $r->endIso,   'timeZone' => $r->timeZone],
            'attendees' => $attendees,
            'location'  => ['displayName' => $r->location ?? 'Online'],
            'isOnlineMeeting' => true,
            'onlineMeetingProvider' => 'teamsForBusiness',
            'allowNewTimeProposals' => true,
        ];

        $event = $this->graphRequest('POST', '/me/events', $payload);

        return response()->json($event);
    }

    /* =========================
     * Helpers: token, refresh, request
     * ========================= */

    protected function token()
    {
        return MsToken::where('user_id', Auth::id())->firstOrFail();
    }

    protected function ensureToken(): MsToken
    {
        $tok = $this->token();
        // refresh 60s before expiry
        if (now()->addSeconds(60)->lt($tok->expires_at)) {
            return $tok;
        }

        $resp = Http::asForm()->post(
            "https://login.microsoftonline.com/" . env('MS_TENANT_ID') . "/oauth2/v2.0/token",
            [
                'client_id'     => env('MS_CLIENT_ID'),
                'client_secret' => env('MS_CLIENT_SECRET'),
                'grant_type'    => 'refresh_token',
                'refresh_token' => $tok->refresh_token,
                'scope'         => env('MS_SCOPES'),
            ]
        )->throw()->json();

        $tok->update([
            'access_token'  => $resp['access_token'],
            'refresh_token' => $resp['refresh_token'] ?? $tok->refresh_token,
            'expires_at'    => now()->addSeconds($resp['expires_in'] ?? 3600),
            'scope'         => $resp['scope'] ?? $tok->scope,
        ]);

        return $tok;
    }

    protected function graphRequest(string $method, string $path, array $json = [])
    {
        $tok = $this->ensureToken();

        $res = Http::withToken($tok->access_token)
            ->acceptJson()
            ->asJson()
            ->send($method, rtrim(env('MS_BASE'), '/') . $path, ['json' => $json]);

        // Throw on 4xx/5xx to bubble correct errors
        $res->throw();

        return $res->json();
    }
}
