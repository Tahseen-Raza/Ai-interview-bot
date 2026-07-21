<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MsController extends Controller
{
    // Microsoft login par bhejna
    public function connect(Request $request)
    {
        $tenant   = env('MS_TENANT_ID');
        $clientId = env('MS_CLIENT_ID');
        $redirect = urlencode(env('MS_REDIRECT_URI'));

        $scopes = urlencode('offline_access openid email profile Calendars.Read Calendars.ReadWrite');

        $authUrl = "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize"
            . "?client_id={$clientId}"
            . "&response_type=code"
            . "&redirect_uri={$redirect}"
            . "&response_mode=query"
            . "&scope={$scopes}"
            . "&state=xyz";

        return redirect()->away($authUrl);
    }

    // Microsoft se code aata hai, token le lo
    public function callback(Request $request)
    {
        if ($error = $request->get('error')) {
            return back()->with('error', $error);
        }

        $code = $request->get('code');
        if (!$code) {
            abort(400, 'Missing code');
        }

        $tokenRes = Http::asForm()->post(
            "https://login.microsoftonline.com/".env('MS_TENANT_ID')."/oauth2/v2.0/token",
            [
                'client_id'     => env('MS_CLIENT_ID'),
                'client_secret' => env('MS_CLIENT_SECRET'),
                'redirect_uri'  => env('MS_REDIRECT_URI'),
                'grant_type'    => 'authorization_code',
                'code'          => $code,
            ]
        );

        if ($tokenRes->failed()) {
            return response($tokenRes->body(), 500);
        }

        $tokens = $tokenRes->json();

        // TODO: tokens DB me save karna (per-admin)
        // auth()->user()->update([...]);

        return redirect()->route('admin.applicants.index')
            ->with('success', 'Microsoft connected!');
    }
}
