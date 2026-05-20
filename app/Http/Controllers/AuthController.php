<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Kakao OAuth 인증 페이지로 리다이렉트한다.
     */
    public function kakaoRedirect(): RedirectResponse
    {
        // redirect·user 모두 stateless로 맞춰야 함. 세션 기반 state 검증 실패(InvalidStateException) 방지.
        return Socialite::driver('kakao')->stateless()->redirect();
    }

    /**
     * Kakao OAuth 콜백: 사용자 동기화 후 웹 세션 로그인한다.
     */
    public function kakaoCallback(AuthService $authService): RedirectResponse
    {
        $kakaoUser = Socialite::driver('kakao')->stateless()->user();
        $user = $authService->loginWithKakao($kakaoUser);
        Auth::login($user);

        return redirect()->intended('/');
    }

    /**
     * 세션 로그아웃 및 CSRF 토큰을 재발급한다.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * 현재 웹 세션 사용자 정보를 JSON으로 반환한다.
     */
    public function currentUser(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = Auth::user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ]);
    }
}
