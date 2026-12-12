<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageGuideTest extends TestCase
{
    public function test_every_configured_guide_exists_and_has_action_instructions(): void
    {
        foreach (config('page-guides.routes') as $route => $file) {
            $this->assertTrue(app('router')->getRoutes()->hasNamedRoute($route), $route);
            $path = resource_path('guides/'.$file.'.md');
            $this->assertFileExists($path);
            $this->assertStringContainsString('## What you can do and how', file_get_contents($path));
        }
    }

    public function test_public_pages_render_their_own_guide_and_ignore_requested_file_paths(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'session.driver' => 'array']);
        $this->withoutVite();
        foreach (['welcome' => 'Choose your portal', 'login' => 'Administrator sign-in', 'bacenta.login' => 'Bacenta sign-in', 'sonta.login' => 'Sonta sign-in'] as $route => $title) {
            $this->get(route($route, ['guide' => '../../.env']))
                ->assertOk()->assertSee('data-guide-open', false)->assertSee('<h1>'.$title.'</h1>', false);
        }
    }
}
