<?php

namespace App\Http\Controllers;

class ToolController extends Controller
{
    // Kunci internal (mis. gabung-pdf) => alamat publik bahasa Inggris (merge-pdf)
    public static function publicSlug(string $internal): string
    {
        return array_search($internal, config('sedot.slugs'), true) ?: $internal;
    }

    public function home()
    {
        return view('home', ['tools' => config('sedot.tools'), 'categories' => config('sedot.categories')]);
    }

    public function show(string $tool)
    {
        $tools = config('sedot.tools');
        $slugs = config('sedot.slugs');
        if (isset($tools[$tool]) && ($pub = self::publicSlug($tool)) !== $tool) {
            return redirect()->route('tools.show', $pub, 301);
        }
        $key = $slugs[$tool] ?? null;
        abort_unless($key && isset($tools[$key]), 404);
        if (! empty($tools[$key]['login']) && ! auth()->check()) {
            redirect()->setIntendedUrl(route('tools.show', $tool));

            return view('tools.locked', ['slug' => $key, 'tool' => $tools[$key]]);
        }

        return view('tools.show', ['slug' => $key, 'tool' => $tools[$key]]);
    }
}
