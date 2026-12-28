<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController
{
    public function show(Request $request): array
    {
        return ['email' => $request->user()?->email];
    }

    public function store(Request $request): array
    {
        $credentials = $request->validate(['email' => ['required', 'string'], 'password' => ['required', 'string']]);
        $credentials['email'] = mb_strtolower($credentials['email']);
        if (! Auth::attempt($credentials, remember: true)) {
            throw ValidationException::withMessages(['email' => 'O email ou a palavra-passe não estão certos.']);
        }
        $request->session()->regenerate();

        return $this->show($request);
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();

        return response()->noContent();
    }
}
