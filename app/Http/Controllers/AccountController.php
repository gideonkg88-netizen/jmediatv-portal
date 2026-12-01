<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\JammoApi;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show()
    {
        return view('account.show');
    }

    public function updatePassword(Request $request, JammoApi $api)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|max:200|confirmed',
        ]);
        try {
            $api->changePassword($data['current_password'], $data['password']);
        } catch (ApiException $e) {
            return back()->withErrors(['current_password' => $e->status === 403 ? 'Your current password is wrong.' : $e->getMessage()]);
        }
        return redirect()->route('account')->with('status', 'Password changed. Your other portal sessions have been signed out.');
    }
}
