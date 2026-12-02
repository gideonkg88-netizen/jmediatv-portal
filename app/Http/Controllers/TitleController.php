<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\JammoApi;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TitleController extends Controller
{
    public function index(Request $request, JammoApi $api)
    {
        $filters = $request->only('month', 'q', 'creator');
        $data = $api->get('/portal/titles', [
            'month' => $filters['month'] ?? null, 'q' => $filters['q'] ?? null, 'creator_id' => $filters['creator'] ?? null,
        ]);
        $creators = JammoApi::isStaff() ? $api->get('/portal/creators') : [];
        return view('titles.index', compact('data', 'filters', 'creators'));
    }

    public function show(Request $request, JammoApi $api, int $title)
    {
        $year = (int) $request->query('year', now()->year);
        $data = $api->get("/portal/titles/{$title}", ['year' => $year]);
        $creators = JammoApi::isStaff() ? $api->get('/portal/creators') : [];
        $tab = $request->query('tab', 'performance');
        // Image files in the title's HLS folder, for the artwork form.
        $files = null;
        if ($tab === 'details' && portal_can('manage_content')) {
            try {
                $files = $api->get("/portal/titles/{$title}/artwork");
            } catch (ApiException $e) {
                $files = ['folder' => null, 'files' => [], 'error' => $e->getMessage()];
            }
        }
        return view('titles.show', ['d' => $data, 'year' => $year, 'creators' => $creators, 'tab' => $tab, 'files' => $files]);
    }

    public function create(JammoApi $api)
    {
        return view('titles.create', ['creators' => $api->get('/portal/creators'), 'me' => $api->get('/portal/me')]);
    }

    public function store(Request $request, JammoApi $api)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'slug' => ['nullable', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:120'],
            'kind' => 'required|in:film,series',
            'synopsis' => 'nullable|string|max:5000',
            'year' => 'nullable|integer|min:1880|max:2100',
            'genres' => 'nullable|string|max:300',
            'rating' => 'nullable|string|max:10',
            'creator_id' => 'nullable|uuid',
            'creator_share_pct' => 'nullable|numeric|min:0|max:100',
            'contract_status' => 'nullable|in:active,expired',
        ] + self::CREDIT_RULES);
        self::checkCast($request);
        $terms = portal_can('manage_terms') ? [
            'creator_share_pct' => isset($data['creator_share_pct']) ? (float) $data['creator_share_pct'] : null,
            'contract_status' => $data['contract_status'] ?? 'active',
        ] : []; // staff: the API applies the standard split and an active contract
        $created = $api->post('/portal/titles', array_filter($terms, fn ($v) => $v !== null) + [
            'name' => $data['name'],
            'slug' => ($data['slug'] ?? null) ?: Str::slug($data['name']),
            'kind' => $data['kind'],
            'synopsis' => $data['synopsis'] ?? '',
            'year' => $data['year'] ?? null,
            'genres' => self::genres($data['genres'] ?? ''),
            'rating' => ($data['rating'] ?? null) ?: null,
            'creator_id' => ($data['creator_id'] ?? null) ?: null,
            'published' => false,
        ] + self::credits($data));
        return redirect()->route('titles.show', ['title' => $created['id'], 'tab' => 'details'])
            ->with('status', 'Title created. Add its posters and videos, then publish it.');
    }

    public function update(Request $request, JammoApi $api, int $title)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'synopsis' => 'nullable|string|max:5000',
            'year' => 'nullable|integer|min:1880|max:2100',
            'genres' => 'nullable|string|max:300',
            'rating' => 'nullable|string|max:10',
            'creator_id' => 'nullable|uuid',
            'creator_share_pct' => portal_can('manage_terms') ? 'required|numeric|min:0|max:100' : 'prohibited',
            'contract_status' => portal_can('manage_terms') ? 'required|in:active,expired' : 'prohibited',
            'published' => 'nullable|boolean',
        ] + self::CREDIT_RULES);
        self::checkCast($request);
        $terms = portal_can('manage_terms') ? [
            'creator_share_pct' => (float) $data['creator_share_pct'],
            'contract_status' => $data['contract_status'],
        ] : [];
        $api->patch("/portal/titles/{$title}", $terms + [
            'name' => $data['name'],
            'synopsis' => $data['synopsis'] ?? '',
            'year' => $data['year'] ?? null,
            'genres' => self::genres($data['genres'] ?? ''),
            'rating' => ($data['rating'] ?? null) ?: null,
            'creator_id' => ($data['creator_id'] ?? null) ?: null,
            'published' => $request->boolean('published'),
        ] + self::credits($data));
        return redirect()->route('titles.show', ['title' => $title, 'tab' => 'details'])->with('status', 'Saved.');
    }

    /** Artwork comes from image files in the title's HLS folder on the server: no upload. */
    public function setArtwork(Request $request, JammoApi $api, int $title)
    {
        $data = $request->validate([
            'folder' => 'nullable|string|max:300',
            'poster' => 'nullable|string|max:255',
            'backdrop' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|string|max:255',
            'mobile_backdrop' => 'nullable|string|max:255',
        ]);
        try {
            $r = $api->put("/portal/titles/{$title}/artwork", array_map(fn ($v) => $v ?: null, $data));
        } catch (ApiException $e) {
            return redirect()->route('titles.show', ['title' => $title, 'tab' => 'details'])->withInput()
                ->withErrors(['artwork' => $e->getMessage()]);
        }
        $labels = ['poster' => 'poster', 'backdrop' => 'backdrop', 'thumbnail' => 'thumbnail', 'mobile_backdrop' => 'mobile backdrop'];
        $used = collect($r['files'] ?? [])->map(fn ($file, $kind) => "{$labels[$kind]}: {$file}")->implode(', ');
        return redirect()->route('titles.show', ['title' => $title, 'tab' => 'details'])
            ->with('status', 'Artwork set (' . $used . ').');
    }

    public function addVideo(Request $request, JammoApi $api, int $title)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'hls_dir' => 'required|string|max:500',
            'season' => 'nullable|integer|min:0|max:999',
            'episode' => 'nullable|integer|min:0|max:9999',
            'duration_s' => 'nullable|integer|min:0',
            'credits_at_s' => 'nullable|integer|min:0',
        ]);
        $api->post("/portal/titles/{$title}/videos", array_filter($data, fn ($v) => $v !== null && $v !== '')
            + ['duration_s' => 0]);
        return redirect()->route('titles.show', ['title' => $title, 'tab' => 'videos'])->with('status', 'Video added.');
    }

    public function viewers(Request $request, JammoApi $api, int $title, int $video)
    {
        $page = max(1, (int) $request->query('page', 1));
        $month = $request->query('month');
        $data = $api->get("/portal/videos/{$video}/viewers", ['month' => $month, 'limit' => 100, 'offset' => ($page - 1) * 100]);
        abort_unless($data['video']['title_id'] === $title, 404);
        return view('titles.viewers', compact('data', 'page', 'month'));
    }

    private const CREDIT_RULES = [
        'release_date' => 'nullable|date_format:Y-m-d',
        'cast' => 'nullable',
        'cast.*.name' => 'nullable|string|max:200',
        'cast.*.character' => 'nullable|string|max:200',
        'cast.*.role' => 'nullable|string|max:60',
        'cast.*.photo' => 'nullable|string|max:500',
        'production_companies' => 'nullable|string|max:1000',
        'production_directors' => 'nullable|string|max:1000',
        'production_producers' => 'nullable|string|max:1000',
        'production_writers' => 'nullable|string|max:1000',
        'production_country' => 'nullable|string|max:80',
        'production_language' => 'nullable|string|max:80',
        'production_extra' => 'nullable|json',
    ];

    /** Release date, cast and production from the form, in the API's shape. */
    private static function credits(array $data): array
    {
        $names = fn (?string $text) => collect(explode(',', (string) $text))->map(fn ($n) => trim($n))->filter()->values()->all();
        $extra = json_decode($data['production_extra'] ?? '{}', true) ?: [];
        $production = array_filter([
            'companies' => $names($data['production_companies'] ?? null),
            'directors' => $names($data['production_directors'] ?? null),
            'producers' => $names($data['production_producers'] ?? null),
            'writers' => $names($data['production_writers'] ?? null),
            'country' => trim((string) ($data['production_country'] ?? '')) ?: null,
            'language' => trim((string) ($data['production_language'] ?? '')) ?: null,
        ], fn ($v) => $v !== null && $v !== []) + (is_array($extra) ? $extra : []);
        return [
            'release_date' => ($data['release_date'] ?? null) ?: null,
            'cast' => self::cast($data['cast'] ?? null),
            'production' => (object) $production,
        ];
    }

    /**
     * Cast rows from the form (cast[0][name], cast[0][character], ...) -> cast members in billing
     * order. Empty rows are dropped. Older "Name | Character | Role | photo" text still works.
     */
    private static function cast(array|string|null $cast): array
    {
        if (is_string($cast)) {
            $cast = collect(preg_split('/\r?\n/', $cast))
                ->map(fn ($line) => array_map('trim', explode('|', $line)))
                ->map(fn ($p) => ['name' => $p[0], 'character' => $p[1] ?? null, 'role' => $p[2] ?? null, 'photo' => $p[3] ?? null])
                ->all();
        }
        return collect($cast ?? [])
            ->map(fn ($c) => array_map(fn ($v) => is_string($v) ? trim($v) : null, array_intersect_key((array) $c,
                array_flip(['name', 'character', 'role', 'photo']))))
            ->filter(fn ($c) => ($c['name'] ?? '') !== '')
            ->map(fn ($c) => array_filter($c, fn ($v) => $v !== null && $v !== ''))
            ->map(fn ($c) => ['name' => $c['name']] + $c) // name first
            ->values()->all();
    }

    /** A cast row with a character, role or photo but no actor's name is a mistake, not an empty row. */
    private static function checkCast(Request $request): void
    {
        $rows = $request->input('cast');
        if (!is_array($rows)) {
            return;
        }
        foreach (array_values($rows) as $i => $c) {
            $c = (array) $c;
            $filled = trim((string) ($c['character'] ?? '')) . trim((string) ($c['role'] ?? '')) . trim((string) ($c['photo'] ?? ''));
            if (trim((string) ($c['name'] ?? '')) === '' && $filled !== '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cast' => 'Cast member ' . ($i + 1) . ": enter the actor's name, or clear the row.",
                ]);
            }
        }
    }

    /** "Drama, thriller" -> ["drama", "thriller"] */
    private static function genres(string $text): array
    {
        return collect(explode(',', $text))->map(fn ($g) => Str::lower(trim($g)))->filter()->unique()->values()->all();
    }
}
