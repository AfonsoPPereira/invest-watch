<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController
{
    public function store(Request $request): JsonResponse
    {
        $request->merge(['email' => mb_strtolower((string) $request->string('email'))]);
        $user = User::create($request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            // bcrypt ignores what comes after 72 bytes.
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ], [
            'email.*' => 'Este email não é válido ou já tem conta.',
            'password.*' => 'A palavra-passe deve ter entre 12 e 72 caracteres.',
        ]));
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json(['email' => $user->email], 201);
    }
}
