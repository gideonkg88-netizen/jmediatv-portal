<?php

return [
    // The JammoTV streamer API. All data and every revenue figure come from here;
    // the portal has no database of its own.
    'api_url' => rtrim(env('JAMMO_API_URL', 'http://127.0.0.1:8000'), '/'),
    'timeout' => (int) env('JAMMO_API_TIMEOUT', 20),
];
