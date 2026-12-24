<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_every_page_sends_the_protection_headers(): void
    {
        foreach (['/', '/login', '/nothing-here'] as $url) {
            $response = $this->get($url);
            $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("object-src 'none'", $policy);
            $this->assertStringNotContainsString('unsafe-', $policy);
        }
    }

    /** The content policy blocks these in the browser, so they would silently not work. */
    public function test_views_have_no_inline_handlers_or_styles(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\s(style|on[a-z]+)="/', $file->getContents(), $file->getRelativePathname());
        }
    }

    /** Unescaped output is how scripts get in. Every use has to be on this list, with a reason. */
    public function test_unescaped_output_is_limited_to_known_safe_places(): void
    {
        $safe = [
            'account/security.blade.php', // QR code drawn by Fortify
            'components/json-ld.blade.php', // JSON encoded with HTML characters escaped
            'seo/sitemap.blade.php', // Only prints the fixed XML line at the top
            'store/page.blade.php', // Markdown with HTML stripped
        ];
        foreach (File::allFiles(resource_path('views')) as $file) {
            $name = str_replace('\\', '/', $file->getRelativePathname());
            if (str_contains($file->getContents(), '{!!')) {
                $this->assertContains($name, $safe);
            }
        }
    }

    public function test_forms_carry_a_csrf_token(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/<form\b[^>]*method="post"(?:[^>]|(?<=[-=])>)*>.*?<\/form>/is', $file->getContents(), $forms);
            foreach ($forms[0] as $form) {
                $this->assertStringContainsString('@csrf', $form, $file->getRelativePathname());
            }
        }
    }
}
