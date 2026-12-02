<?php

namespace Tests\Feature;

use App\Services\JammoApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalTest extends TestCase
{
    private const API = 'http://api.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['jammo.api_url' => self::API]);
    }

    private function overview(string $role): array
    {
        $month = ['month' => '2026-11', 'unique_hours' => 2, 'viewers' => 4, 'plays' => 5, 'creator_payout_kes' => 466.67];
        $top = ['title_id' => 7, 'name' => 'Nairobi Nights', 'unique_hours' => 2, 'viewers' => 4, 'creator_payout_kes' => 466.67];
        if ($role !== 'creator') { // the API leaves these out for creators
            $month += ['watch_hours' => 3, 'pool_kes' => 1000, 'pool_source' => 'subscriptions', 'pool_note' => '', 'active_unique_hours' => 3,
                'content_revenue_kes' => 666.67, 'platform_share_kes' => 200, 'revenue_received_kes' => 1000];
            $top += ['share_pct' => 66.67];
        }
        return [
            'month' => '2026-11', 'role' => $role, 'current' => $month, 'previous' => $month,
            'trend' => array_fill(0, 12, $month),
            'top_titles' => [$top],
            'catalogue' => ['titles' => 1, 'published' => 1, 'active_contracts' => 1],
            'lifetime' => ['unique_hours' => 2, 'viewers' => 4] + ($role === 'staff' ? ['watch_hours' => 3] : []),
            'platform' => null,
        ];
    }

    /** Same table as the API's PERMISSIONS. */
    private const PERMISSIONS = [
        'admin' => ['check_payments', 'manage_content', 'manage_plans', 'manage_terms', 'manage_users', 'set_pool', 'view_billing', 'view_catalog', 'view_people', 'view_revenue'],
        'staff' => ['manage_content', 'view_billing', 'view_catalog', 'view_people'],
        'finance' => ['check_payments', 'view_billing', 'view_catalog', 'view_people', 'view_revenue'],
        'creator' => [],
    ];

    private function signedInAs(string $role): self
    {
        return $this->withSession([
            'jammo.portal_token' => 'token-1',
            JammoApi::USER => ['id' => 'u1', 'email' => 'c@example.com', 'display_name' => 'Wanjiku', 'role' => $role,
                'permissions' => self::PERMISSIONS[$role]],
        ]);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('JTV Portal')->assertSee('images/jtv-icon-256.png', false);
    }

    public function test_creator_signs_in_and_sees_their_earnings(): void
    {
        Http::fake([
            self::API . '/portal/auth/login' => Http::response(['access_token' => 'token-1', 'token_type' => 'bearer',
                'user' => ['id' => 'u1', 'email' => 'c@example.com', 'display_name' => 'Wanjiku', 'role' => 'creator', 'permissions' => []]]),
            self::API . '/portal/overview*' => Http::response($this->overview('creator')),
        ]);

        $this->post('/login', ['email' => 'c@example.com', 'password' => 'secret123'])
            ->assertRedirect('/')
            ->assertSessionHas('jammo.portal_token', 'token-1');

        $this->get('/')->assertOk()
            ->assertSee('Your earnings')
            ->assertSee('KES 466.67')
            ->assertSee('Nairobi Nights')
            ->assertDontSee('Subscription revenue') // staff-only figures
            ->assertDontSee('pool')
            ->assertDontSee('repeat', false)
            ->assertDontSee('Repeat');

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), self::API . '/portal/overview')
            && $r->hasHeader('Authorization', 'Bearer token-1'));
    }

    public function test_wrong_password(): void
    {
        Http::fake([self::API . '/portal/auth/login' => Http::response(['detail' => 'wrong email or password'], 401)]);
        $this->post('/login', ['email' => 'c@example.com', 'password' => 'nope12345'])
            ->assertSessionHasErrors(['email' => 'Wrong email or password.'])
            ->assertSessionMissing(JammoApi::USER);
    }

    public function test_ended_sign_in_returns_to_login(): void
    {
        Http::fake([self::API . '/portal/overview*' => Http::response(['detail' => 'this portal sign-in has ended'], 401)]);
        $this->signedInAs('creator')->get('/')->assertRedirect('/login')->assertSessionMissing(JammoApi::USER);
    }

    public function test_sign_out_ends_the_api_session(): void
    {
        Http::fake([self::API . '/portal/auth/logout' => Http::response(null, 204)]);
        $this->signedInAs('staff')->post('/logout')->assertRedirect('/login');
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/portal/auth/logout'
            && $r->hasHeader('Authorization', 'Bearer token-1'));
    }

    public function test_creators_cannot_open_staff_pages(): void
    {
        Http::fake();
        $this->signedInAs('creator')->get('/people/creators')->assertForbidden();
        $this->signedInAs('creator')->get('/streamers')->assertForbidden();
        $this->signedInAs('creator')->get('/payments')->assertForbidden();
        $this->signedInAs('creator')->get('/titles/7/videos/3/viewers')->assertForbidden();
        $this->signedInAs('creator')->get('/titles/new')->assertForbidden();
        // Creators can't edit titles, upload artwork or add videos: JTV staff do.
        $this->signedInAs('creator')->patch('/titles/7', ['name' => 'Changed'])->assertForbidden();
        $this->signedInAs('creator')->put('/titles/7/artwork')->assertForbidden();
        $this->signedInAs('creator')->post('/titles/7/videos', ['name' => 'x'])->assertForbidden();
        $this->signedInAs('creator')->put('/revenue/2026-11/pool', ['mode' => 'override'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_another_creators_title_is_not_found(): void
    {
        Http::fake([self::API . '/portal/titles/9*' => Http::response(['detail' => 'title not found'], 404)]);
        $this->signedInAs('creator')->get('/titles/9')->assertNotFound();
    }

    public function test_api_down_shows_a_clear_error(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'));
        $this->signedInAs('staff')->get('/')->assertStatus(503)->assertSee("Can't reach the JTV API");
    }

    public function test_admins_set_the_payout_pool(): void
    {
        Http::fake([self::API . '/portal/revenue/2026-11/pool' => Http::response(['month' => '2026-11', 'amount_kes' => 5000])]);
        $this->signedInAs('admin')
            ->put('/revenue/2026-11/pool', ['mode' => 'override', 'amount_kes' => '5000', 'note' => 'Finance'])
            ->assertRedirect('/revenue/2026-11');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['amount_kes'] == 5000 && $r['note'] === 'Finance');
    }

    public function test_admins_add_a_creator(): void
    {
        Http::fake([self::API . '/portal/users' => Http::response(['id' => 'c9', 'role' => 'creator'], 201)]);
        $this->signedInAs('admin')
            ->post('/people', ['role' => 'creator', 'display_name' => 'Wanjiku Films', 'email' => 'w@films.co.ke', 'password' => 'temp-pass-1'])
            ->assertRedirect('/people/creators');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['role'] === 'creator' && $r['email'] === 'w@films.co.ke');
    }

    public function test_change_password_keeps_this_session(): void
    {
        Http::fake([self::API . '/portal/me/password' => Http::response(['access_token' => 'token-2', 'token_type' => 'bearer'])]);
        $this->signedInAs('creator')
            ->put('/account/password', ['current_password' => 'old-pass-1', 'password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])
            ->assertRedirect('/account')
            ->assertSessionHas('jammo.portal_token', 'token-2');
    }

    private function titles(string $role): array
    {
        $row = ['title_id' => 7, 'slug' => 'nairobi-nights', 'name' => 'Nairobi Nights', 'kind' => 'film', 'poster' => null,
            'published' => true, 'creator_id' => 'c1', 'creator_name' => 'Wanjiku', 'contract_status' => 'active',
            'creator_share_pct' => 70.0, 'unique_hours' => 2, 'viewers' => 4, 'plays' => 5, 'creator_payout_kes' => 466.67,
            'videos' => 1, 'lifetime_unique_hours' => 9.5, 'lifetime_viewers' => 12];
        $summary = ['month' => '2026-11', 'unique_hours' => 2, 'viewers' => 4, 'plays' => 5, 'creator_payout_kes' => 466.67];
        if ($role !== 'creator') {
            $row += ['watch_hours' => 3, 'repeat_hours' => 1];
            $summary += ['watch_hours' => 3];
        }
        if ($role === 'staff') { // the API leaves out all money for staff
            unset($row['creator_payout_kes'], $row['creator_share_pct'], $summary['creator_payout_kes']);
        } elseif ($role !== 'creator') {
            $row += ['share_pct' => 66.67, 'content_revenue_kes' => 666.67, 'platform_share_kes' => 200];
            $summary += ['content_revenue_kes' => 666.67, 'platform_share_kes' => 200];
        }
        return ['month' => '2026-11', 'items' => [$row], 'summary' => $summary];
    }

    public function test_titles_list_wording_per_role(): void
    {
        Http::fake([
            self::API . '/portal/titles*' => Http::sequence()->push($this->titles('creator'))->push($this->titles('staff'))->push($this->titles('finance')),
            self::API . '/portal/creators*' => Http::response([]),
        ]);
        $this->signedInAs('creator')->get('/titles')->assertOk()
            ->assertSee('Watchtime (hrs)')->assertSee('Lifetime watchtime (hrs)')
            ->assertDontSee('Unique')->assertDontSee('Repeat');
        $this->signedInAs('staff')->get('/titles')->assertOk()
            ->assertSee('Unique hrs')->assertSee('Repeat hrs')->assertDontSee('Watchtime')
            ->assertDontSee('KES')->assertDontSee('earn')->assertDontSee('split');
        $this->signedInAs('finance')->get('/titles')->assertOk()->assertSee('Creator earns')->assertSee('Platform keeps');
    }

    public function test_staff_manage_content_but_not_users_or_the_pool(): void
    {
        Http::fake();
        $this->signedInAs('staff')->get('/people/team')->assertForbidden();
        $this->signedInAs('staff')->post('/people', ['role' => 'admin', 'display_name' => 'X', 'email' => 'x@x.io', 'password' => 'password1'])->assertForbidden();
        $this->signedInAs('staff')->patch('/people/9b2c1f3e-1111-4a5b-8c9d-123456789abc', ['group' => 'team', 'active' => 0])->assertForbidden();
        $this->signedInAs('staff')->put('/revenue/2026-11/pool', ['mode' => 'override', 'amount_kes' => 1])->assertForbidden();
        Http::assertNothingSent();

        Http::fake([self::API . '/portal/titles/7' => Http::response(['id' => 7, 'updated' => ['name']])]);
        $this->signedInAs('staff')->patch('/titles/7', ['name' => 'New name'])->assertRedirect('/titles/7?tab=details');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && !isset($r['creator_share_pct']) && !isset($r['contract_status']));
        // Revenue, earnings and contract terms aren't for staff.
        $this->signedInAs('staff')->get('/revenue')->assertForbidden();
        $this->signedInAs('staff')->patch('/titles/7', ['name' => 'X', 'creator_share_pct' => 90, 'contract_status' => 'active'])
            ->assertSessionHasErrors(['creator_share_pct', 'contract_status']);
    }

    public function test_finance_only_views(): void
    {
        Http::fake();
        $this->signedInAs('finance')->get('/titles/new')->assertForbidden();
        $this->signedInAs('finance')->patch('/titles/7', ['name' => 'x'])->assertForbidden();
        $this->signedInAs('finance')->put('/titles/7/artwork')->assertForbidden();
        $this->signedInAs('finance')->post('/titles/7/videos', ['name' => 'x'])->assertForbidden();
        $this->signedInAs('finance')->put('/revenue/2026-11/pool', ['mode' => 'override', 'amount_kes' => 1])->assertForbidden();
        $this->signedInAs('finance')->get('/people/team')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_team_sees_streamers_payments_and_viewers(): void
    {
        Http::fake([
            self::API . '/portal/streamers?*' => Http::response(['total' => 1, 'summary' => ['streamers' => 1, 'subscribed' => 1],
                'streamers' => [['id' => 'a1', 'email' => 'viewer@example.com', 'display_name' => 'Wanjiru', 'phone' => '254712345678',
                    'created_at' => '2026-10-01T10:00:00Z', 'plan_expires_at' => '2026-12-20T10:00:00Z', 'plan_active' => true,
                    'plan_name' => 'Monthly', 'paid_kes' => 400, 'payments' => 2, 'last_paid_at' => null,
                    'last_watched_at' => '2026-11-27T10:00:00Z', 'watch_hours' => 3.5]]]),
            self::API . '/portal/payments?*' => Http::response(['total' => 1,
                'summary' => ['payments' => 1, 'received_kes' => 200, 'succeeded' => 1, 'pending' => 0, 'failed' => 0],
                'payments' => [['id' => 'p1', 'account_id' => 'a1', 'email' => 'viewer@example.com', 'display_name' => 'Wanjiru',
                    'plan_name' => 'Monthly', 'amount' => 200, 'currency' => 'KES', 'phone' => '254712345678', 'status' => 'succeeded',
                    'receipt' => 'SJK3H2Q7PL', 'result_code' => 0, 'result_desc' => null, 'created_at' => '2026-11-20T10:00:00Z',
                    'completed_at' => '2026-11-20T10:01:00Z', 'paid_until' => '2026-12-20T10:00:00Z']]]),
            self::API . '/portal/videos/3/viewers*' => Http::response(['month' => null, 'total' => 1,
                'video' => ['id' => 3, 'name' => 'Pilot', 'season' => 1, 'episode' => 1, 'duration_s' => 1800, 'title_id' => 7, 'title_name' => 'Nairobi Nights'],
                'viewers' => [['account_id' => 'a1', 'email' => 'viewer@example.com', 'display_name' => 'Wanjiru', 'phone' => null,
                    'unique_hours' => 0.5, 'watch_hours' => 0.75, 'plays' => 2, 'first_watched_at' => '2026-11-01T10:00:00Z',
                    'last_watched_at' => '2026-11-02T10:00:00Z', 'completed' => false, 'progress_pct' => 60.0]]]),
        ]);
        $this->signedInAs('finance')->get('/streamers')->assertOk()->assertSee('Wanjiru')->assertSee('KES 400');
        $this->signedInAs('finance')->get('/payments')->assertOk()->assertSee('SJK3H2Q7PL');
        $this->signedInAs('staff')->get('/titles/7/videos/3/viewers')->assertOk()->assertSee('viewer@example.com')->assertSee('60%')
            ->assertSee('/streamers/a1', false);
        $this->signedInAs('staff')->get('/titles/8/videos/3/viewers')->assertNotFound(); // video belongs to title 7
    }

    public function test_admins_see_the_roles_page(): void
    {
        Http::fake([self::API . '/portal/roles' => Http::response([
            'permissions' => [['key' => 'manage_users', 'description' => 'Add portal users, change roles']],
            'roles' => [
                ['role' => 'admin', 'description' => 'Runs the portal', 'permissions' => ['manage_users'],
                    'members' => [['id' => 'u1', 'email' => 'c@example.com', 'display_name' => 'Wanjiku']]],
                ['role' => 'finance', 'description' => 'Views everything', 'permissions' => [], 'members' => []],
            ],
        ])]);
        $this->signedInAs('admin')->get('/people/roles')->assertOk()
            ->assertSee('Add portal users, change roles')->assertSee('Runs the portal')->assertSee('(you)', false);
        $this->signedInAs('staff')->get('/people/roles')->assertForbidden();
        $this->signedInAs('finance')->get('/people/roles')->assertForbidden();
    }

    public function test_finance_checks_a_pending_payment_with_mpesa(): void
    {
        $id = '7c9e6679-7425-40de-944b-e07fc1f90ae7';
        Http::fake([self::API . "/portal/payments/{$id}/check" => Http::response([
            'outcome' => 'succeeded', 'message' => 'M-Pesa confirmed the payment. The subscription has been credited.',
            'payment' => ['id' => $id, 'status' => 'succeeded'],
        ])]);
        $this->signedInAs('finance')->from('/payments')->post("/payments/{$id}/check")
            ->assertRedirect('/payments')->assertSessionHas('status', 'M-Pesa confirmed the payment. The subscription has been credited.');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API . "/portal/payments/{$id}/check");
    }

    public function test_check_all_pending_summarises_the_results(): void
    {
        Http::fake([self::API . '/portal/payments/check-pending' => Http::response([
            'checked' => 4, 'succeeded' => 2, 'failed' => 1, 'still_pending' => 1, 'query_failed' => 0, 'not_pending' => 0,
            'still_pending_total' => 1, 'results' => [],
        ])]);
        $this->signedInAs('admin')->from('/payments')->post('/payments/check-pending')->assertRedirect('/payments')
            ->assertSessionHas('status', 'Checked 4 pending payments with M-Pesa: 2 confirmed and credited, 1 failed, 1 still waiting on M-Pesa.');
    }

    public function test_staff_and_creators_cannot_check_payments(): void
    {
        Http::fake();
        foreach (['staff', 'creator'] as $role) {
            $this->signedInAs($role)->post('/payments/7c9e6679-7425-40de-944b-e07fc1f90ae7/check')->assertForbidden();
            $this->signedInAs($role)->post('/payments/check-pending')->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_pending_payments_show_the_check_button(): void
    {
        $payment = ['id' => 'p1', 'account_id' => 'a1', 'email' => 'v@example.com', 'display_name' => 'V', 'plan_name' => 'Monthly',
            'amount' => 200, 'currency' => 'KES', 'phone' => '254700000001', 'status' => 'pending', 'receipt' => null,
            'result_code' => null, 'result_desc' => null, 'created_at' => '2026-11-28T08:00:00Z', 'completed_at' => null,
            'paid_until' => null, 'last_checked_at' => null];
        Http::fake([self::API . '/portal/payments?*' => Http::response(['total' => 1,
            'summary' => ['payments' => 1, 'received_kes' => 0, 'succeeded' => 0, 'pending' => 1, 'failed' => 0],
            'payments' => [$payment]])]);
        $this->signedInAs('finance')->get('/payments')->assertOk()
            ->assertSee('Check with M-Pesa')->assertSee('Check all pending with M-Pesa');
        $this->signedInAs('admin')->get('/payments')->assertOk()->assertSee('Check with M-Pesa');
        // Staff see payments but can't act on them.
        $this->signedInAs('staff')->get('/payments')->assertOk()->assertSee('v@example.com')
            ->assertDontSee('Check with M-Pesa')->assertDontSee('Check all pending');
    }

    public function test_videos_are_added_as_hls_folders(): void
    {
        Http::fake([self::API . '/portal/titles/7/videos' => Http::response(['id' => 9, 'hls_status' => 'ready'], 201)]);
        $this->signedInAs('staff')->post('/titles/7/videos', ['name' => 'Pilot', 'source_path' => 'pilot.mp4'])
            ->assertSessionHasErrors('hls_dir');
        $this->signedInAs('staff')
            ->post('/titles/7/videos', ['name' => 'Pilot', 'hls_dir' => 'SERIES_hls/s01e01', 'season' => 1, 'episode' => 1, 'source_path' => 'x.mp4'])
            ->assertRedirect('/titles/7?tab=videos');
        Http::assertSent(fn (Request $r) => $r['hls_dir'] === 'SERIES_hls/s01e01' && !isset($r['source_path']) && (int) $r['episode'] === 1);
    }

    private function plan(array $overrides = []): array
    {
        return $overrides + ['id' => 1, 'code' => 'monthly', 'name' => 'Monthly', 'price' => 300, 'currency' => 'KES',
            'period_days' => 30, 'max_streams' => 1, 'active' => true, 'sort' => 0, 'created_at' => '2026-11-20T10:00:00Z',
            'active_subscribers' => 3, 'payments' => 5];
    }

    public function test_admins_create_and_edit_plans(): void
    {
        Http::fake([
            self::API . '/portal/plans' => Http::response($this->plan(['code' => 'weekly', 'name' => 'Weekly', 'price' => 100, 'period_days' => 7]), 201),
            self::API . '/portal/plans/monthly' => Http::response($this->plan(['price' => 350])),
        ]);
        $this->signedInAs('admin')->post('/plans', ['name' => 'Weekly', 'price' => 100, 'period_days' => 7, 'active' => 1])
            ->assertRedirect('/plans')->assertSessionHas('status', 'Plan "Weekly" created: KES 100 for 7 days. Customers can buy it now.');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['code'] === 'weekly' && $r['price'] === 100
            && $r['active'] === true && !isset($r['max_streams']));
        $this->signedInAs('admin')->patch('/plans/monthly', ['name' => 'Monthly', 'price' => 350, 'period_days' => 30, 'active' => 1])
            ->assertRedirect('/plans');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r['price'] === 350);
        $this->signedInAs('admin')->post('/plans', ['name' => 'Bad', 'price' => 99.5, 'period_days' => 7])
            ->assertSessionHasErrors('price');
    }

    public function test_only_admins_change_plans(): void
    {
        Http::fake([self::API . '/portal/plans' => Http::response([$this->plan()])]);
        foreach (['staff', 'finance'] as $role) {
            $this->signedInAs($role)->get('/plans')->assertOk()->assertSee('Monthly')->assertSee('KES 300')
                ->assertDontSee('New plan')->assertDontSee('Save plan');
            $this->signedInAs($role)->post('/plans', ['name' => 'X', 'price' => 1, 'period_days' => 1])->assertForbidden();
            $this->signedInAs($role)->patch('/plans/monthly', ['name' => 'X', 'price' => 1, 'period_days' => 1])->assertForbidden();
        }
        $this->signedInAs('admin')->get('/plans')->assertOk()->assertSee('New plan')->assertSee('Save plan');
        $this->signedInAs('creator')->get('/plans')->assertForbidden();
    }

    public function test_title_credits_are_sent_in_the_api_shape(): void
    {
        Http::fake([self::API . '/portal/titles/7' => Http::response(['id' => 7, 'updated' => []])]);
        $this->signedInAs('staff')->patch('/titles/7', [
            'name' => 'Deepfake', 'release_date' => '2025-08-15',
            'cast' => "Wanjiru Kamau | Nia Mwende | Lead\r\nBrian Ochieng | Detective Otieno\n\n  Faith Akinyi  ",
            'production_directors' => 'Sarah Wambui', 'production_producers' => 'David Kariuki, Mercy Njeri ,',
            'production_country' => 'Kenya', 'production_extra' => '{"notes":"keep me","budget_kes":4500000}',
        ])->assertRedirect('/titles/7?tab=details');
        Http::assertSent(function (Request $r) {
            return $r['release_date'] === '2025-08-15'
                && $r['cast'] === [
                    ['name' => 'Wanjiru Kamau', 'character' => 'Nia Mwende', 'role' => 'Lead'],
                    ['name' => 'Brian Ochieng', 'character' => 'Detective Otieno'],
                    ['name' => 'Faith Akinyi'],
                ]
                && (array) $r['production'] == ['directors' => ['Sarah Wambui'], 'producers' => ['David Kariuki', 'Mercy Njeri'],
                    'country' => 'Kenya', 'notes' => 'keep me', 'budget_kes' => 4500000];
        });
        $this->signedInAs('staff')->patch('/titles/7', ['name' => 'X', 'release_date' => '15/08/2025'])
            ->assertSessionHasErrors('release_date');
    }

    public function test_creators_see_cast_and_production_read_only(): void
    {
        $title = ['id' => 7, 'slug' => 'deepfake', 'kind' => 'film', 'name' => 'Deepfake', 'synopsis' => 'A thriller',
            'year' => 2025, 'release_date' => '2025-08-15', 'genres' => ['thriller'], 'rating' => '16', 'poster' => null,
            'backdrop' => null, 'published' => true, 'creator_id' => 'u1', 'creator_name' => 'Wanjiku',
            'creator_share_pct' => 70.0, 'contract_status' => 'active', 'created_at' => '2026-11-20T10:00:00Z',
            'cast' => [['name' => 'Wanjiru Kamau', 'character' => 'Nia Mwende', 'role' => 'Lead', 'photo' => null]],
            'production' => ['companies' => ['Nairobi Noir Pictures'], 'directors' => ['Sarah Wambui'], 'producers' => [],
                'writers' => [], 'country' => 'Kenya', 'language' => 'Swahili', 'notes' => 'Sample data']];
        Http::fake([self::API . '/portal/titles/7*' => Http::response(['title' => $title, 'year' => 2026, 'months' => [],
            'totals' => ['unique_hours' => 0, 'plays' => 0, 'creator_payout_kes' => 0], 'videos' => []])]);
        $this->signedInAs('creator')->get('/titles/7?tab=details')->assertOk()
            ->assertSee('Released 15 Aug 2025')->assertSee('Wanjiru Kamau')->assertSee('Nia Mwende')
            ->assertSee('Directed by Sarah Wambui')->assertSee('Nairobi Noir Pictures')
            ->assertDontSee('name="cast"', false);
    }

    public function test_staff_map_artwork_from_the_hls_folder(): void
    {
        $title = ['id' => 7, 'slug' => 'deepfake', 'kind' => 'film', 'name' => 'Deepfake', 'synopsis' => '', 'year' => 2025,
            'release_date' => null, 'genres' => [], 'rating' => null, 'poster' => '/images/titles/p.jpg', 'backdrop' => null,
            'thumbnail' => '/images/titles/t.jpg', 'mobile_backdrop' => null, 'published' => true, 'creator_id' => 'u1',
            'creator_name' => 'Wanjiku', 'creator_share_pct' => 70.0, 'contract_status' => 'active',
            'created_at' => '2026-11-20T10:00:00Z', 'cast' => [], 'production' => []];
        Http::fake([
            self::API . '/portal/titles/7/artwork' => fn ($r) => $r->method() === 'GET'
                ? Http::response(['folder' => 'DEEPFAKE_hls', 'files' => [
                    ['name' => 'deepfake_mobile_backdrop_1080x1920.jpg', 'matches' => 'mobile_backdrop'],
                    ['name' => 'deep_fake.jpeg', 'matches' => null]]])
                : Http::response(['files' => ['mobile_backdrop' => 'deepfake_mobile_backdrop_1080x1920.jpg', 'thumbnail' => 'deep_fake.jpeg']]),
            self::API . '/portal/titles/7*' => Http::response(['title' => $title, 'year' => 2026, 'months' => [],
                'totals' => ['unique_hours' => 0, 'plays' => 0, 'creator_payout_kes' => 0], 'videos' => []]),
            self::API . '/portal/creators*' => Http::response([]),
        ]);
        $this->signedInAs('staff')->get('/titles/7?tab=details')->assertOk()
            ->assertSee('Mobile backdrop')->assertSee('9:16')->assertSee('DEEPFAKE_hls')
            ->assertSee('Empty uses deepfake_mobile_backdrop_1080x1920.jpg')->assertDontSee('type="file"', false);
        $this->signedInAs('staff')->put('/titles/7/artwork', ['thumbnail' => 'deep_fake.jpeg'])
            ->assertSessionHas('status', 'Artwork set (mobile backdrop: deepfake_mobile_backdrop_1080x1920.jpg, thumbnail: deep_fake.jpeg).');
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/portal/titles/7/artwork')
            && $r['thumbnail'] === 'deep_fake.jpeg' && empty($r->data()['poster'] ?? null));
        $this->signedInAs('finance')->put('/titles/7/artwork', [])->assertForbidden();
    }

    public function test_cast_is_entered_as_labelled_rows(): void
    {
        Http::fake([
            self::API . '/portal/titles' => Http::response(['id' => 9], 201),
            self::API . '/portal/creators*' => Http::response([]),
            self::API . '/portal/me' => Http::response(['id' => 's1', 'role' => 'staff']),
        ]);
        $this->signedInAs('staff')->get('/titles/new')->assertOk()
            ->assertSee("Actor's name", false)->assertSee('Character they play')->assertSee('Photo (optional)')
            ->assertSee('+ Add cast member')->assertSee('name="cast[0][name]"', false)->assertDontSee('<textarea id="cast"', false);

        $this->signedInAs('staff')->post('/titles', ['name' => 'Deepfake', 'kind' => 'film', 'cast' => [
            ['name' => ' Wanjiru Kamau ', 'character' => 'Nia Mwende', 'role' => 'Lead', 'photo' => ''],
            ['name' => '', 'character' => '', 'role' => '', 'photo' => ''],          // the spare empty row
            ['name' => 'Brian Ochieng', 'character' => 'Detective Otieno', 'role' => '', 'photo' => 'https://x.test/b.jpg'],
        ]])->assertRedirect('/titles/9?tab=details');
        Http::assertSent(fn (Request $r) => $r->url() === self::API . '/portal/titles' && $r['cast'] === [
            ['name' => 'Wanjiru Kamau', 'character' => 'Nia Mwende', 'role' => 'Lead'],
            ['name' => 'Brian Ochieng', 'character' => 'Detective Otieno', 'photo' => 'https://x.test/b.jpg'],
        ]);

        $this->signedInAs('staff')->from('/titles/new')->post('/titles', ['name' => 'X', 'kind' => 'film', 'cast' => [
            ['name' => 'A'], ['name' => '', 'character' => 'Nia'],
        ]])->assertSessionHasErrors(['cast' => "Cast member 2: enter the actor's name, or clear the row."]);
    }
}
