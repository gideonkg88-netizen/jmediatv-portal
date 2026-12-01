<?php

namespace App\Http\Controllers;

use App\Services\JammoApi;
use Illuminate\Http\Request;

/** Viewer accounts ("streamers"), their subscriptions and M-Pesa payments. View only. */
class StreamerController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request, JammoApi $api)
    {
        $filters = ['q' => (string) $request->query('q', ''), 'plan' => $request->query('plan', 'all')];
        $page = max(1, (int) $request->query('page', 1));
        $data = $api->get('/portal/streamers', $filters + ['limit' => self::PER_PAGE, 'offset' => ($page - 1) * self::PER_PAGE]);
        return view('streamers.index', ['data' => $data, 'filters' => $filters, 'page' => $page, 'perPage' => self::PER_PAGE]);
    }

    public function show(JammoApi $api, string $streamer)
    {
        return view('streamers.show', ['d' => $api->get("/portal/streamers/{$streamer}")]);
    }

    /** M-Pesa transaction query for one pending payment. */
    public function check(JammoApi $api, string $payment)
    {
        $result = $api->post("/portal/payments/{$payment}/check");
        $flash = in_array($result['outcome'], ['query_failed'], true) ? 'error_status' : 'status';
        return back()->with($flash, $result['message']);
    }

    /** M-Pesa transaction query for every pending payment. */
    public function checkPending(JammoApi $api)
    {
        $r = $api->post('/portal/payments/check-pending');
        if ($r['checked'] === 0) {
            return back()->with('status', 'There are no pending payments to check.');
        }
        $parts = array_filter([
            $r['succeeded'] ? "{$r['succeeded']} confirmed and credited" : null,
            $r['failed'] ? "{$r['failed']} failed" : null,
            $r['still_pending'] ? "{$r['still_pending']} still waiting on M-Pesa" : null,
            $r['query_failed'] ? "{$r['query_failed']} couldn't be checked" : null,
        ]);
        $message = "Checked {$r['checked']} pending " . \Illuminate\Support\Str::plural('payment', $r['checked'])
            . ' with M-Pesa: ' . implode(', ', $parts) . '.';
        return back()->with($r['query_failed'] ? 'error_status' : 'status', $message);
    }

    public function payments(Request $request, JammoApi $api)
    {
        $filters = [
            'month' => $request->query('month'),
            'status' => $request->query('status', 'all'),
            'q' => (string) $request->query('q', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $data = $api->get('/portal/payments', $filters + ['limit' => self::PER_PAGE, 'offset' => ($page - 1) * self::PER_PAGE]);
        return view('streamers.payments', ['data' => $data, 'filters' => $filters, 'page' => $page, 'perPage' => self::PER_PAGE]);
    }
}
