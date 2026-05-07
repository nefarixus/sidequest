<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirectToVk()
    {
        return Socialite::driver('vkontakte')->redirect();
    }

    public function handleVkCallback(Request $request)
    {
        $frontendUrl = config('app.frontend_url', 'http://localhost:5000');

        try {
            $vkUser = Socialite::driver('vkontakte')->user();
        } catch (\Throwable $e) {
            return redirect($frontendUrl . '/login?error=vk_failed');
        }

        $user = User::where('vk_id', $vkUser->getId())->first();

        if (!$user) {
            $email = $vkUser->getEmail();
            if ($email) {
                $user = User::where('email', $email)->first();
            }

            if (!$user) {
                $baseLogin = Str::slug($vkUser->getName() ?: 'vkuser', '_') ?: 'vkuser';
                $login = $baseLogin;
                $i = 2;
                while (User::where('login', $login)->exists()) {
                    $login = $baseLogin . '_' . $i++;
                }

                $user = User::create([
                    'login'    => $login,
                    'email'    => $email ?: ('vk_' . $vkUser->getId() . '@placeholder.local'),
                    'password' => null,
                    'role'     => 'user',
                    'vk_id'    => $vkUser->getId(),
                ]);
            } else {
                $user->update(['vk_id' => $vkUser->getId()]);
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($frontendUrl . '/login?vk_success=1&login=' . urlencode($user->login) . '&role=' . $user->role);
    }
}
