<?php

namespace App\Http\Controllers;

use App\Services\JammoApi;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Subscription plans: the team can view them; admins create and change them. */
class PlanController extends Controller
{
    public function index(JammoApi $api)
    {
        return view('plans.index', ['plans' => $api->get('/portal/plans')]);
    }

    public function store(Request $request, JammoApi $api)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'code' => ['nullable', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:120'],
            'price' => 'required|integer|min:1|max:1000000',
            'period_days' => 'required|integer|min:1|max:3660',
            'sort' => 'nullable|integer|min:0|max:999',
            'active' => 'nullable|boolean',
        ]);
        $plan = $api->post('/portal/plans', [
            'code' => ($data['code'] ?? null) ?: Str::slug($data['name']),
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'period_days' => (int) $data['period_days'],
            'sort' => (int) ($data['sort'] ?? 0),
            'active' => $request->boolean('active'),
        ]);
        return redirect()->route('plans.index')->with('status', "Plan \"{$plan['name']}\" created: KES " . number_format($plan['price'])
            . " for {$plan['period_days']} days" . ($plan['active'] ? '. Customers can buy it now.' : ' (inactive: not on sale yet).'));
    }

    public function update(Request $request, JammoApi $api, string $code)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'price' => 'required|integer|min:1|max:1000000',
            'period_days' => 'required|integer|min:1|max:3660',
            'sort' => 'nullable|integer|min:0|max:999',
            'active' => 'nullable|boolean',
        ]);
        $plan = $api->patch("/portal/plans/{$code}", [
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'period_days' => (int) $data['period_days'],
            'sort' => (int) ($data['sort'] ?? 0),
            'active' => $request->boolean('active'),
        ]);
        return redirect()->route('plans.index')->with('status', "Plan \"{$plan['name']}\" saved"
            . ($plan['active'] ? '. New prices apply to new payments only.' : '. It is no longer on sale.'));
    }
}
