<?php

namespace App\Support;

use App\Models\SystemConfig;
use Illuminate\Support\Facades\Http;

/**
 * Reads the USD/ZWG mid rate published by the Reserve Bank of Zimbabwe and
 * stores it in system_configs for ZWG payments. Accounts can still override
 * the rate by hand; the next successful sync replaces it.
 */
class RbzExchangeRate
{
    public const CONFIG_KEY = 'rbz_exchange_rate_zwg';

    public static function url(): string
    {
        return (string) config('services.rbz.rates_url', 'https://www.rbz.co.zw/index.php');
    }

    /**
     * Parse the RBZ exchange-rate table: USD/ZWG bid, ask and average (mid).
     *
     * @return array{rate:float,bid:float,ask:float,effective_date:string}|null
     */
    public static function parse(string $html): ?array
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $text = html_entity_decode(preg_replace('#<[^>]+>#', ' ', $html) ?? $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        if (!preg_match('/USD\s*\/\s*ZWG\s+([0-9][0-9,.]*)\s+([0-9][0-9,.]*)\s+([0-9][0-9,.]*)/iu', $text, $m)) {
            return null;
        }

        $num = static fn (string $v): float => (float) str_replace(',', '', $v);
        $bid = $num($m[1]);
        $ask = $num($m[2]);
        $mid = $num($m[3]);
        if ($bid <= 0 || $ask <= 0 || $mid <= 0) {
            return null;
        }

        $effective = now()->toDateString();
        if (preg_match('/EXCHANGE RATES\s+(\d{1,2})-(\d{1,2})-(\d{4})/iu', $text, $d)) {
            $effective = sprintf('%04d-%02d-%02d', (int) $d[3], (int) $d[2], (int) $d[1]);
        }

        return ['rate' => $mid, 'bid' => $bid, 'ask' => $ask, 'effective_date' => $effective];
    }

    /** @return array{rate:float,bid:float,ask:float,effective_date:string} */
    public static function fetch(): array
    {
        $response = Http::retry(3, 500)->timeout(20)->withHeaders(['Accept' => 'text/html'])->get(self::url());
        if (!$response->ok()) {
            throw new \RuntimeException('RBZ returned HTTP ' . $response->status() . '.');
        }

        $parsed = self::parse($response->body());
        if (!$parsed) {
            throw new \RuntimeException('Could not find the USD/ZWG mid rate on the RBZ page.');
        }

        return $parsed;
    }

    public static function current(): array
    {
        $settings = SystemConfig::getValue(self::CONFIG_KEY, []);

        return is_array($settings) ? $settings : [];
    }

    /**
     * @param array{rate:float,bid?:float,ask?:float,effective_date?:string} $parsed
     * @return array<string,mixed>
     */
    public static function store(array $parsed, ?int $userId = null): array
    {
        $settings = array_merge(self::current(), [
            'rate' => round((float) $parsed['rate'], 4),
            'bid' => isset($parsed['bid']) ? round((float) $parsed['bid'], 4) : null,
            'ask' => isset($parsed['ask']) ? round((float) $parsed['ask'], 4) : null,
            'effective_date' => $parsed['effective_date'] ?? now()->toDateString(),
            'source' => 'rbz_auto',
            'source_url' => self::url(),
            'fetched_at' => now()->toIso8601String(),
            'updated_by' => $userId,
        ]);

        SystemConfig::setValue(self::CONFIG_KEY, $settings);

        AuditTrail::log('rbz_exchange_rate_auto_updated', null, [
            'rate' => $settings['rate'],
            'bid' => $settings['bid'],
            'ask' => $settings['ask'],
            'effective_date' => $settings['effective_date'],
            'source_url' => $settings['source_url'],
        ]);

        return $settings;
    }
}
