<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Smoke crawl: every GET page without parameters in the two applicant portals must not return a server error. */
class CrawlTest extends TestCase
{
    private function crawl(string $prefix, $user): array
    {
        $bad = [];
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (!in_array('GET', $route->methods(), true) || !str_starts_with($route->uri(), $prefix) || str_contains($route->uri(), '{')) {
                continue;
            }
            $count++;
            $status = $this->actingAs($user)->get('/' . $route->uri())->status();
            if ($status >= 500) {
                $bad[] = "{$status} /{$route->uri()}";
            }
        }
        fwrite(STDERR, "\ncrawled {$count} pages under {$prefix}\n");

        return $bad;
    }

    public function test_practitioner_portal_has_no_server_errors(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user);
        $this->assertSame([], $this->crawl('portal/accreditation', $user));
    }

    public function test_media_house_portal_has_no_server_errors(): void
    {
        $this->assertSame([], $this->crawl('media-house/registration', $this->makeOrg()));
    }
}
