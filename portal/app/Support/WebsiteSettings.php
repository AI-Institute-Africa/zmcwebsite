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

        // Chatbot curated answers (one per main category; buttons/links are fixed in the website code)
        'chatbot_suggestions' => "Latest press releases\nOpen tenders\nAny vacancies?\nHow do I register a media house?\nHow do I get a press card?\nVerify an accreditation number",
        'chatbot_answer_accreditation' => "📋 Accreditation\n\nAccreditation of journalists and media practitioners is provided for by Statutory Instrument 169C of 2002. SI 65 of 2022 prescribes the fees payable.\n\nRequirements — Local Practitioners:\n• Certified copy of National ID\n• One passport-sized photograph\n• Certified academic & professional qualifications (or samples of past work)\n• Reference materials (employer letter, testimonial, or referral)\n• Accreditation fee (SI 65 of 2022)\n\nRequirements — Foreign Practitioners:\n• Temporary Employment Permit (TEP) / Ministry clearance\n• Copy of a valid passport\n• One passport-sized photograph\n• Accreditation fee (SI 65 of 2022)",
        'chatbot_answer_registration' => "🏢 Mass Media Service Registration\n\nRegistration of mass media services is provided for by SI 169C of 2002 as read with SI 10 of 2004. SI 65 of 2022 prescribes the fees payable.\n\nRequirements — Local Media Organizations:\n• Projected cash flow & balance sheet (3 years)\n• Editorial charter, code of ethics & code of conduct\n• Market analysis and in-house style book\n• Certified IDs for directors\n• Dummy copy, mission statement\n• Certificate of incorporation & memorandum of association\n• Application & registration fee (SI 65 of 2022)\n\nRequirements — Foreign Representative Office:\n• Ministry clearance to operate a representative office\n• Proof of registration in home country\n• Names & certified IDs of office personnel\n• Zimbabwe contact details (address, email, phone)\n• Application & registration fee (SI 65 of 2022)",
        'chatbot_answer_complaints' => "⚖️ Media Complaint Handling\n\nThe Zimbabwe Media Commission handles complaints related to media and media practitioners — covering print, broadcast and digital media.\n\nThe Commission receives and considers complaints from the public and, where appropriate, takes action against journalists or persons employed in the media who breach any law or applicable code of conduct.",
        'chatbot_answer_appeals' => "📑 Freedom of Information Act (FOIA) Appeals\n\nUnder the FOIA, the Zimbabwe Media Commission reviews decisions relating to access to information held by public entities, and receives appeals from members of the public denied access to requested information.\n\nYou have the right to appeal if a public entity has refused your request, delayed unreasonably, charged excessive fees, or provided incomplete information.\n\nThe FOIA forms (the Request Form and the Appeal Form) are contained in the Statutory Instrument documents — specifically SI 229 of 2021, the Freedom of Information (General) Regulations — which you can download from the Resources page.",
        'chatbot_answer_training' => "🎓 Capacity Building\n\nIn line with its mandate to promote freedom of expression and uphold professional standards, the ZMC provides targeted capacity-building programs for media practitioners.\n\nThese focus on enhancing digital skills, enforcing media ethics and professional standards, ensuring journalist safety, advancing inclusive policies, and delivering decentralized training across all provinces.",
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
                // Browsers send textarea line breaks as CRLF; store plain LF.
                $current[$key] = str_replace(["\r\n", "\r"], "\n", (string) $values[$key]);
            }
        }

        SystemConfig::setValue(self::CONFIG_KEY, $current);
    }
}
