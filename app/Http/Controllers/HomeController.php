<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        if (! $user->standaard_opleiding) {
            // /
            // / TIJDELIJK!!!
            if (! $user->teams->count()) {
                $team = Team::first();

                if ($team) {
                    $user->teams()->attach($team);

                    return redirect('/');
                }
            }
            // / TIJDELIJK!!!
            // /

            return view('users.standaard')->with('user', $user);
        }

        return redirect()->route('opleidingen.show', $user->standaard_opleiding);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = User::find(Auth::user()->id);
        $user->standaard_opleiding = $request->opleiding_id;
        $user->save();

        return redirect()->route('home');
    }
}
