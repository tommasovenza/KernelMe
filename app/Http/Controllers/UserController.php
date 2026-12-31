<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;


class UserController extends Controller
{
    //
    public function showLogin(): View
    {
        return view('layout.login');
    }

    public function authUser(Request $request): RedirectResponse
    {
        // getting credentials
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            // do not track myself in analytics
            Cookie::queue('no_track', '1', 60 * 24 * 365);

            return redirect()
                ->intended('blog')
                ->with('message', 'User Login Successfully');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // add a session to avoid my visits app in analytics data
        session()->flash('skip_tracking', true);

        return redirect('/')->with('message', 'User Logout Successfully');
    }
}
