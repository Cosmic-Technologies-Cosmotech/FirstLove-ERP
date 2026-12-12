<?php

namespace App\Services;

use Illuminate\Support\Str;

class PageGuide
{
    public function forCurrentPage(): array
    {
        $route = request()->route()?->getName() ?? '';
        $key = config("page-guides.routes")[$route] ?? 'general';
        if ($route === 'dashboard' && !auth('web')->check()) $key = 'bacenta-overview';
        $path = resource_path('guides/'.$key.'.md');
        if (!is_file($path)) $path = resource_path('guides/general.md');
        $markdown = file_get_contents($path);
        return [
            'html' => Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
        ];
    }
}
