<?php

namespace App\Support;

use App\Models\SystemConfig;

/**
 * Editable public-website text managed from the PR Dashboard.
 *
 * Stored as one JSON document in system_configs under the "website_settings"
 * key. Only the keys declared in DEFAULTS can be read or written, so the
 * public API never leaks arbitrary configuration.
 */
class WebsiteSettings
{
    public const CONFIG_KEY = 'website_settings';

    public const DEFAULTS = [
        // Media menu links
        'gallery_label' => 'Gallery',
        'gallery_url' => '/photos',
        'magazine_label' => 'Magazine',
        'magazine_url' => '/magazine',

        // Contact tab (head office)
        'contact_address' => 'Zimbabwe Media Commission House, 108 Swan Drive, Alexandra Park, Harare',
        'contact_switchboard' => '+263 242 253509/10, +263 242 253572/5/6',
        'contact_hotline' => '0719 299 150',
        'contact_email' => 'info@zmc.org.zw',
        'contact_hours' => 'Mon - Fri: 8:00 AM - 4:30 PM',

        // Chatbot (ZMC Assistant)
        'chatbot_name' => 'ZMC Assistant',
        'chatbot_welcome' => "Hello! Welcome to the Zimbabwe Media Commission. I'm the ZMC Assistant.\n\nChoose a category below to get started, or type your question.",
        'chatbot_fallback' => 'I can help with Accreditation, Registration, Media Complaint Handling, FOIA Appeals, Capacity Building, fees, and contact details. Tap the Main Menu button below to browse categories, or rephrase your question.',
    ];

    /** Stored values merged over the defaults, restricted to known keys. */
    public static function all(): array
    {
        $stored = SystemConfig::getValue(self::CONFIG_KEY, []);
        if (!is_array($stored)) {
            $stored = [];
        }

        return array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
    }

    /** Persist the given known keys, leaving the rest untouched. */
    public static function save(array $values): void
    {
        $current = self::all();
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($key, $values)) {
                $current[$key] = (string) $values[$key];
            }
        }

        SystemConfig::setValue(self::CONFIG_KEY, $current);
    }
}
