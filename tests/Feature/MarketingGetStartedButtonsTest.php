<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MarketingGetStartedButtonsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function marketing_pages_render_clean_get_started_links(): void
    {
        $cases = [
            ['/en', [
                '/en/register?type=client',
                '/en/register?type=tasker',
            ]],
            ['/en/how-it-works', [
                '/en/register?type=client',
                '/en/register?type=tasker',
            ]],
            ['/en/pricing', [
                '/en/register',
            ]],
            ['/en/success-stories', [
                '/en/register',
            ]],
            ['/en/tasker-guide', [
                '/en/register?type=tasker',
            ]],
        ];

        foreach ($cases as [$uri, $expectedLinks]) {
            $response = $this->get($uri);

            $response->assertOk();
            $response->assertDontSee('// Line', false);
            $response->assertDontSee('// Lines', false);
            $response->assertDontSee('// Around line', false);

            foreach ($expectedLinks as $href) {
                $response->assertSee('href="'.url($href).'"', false);
            }
        }
    }
}
