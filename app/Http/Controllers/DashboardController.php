<?php

namespace App\Http\Controllers;

use App\Services\JammoApi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, JammoApi $api)
    {
        $month = $request->query('month');
        $creatorId = $request->query('creator');
        $overview = $api->get('/portal/overview', ['month' => $month, 'creator_id' => $creatorId]);
        $creators = JammoApi::isStaff() ? $api->get('/portal/creators') : [];
        return view('dashboard', compact('overview', 'creators', 'creatorId'));
    }
}
