<?php

namespace App\Http\Controllers;

class ToolController extends Controller
{
    public function home()
    {
        return view('home', ['tools' => config('sedot.tools'), 'categories' => config('sedot.categories')]);
    }

    public function show(string $tool)
    {
        $tools = config('sedot.tools');
        abort_unless(isset($tools[$tool]), 404);

        return view('tools.show', ['slug' => $tool, 'tool' => $tools[$tool]]);
    }
}
