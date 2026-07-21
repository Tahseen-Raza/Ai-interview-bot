<?php

namespace App\Services;

use App\Models\MsToken;
use GuzzleHttp\Client;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class MsGraph
{
    public function token(): MsToken {
        return MsToken::where('user_id', Auth::id())->firstOrFail();
    }

    protected function ensureToken(): MsToken {
        $tok = $this->token();
        if (now()->addMinute()->lt($tok->expires_at)) return $tok;

        $resp = Http::asForm()->post(
            "https://login.microsoftonline.com/".env('MS_TENANT_ID')."/oauth2/v2.0/token",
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

    protected function request(string $method, string $url, array $options = []) {
        $tok = $this->ensureToken();
        $headers = Arr::get($options,'headers',[]);
        $options['headers'] = array_merge($headers, [
            'Authorization' => "Bearer {$tok->access_token}",
            'Content-Type'  => 'application/json',
        ]);
        $client = new Client(['base_uri'=> env('MS_BASE')]);
        $res = $client->request($method, $url, $options);
        return json_decode($res->getBody()->getContents(), true);
    }

    // === Graph endpoints ===
    public function calendars() {
        return $this->request('GET', '/me/calendars');
    }

    public function availability(string $email, string $tz, string $startIso, string $endIso, int $interval = 30) {
        $body = [
            'schedules' => [$email],
            'startTime' => ['dateTime'=>$startIso, 'timeZone'=>$tz],
            'endTime'   => ['dateTime'=>$endIso,  'timeZone'=>$tz],
            'availabilityViewInterval' => $interval
        ];
        return $this->request('POST', '/me/calendar/getSchedule', ['json'=>$body]);
    }

    // create event + send Teams invite
    public function createEvent(array $data) {
        $attendees = array_map(fn($mail)=>[
            'emailAddress'=>['address'=>$mail],
            'type'=>'required'
        ], $data['attendeesEmails']);

        $payload = [
            'subject' => $data['subject'],
            'body'    => ['contentType'=>'HTML','content'=>$data['bodyHtml'] ?? ''],
            'start'   => ['dateTime'=>$data['startIso'], 'timeZone'=>$data['timeZone']],
            'end'     => ['dateTime'=>$data['endIso'],   'timeZone'=>$data['timeZone']],
            'attendees' => $attendees,
            'location'  => ['displayName'=> $data['location'] ?? 'Online'],
            'isOnlineMeeting' => true,
            'onlineMeetingProvider' => 'teamsForBusiness',
            'allowNewTimeProposals'=> true,
        ];
        return $this->request('POST', '/me/events', ['json'=>$payload]);
    }
}
