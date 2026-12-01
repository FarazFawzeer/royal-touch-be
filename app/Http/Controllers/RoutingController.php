<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

class RoutingController extends Controller
{
    public function index(Request $request)
    {
        return view('index', ['user' => Auth::user()]);
    }

    /**
     * Render a template page from its URL segments, e.g. /ui/buttons -> ui.buttons.
     */
    public function root(Request $request, string $first)
    {
        return $this->render([$first]);
    }

    public function secondLevel(Request $request, string $first, string $second)
    {
        return $this->render([$first, $second]);
    }

    public function thirdLevel(Request $request, string $first, string $second, string $third)
    {
        return $this->render([$first, $second, $third]);
    }

    /**
     * Only render real page views; never layouts/partials, and 404 on anything unknown.
     */
    private function render(array $segments)
    {
        foreach ($segments as $segment) {
            abort_unless(preg_match('/^[A-Za-z0-9_-]+$/', $segment), 404);
        }

        abort_if(in_array($segments[0], ['layouts', 'vendor', 'errors'], true), 404);

        $view = implode('.', $segments);
        abort_unless(View::exists($view), 404);

        return view($view);
    }
}
