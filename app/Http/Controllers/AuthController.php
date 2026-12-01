<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\JammoApi;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (JammoApi::user()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request, JammoApi $api)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        try {
            $api->signIn($data['email'], $data['password']);
        } catch (ApiException $e) {
            return back()->withInput($request->only('email'))->withErrors(['email' => $e->getMessage()]);
        }
        return redirect()->intended(route('dashboard'));
    }

    public function logout(JammoApi $api)
    {
        $api->signOut();
        return redirect()->route('login')->with('status', 'You have signed out.');
    }
}
