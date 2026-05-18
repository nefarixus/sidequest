<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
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

            $user = User::where($field, $login)->first();

            if (!$user || !Hash::check($data['password'], $user->password)) {
                return response()->json([
                    'message' => 'Неверный логин или пароль',
                ], 422);
            }

            return response()->json($this->tokenAuthResponse($user, 'OK'));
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

        return response()->json(
            $this->tokenAuthResponse($user->fresh(), 'Registered'),
            201
        );
    }

    /** Sanctum Bearer — надёжно через Vercel→Beget (без cookie-сессии) */
    private function tokenAuthResponse(User $user, string $message): array
    {
        $user->tokens()->where('name', 'spa')->delete();
        $plainToken = $user->createToken('spa')->plainTextToken;

        try {
            app(GamificationController::class)->recordDailyLogin($user);
        } catch (\Throwable $e) {
            \Log::warning('recordDailyLogin: ' . $e->getMessage());
        }

        return [
            'message' => $message,
            'token' => $plainToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'login' => $user->login,
                'email' => $user->email,
                'role' => $user->role,
                'points_balance' => (int) ($user->points_balance ?? 0),
            ],
        ];
    }

    /**
     * Отправить ссылку для восстановления пароля.
     * Временное решение: возвращаем success message без реальной отправки email.
     */
    public function passwordReset(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        // Временное решение: просто возвращаем success
        // Реальную отправку email нужно настроить через .env MAIL_*
        return response()->json([
            'message' => 'Если аккаунт с этим email существует, на него отправлена ссылка для восстановления.',
        ], 200);
    }
}