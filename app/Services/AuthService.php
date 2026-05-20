<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Socialite\Two\User as SocialiteUser;

class AuthService
{
    private const PROVIDER_KAKAO = 'kakao';

    private const DEFAULT_KAKAO_DISPLAY_NAME = 'Kakao User';

    /**
     * Kakao OAuth 콜백 이후 사용자 식별·생성·연결 및 소셜 계정 동기화.
     *
     * @throws InvalidArgumentException provider_user_id(카카오 id)가 비어 있는 경우
     */
    public function loginWithKakao(SocialiteUser $kakaoUser): User
    {
        $payload = $this->buildKakaoUser($kakaoUser);

        return DB::transaction(function () use ($payload) {
            $existingSocial = SocialAccount::query()
                ->where('provider', self::PROVIDER_KAKAO)
                ->where('provider_user_id', $payload['provider_user_id'])
                ->first();

            if ($existingSocial !== null) {
                return $this->updateUserAccount($existingSocial, $payload);
            }

            try {
                return $this->getOrCreateUser($payload);
            } catch (QueryException $e) {
                if (! $this->isDuplicateSocialAccount($e)) {
                    throw $e;
                }

                $social = SocialAccount::query()
                    ->where('provider', self::PROVIDER_KAKAO)
                    ->where('provider_user_id', $payload['provider_user_id'])
                    ->firstOrFail();

                return $this->updateUserAccount($social, $payload);
            }
        });
    }

    /**
     * @return array{
     *     provider_user_id: string,
     *     display_name: string,
     *     has_explicit_display_name: bool,
     *     email: ?string,
     *     avatar_url: ?string,
     *     access_token: ?string,
     *     refresh_token: ?string,
     *     token_expires_at: ?\Illuminate\Support\Carbon,
     *     raw: array
     * }
     */
    private function buildKakaoUser(SocialiteUser $kakaoUser): array
    {
        $providerUserId = $kakaoUser->getId();
        if ($providerUserId === null || $providerUserId === '') {
            throw new InvalidArgumentException('Kakao provider_user_id is missing.');
        }

        $providerUserId = (string) $providerUserId;

        $nickname = $kakaoUser->getNickname();
        $name = $kakaoUser->getName();
        $hasExplicitDisplayName = (is_string($nickname) && $nickname !== '')
            || (is_string($name) && $name !== '');
        $displayName = null;
        if (is_string($nickname) && $nickname !== '') {
            $displayName = $nickname;
        } elseif (is_string($name) && $name !== '') {
            $displayName = $name;
        }
        if ($displayName === null) {
            $displayName = self::DEFAULT_KAKAO_DISPLAY_NAME;
        }

        $email = $kakaoUser->getEmail();
        if ($email === '') {
            $email = null;
        }

        $avatar = $kakaoUser->getAvatar();
        $avatarUrl = (is_string($avatar) && $avatar !== '') ? $avatar : null;

        $raw = $kakaoUser->getRaw();
        if (! is_array($raw)) {
            $raw = [];
        }

        $expiresAt = null;
        if (isset($kakaoUser->expiresIn) && $kakaoUser->expiresIn !== null && $kakaoUser->expiresIn !== '') {
            $expiresAt = now()->addSeconds((int) $kakaoUser->expiresIn);
        }

        return [
            'provider_user_id' => $providerUserId,
            'display_name' => $displayName,
            'has_explicit_display_name' => $hasExplicitDisplayName,
            'email' => $email,
            'avatar_url' => $avatarUrl,
            'access_token' => isset($kakaoUser->token) ? $kakaoUser->token : null,
            'refresh_token' => isset($kakaoUser->refreshToken) ? $kakaoUser->refreshToken : null,
            'token_expires_at' => $expiresAt,
            'raw' => $raw,
        ];
    }

    /**
     * DB에 저장할 email. 카카오가 이메일을 주지 않으면 NOT NULL 제약을 피하기 위해 고유 placeholder를 쓴다.
     * (RFC 2606 reserved `.invalid` — 실제 메일 발송 대상으로 쓰이지 않게 하기 위함.)
     */
    private function persistableEmail(?string $email, string $providerUserId): string
    {
        if (is_string($email) && $email !== '') {
            return $email;
        }

        return sprintf('kakao-%s@oauth.invalid', $providerUserId);
    }

    /**
     * 연결된 User 프로필·로그인 시각과 SocialAccount 토큰·raw를 갱신하고 User를 반환한다.
     */
    private function updateUserAccount(SocialAccount $social, array $payload): User
    {
        $user = $social->user;
        if ($user === null) {
            $user = User::query()->findOrFail($social->user_id);
        }

        if ($payload['has_explicit_display_name']) {
            $user->name = $payload['display_name'];
        }

        if ($payload['email'] !== null) {
            $user->email = $payload['email'];
        }

        if ($payload['avatar_url'] !== null) {
            $user->avatar_url = $payload['avatar_url'];
        }

        $user->last_login_at = now();
        $user->save();

        $social->fill([
            'access_token' => $payload['access_token'],
            'refresh_token' => $payload['refresh_token'],
            'token_expires_at' => $payload['token_expires_at'],
            'raw' => $payload['raw'],
        ]);
        $social->save();

        return $user->fresh();
    }

    private function getOrCreateUser(array $payload): User
    {
        $user = null;
        if ($payload['email'] !== null) {
            $user = User::query()->where('email', $payload['email'])->first();
        }

        if ($user === null) {
            $user = User::query()->create([
                'name' => $payload['display_name'],
                'email' => $this->persistableEmail($payload['email'], $payload['provider_user_id']),
                'password' => null,
                'avatar_url' => $payload['avatar_url'],
                'last_login_at' => now(),
            ]);
        }

        $social = SocialAccount::query()->updateOrCreate(
            [
                'provider' => self::PROVIDER_KAKAO,
                'provider_user_id' => $payload['provider_user_id'],
            ],
            [
                'user_id' => $user->id,
                'access_token' => $payload['access_token'],
                'refresh_token' => $payload['refresh_token'],
                'token_expires_at' => $payload['token_expires_at'],
                'raw' => $payload['raw'],
            ]
        );

        return $this->updateUserAccount($social, $payload);
    }

    private function isDuplicateSocialAccount(QueryException $e): bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'uniq_social_provider_user')
            || str_contains($message, 'social_accounts.provider')
            || str_contains($message, 'UNIQUE constraint failed');
    }
}
