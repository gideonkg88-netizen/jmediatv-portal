<?php

namespace App\Http\Controllers;

use App\Services\JammoApi;
use Illuminate\Http\Request;

/** Admins manage portal users: the JammoTV team (admin, staff, finance) and creators. */
class PeopleController extends Controller
{
    public function index(JammoApi $api, string $group)
    {
        $people = $api->get('/portal/users', ['role' => $group === 'creators' ? 'creator' : 'team']);
        return view('people.index', compact('people', 'group'));
    }

    public function roles(JammoApi $api)
    {
        return view('people.roles', ['data' => $api->get('/portal/roles')]);
    }

    public function store(Request $request, JammoApi $api)
    {
        $data = $request->validate([
            'role' => 'required|in:admin,staff,finance,creator',
            'display_name' => 'required|string|max:80',
            'email' => 'required|email|max:200',
            'password' => 'required|string|min:8|max:200',
        ]);
        $api->post('/portal/users', $data);
        return redirect()->route('people.index', $data['role'] === 'creator' ? 'creators' : 'team')
            ->with('status', "{$data['display_name']} can now sign in as " . role_label($data['role'])
                . " with {$data['email']}. Share the temporary password securely.");
    }

    public function update(Request $request, JammoApi $api, string $user)
    {
        $data = $request->validate([
            'group' => 'required|in:team,creators',
            'display_name' => 'nullable|string|max:80',
            'password' => 'nullable|string|min:8|max:200',
            'role' => 'nullable|in:admin,staff,finance',
            'active' => 'nullable|boolean',
        ]);
        $body = array_filter([
            'display_name' => $data['display_name'] ?? null,
            'password' => $data['password'] ?? null,
            'role' => $data['role'] ?? null,
        ]);
        if ($request->has('active')) {
            $body['active'] = $request->boolean('active');
        }
        $api->patch("/portal/users/{$user}", $body);
        $message = match (true) {
            isset($body['password']) => 'Password reset. They have been signed out and must use the new password.',
            isset($body['role']) => 'Role changed to ' . role_label($body['role']) . '. They have been signed out so it takes effect.',
            ($body['active'] ?? null) === false => 'Portal access removed.' . ($data['group'] === 'creators' ? ' Their titles stay assigned to them.' : ''),
            ($body['active'] ?? null) === true => 'Portal access restored.',
            default => 'Saved.',
        };
        return redirect()->route('people.index', $data['group'])->with('status', $message);
    }
}
