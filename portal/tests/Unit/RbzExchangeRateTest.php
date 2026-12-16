<?php

namespace Tests\Unit;

use App\Support\RbzExchangeRate;
use Tests\TestCase;

class RbzExchangeRateTest extends TestCase
{
    public function test_parses_the_usd_zwg_mid_rate_and_date(): void
    {
        $html = <<<'HTML'
            <h2>EXCHANGE RATES 16-12-2026</h2>
            <table>
              <tr><th>CURRENCY</th><th>BID</th><th>ASK</th><th>AVG</th></tr>
              <tr><td>USD/ZWG</td><td>25.8672</td><td>26.9230</td><td>26.3951</td></tr>
              <tr><td>GBP/ZWG</td><td>33.1410</td><td>34.5018</td><td>33.8214</td></tr>
            </table>
        HTML;

        $parsed = RbzExchangeRate::parse($html);

        $this->assertNotNull($parsed);
        $this->assertEqualsWithDelta(26.3951, $parsed['rate'], 0.00001);
        $this->assertEqualsWithDelta(25.8672, $parsed['bid'], 0.00001);
        $this->assertEqualsWithDelta(26.9230, $parsed['ask'], 0.00001);
        $this->assertSame('2026-12-16', $parsed['effective_date']);
    }

    public function test_returns_null_when_the_rate_is_missing(): void
    {
        $this->assertNull(RbzExchangeRate::parse('<p>No rates published today</p>'));
    }
}
