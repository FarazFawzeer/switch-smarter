<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoutingController extends Controller
{
    public function index(Request $request)
    {

        $user = Auth::user(); // logged-in user
        return view('index', compact('user'));
    }

    /**
     * Display a view based on first route param
     *
     * @return \Illuminate\Http\Response
     */
    public function root(Request $request, $first)
    {
        // the dashboard needs its controller's data — never render it bare
        if ($first === 'index') {
            return redirect()->route('dashboard');
        }

        return $this->page($first);
    }

    /**
     * second level route
     */
    public function secondLevel(Request $request, $first, $second)
    {
        return $this->page($first . '.' . $second);
    }

    /**
     * Template pages by URL (e.g. /pages/404). An address with no page behind it is a plain
     * "Page not found" (404), never a server error, and only simple page names are looked up.
     */
    private function page(string $name)
    {
        abort_unless(preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)?$/i', $name) && view()->exists($name), 404);

        return view($name);
    }
}
