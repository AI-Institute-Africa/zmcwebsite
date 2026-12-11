<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Guests must never reach applicant pages/APIs, and the shared notices URL
 *  must send each portal type to its own notices page (not log journalists out). */
class GuestAccessTest extends TestCase
{
    public function test_guest_cannot_open_messages(): void
    {
        $this->get('/messages')->assertRedirect(route('login'));
        $this->get('/messages/application/1')->assertRedirect(route('login'));
    }

    public function test_guest_payment_status_is_4xx_not_500(): void
    {
        $this->getJson('/payments/999999/status')->assertUnauthorized();
        $this->get('/payments/999999/status')->assertRedirect(route('login'));
    }

    public function test_payment_status_for_unknown_application_is_404(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->getJson('/payments/999999999/status')->assertNotFound();
    }

    public function test_journalist_notices_events_redirects_to_accreditation_notices(): void
    {
        $user = $this->makeUser(); // profile_data portal = journalist
        $this->actingAs($user)
            ->get('/portal/notices-events')
            ->assertRedirect(route('accreditation.notices'));
    }

    public function test_media_house_notices_events_redirects_to_mediahouse_notices(): void
    {
        $org = $this->makeOrg(); // profile_data portal = mass_media
        $this->actingAs($org)
            ->get('/portal/notices-events')
            ->assertRedirect(route('mediahouse.notices'));
    }

    public function test_guest_notices_events_redirects_to_login(): void
    {
        $this->get('/portal/notices-events')->assertRedirect(route('login'));
    }
}
