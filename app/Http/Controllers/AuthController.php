<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => 'Ссылка для восстановления пароля отправлена на ваш email.',
            ], 200);
        }

        return response()->json([
            'message' => 'Не удалось отправить ссылку для восстановления.',
        ], 422);
    }
    
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:6|confirmed',
            'token' => 'required|string',
        ]);

        // Проверяем токен в таблице password_reset_tokens
        $resetToken = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (!$resetToken) {
            return response()->json([
                'message' => 'Неверный или устаревший токен.',
            ], 422);
        }

        // Проверяем что токен не истёк (2 часа)
        $tokenAge = strtotime($resetToken->created_at);
        if (time() - $tokenAge > 7200) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'message' => 'Срок действия токена истёк.',
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Пользователь не найден.',
            ], 404);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        // Удаляем использованный токен
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        \Log::info('Password reset for user: ' . $user->id . ' email: ' . $request->email);

        return response()->json([
            'message' => 'Пароль успешно изменён.',
        ], 200);
    }
}