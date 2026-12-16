<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountsPagesTest extends TestCase
{
    public function test_accounts_queue_upload_and_rate_pages_render(): void
    {
        $accounts = $this->makeStaff('accounts_payments');

        foreach ([
            '/staff/accounts/queue',
            '/staff/accounts/paid-via-upload',
            '/staff/accounts/rbz-rate',
        ] as $url) {
            $this->actingAs($accounts)
                ->withSession(['active_staff_role' => 'accounts_payments'])
                ->get($url)
                ->assertOk();
        }
    }
}
