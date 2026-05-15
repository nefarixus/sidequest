<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        try {
            $data = $request->validate([
                'login' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            $login = $data['login'];
            $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'login';

            if (!Auth::attempt([$field => $login, 'password' => $data['password']], true)) {
                return response()->json([
                    'message' => 'Неверный логин или пароль',
                ], 422);
            }

            $user = Auth::user();

            try {
                $request->session()->regenerate();
            } catch (\Throwable $e) {
                \Log::warning('session regenerate failed: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'OK',
                'user' => [
                    'id' => $user->id,
                    'login' => $user->login,
                    'email' => $user->email,
                    'role' => $user->role,
                    'points_balance' => (int) ($user->points_balance ?? 0),
                ],
            ]);
        } catch (\Throwable $e) {
            \Log::error('Login 500: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            $payload = ['message' => 'Ошибка входа на сервере'];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
            }

            return response()->json($payload, 500);
        }
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255', 'unique:users,login'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'login' => $data['login'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'user',
        ]);
        \Log::info('User registered: ID ' . $user->id . ', Login: ' . $user->login);

        // Log the user in after registration
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Registered',
            'user' => [
                'id' => $user->id,
                'login' => $user->login,
                'email' => $user->email,
                'role' => $user->role,
                'points_balance' => (int) $user->fresh()->points_balance,
            ],
        ], 201);
    }
}