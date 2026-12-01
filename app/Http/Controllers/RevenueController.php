<?php

namespace App\Http\Controllers;

use App\Services\JammoApi;
use Illuminate\Http\Request;

class RevenueController extends Controller
{
    public function show(Request $request, JammoApi $api, ?string $month = null)
    {
        // Admins and finance see all revenue; creators see their own earnings. Staff see neither.
        abort_unless(portal_can('view_revenue') || JammoApi::user()['role'] === 'creator', 403,
            'Only admins and finance can see revenue and earnings.');
        $month ??= $request->query('month');
        if (!$month || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = $api->get('/portal/me')['current_month'];
        }
        $creatorId = $request->query('creator');
        $statement = $api->get("/portal/revenue/{$month}", ['creator_id' => $creatorId]);
        $creators = JammoApi::isStaff() ? $api->get('/portal/creators') : [];
        return view('revenue.show', compact('statement', 'month', 'creators', 'creatorId'));
    }

    public function setPool(Request $request, JammoApi $api, string $month)
    {
        $data = $request->validate([
            'mode' => 'required|in:subscriptions,override',
            'amount_kes' => 'nullable|required_if:mode,override|numeric|min:0',
            'note' => 'nullable|string|max:300',
        ]);
        $api->put("/portal/revenue/{$month}/pool", [
            'amount_kes' => $data['mode'] === 'override' ? (float) $data['amount_kes'] : null,
            'note' => $data['note'] ?? '',
        ]);
        return redirect()->route('revenue.show', $month)->with('status', 'Payout pool updated.');
    }
}
