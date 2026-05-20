<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Laravel\Socialite\Two\User as SocialiteUser;
use ReflectionMethod;
use Tests\TestCase;

/**
 * AuthService 내부 로직(buildKakaoUser, updateUserAccount, getOrCreateUser, isDuplicateSocialAccount)의 동작 검증.
 * private 메서드는 Reflection 또는 공개 진입점 loginWithKakao()로 커버한다.
 */
class AuthServiceFunctionalTest extends TestCase
{
    use RefreshDatabase;

    private function authService(): AuthService
    {
        return app(AuthService::class);
    }

    private function socialiteUser(array $map = [], ?array $raw = null, array $tokens = []): SocialiteUser
    {
        $u = new SocialiteUser();
        $base = array_merge([
            'id' => 'kakao-uid-1',
            'nickname' => 'Nick',
            'name' => 'FullName',
            'email' => 'user@example.com',
            'avatar' => 'https://cdn.example/a.png',
        ], $map);
        $u->map($base);
        $u->setRaw($raw ?? ['id' => $base['id']]);

        $u->token = $tokens['token'] ?? 'access-token';
        $u->refreshToken = $tokens['refresh'] ?? 'refresh-token';
        if (array_key_exists('expires_in', $tokens)) {
            $u->expiresIn = $tokens['expires_in'];
        } else {
            $u->expiresIn = 3600;
        }

        return $u;
    }

    private function invokePrivate(string $method, mixed ...$args): mixed
    {
        $ref = new ReflectionMethod(AuthService::class, $method);
        $ref->setAccessible(true);

        return $ref->invoke($this->authService(), ...$args);
    }

    public function test_login_with_kakao_throws_when_provider_user_id_missing(): void
    {
        $u = new SocialiteUser();
        $u->map([
            'id' => null,
            'nickname' => 'X',
            'name' => 'X',
            'email' => null,
            'avatar' => null,
        ]);
        $u->setRaw([]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('provider_user_id');

        $this->authService()->loginWithKakao($u);
    }

    public function test_build_kakao_user_casts_numeric_id_to_string(): void
    {
        $u = $this->socialiteUser(['id' => 1234567890]);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertSame('1234567890', $payload['provider_user_id']);
    }

    public function test_build_kakao_user_normalizes_empty_string_email_to_null(): void
    {
        $u = $this->socialiteUser(['email' => '']);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertNull($payload['email']);
    }

    public function test_build_kakao_user_prefers_nickname_over_name_for_display(): void
    {
        $u = $this->socialiteUser([
            'nickname' => 'PreferredNick',
            'name' => 'LegalName',
        ]);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertTrue($payload['has_explicit_display_name']);
        $this->assertSame('PreferredNick', $payload['display_name']);
    }

    public function test_build_kakao_user_uses_name_when_nickname_empty(): void
    {
        $u = $this->socialiteUser([
            'nickname' => '',
            'name' => 'OnlyName',
        ]);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertTrue($payload['has_explicit_display_name']);
        $this->assertSame('OnlyName', $payload['display_name']);
    }

    public function test_build_kakao_user_default_display_name_when_no_nickname_or_name(): void
    {
        $u = $this->socialiteUser([
            'nickname' => '',
            'name' => '',
            'email' => null,
        ]);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertFalse($payload['has_explicit_display_name']);
        $this->assertSame('Kakao User', $payload['display_name']);
    }

    public function test_build_kakao_user_empty_avatar_becomes_null_in_payload(): void
    {
        $u = $this->socialiteUser(['avatar' => '']);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertNull($payload['avatar_url']);
    }

    public function test_build_kakao_user_non_array_raw_becomes_empty_array(): void
    {
        $u = $this->socialiteUser();
        $u->user = null;

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertSame([], $payload['raw']);
    }

    public function test_build_kakao_user_token_expires_at_null_when_expires_in_absent(): void
    {
        $u = $this->socialiteUser();
        unset($u->expiresIn);

        $payload = $this->invokePrivate('buildKakaoUser', $u);

        $this->assertNull($payload['token_expires_at']);
    }

    public function test_login_with_kakao_sets_token_expires_at_from_expires_in(): void
    {
        $before = now()->getTimestamp();
        $u = $this->socialiteUser(['id' => 'expiry-test'], ['x' => 1], ['expires_in' => 120]);

        $this->authService()->loginWithKakao($u);

        $social = SocialAccount::query()->where('provider_user_id', 'expiry-test')->first();
        $this->assertNotNull($social->token_expires_at);
        $expectedMin = $before + 120 - 2;
        $expectedMax = now()->getTimestamp() + 120 + 2;
        $ts = $social->token_expires_at->getTimestamp();
        $this->assertGreaterThanOrEqual($expectedMin, $ts);
        $this->assertLessThanOrEqual($expectedMax, $ts);
    }

    public function test_update_user_account_path_updates_user_and_social_when_social_already_exists(): void
    {
        $user = User::query()->create([
            'name' => 'Before',
            'email' => 'before@example.com',
            'password' => null,
            'avatar_url' => 'https://old.example/p.png',
            'last_login_at' => null,
        ]);

        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_user_id' => 'existing-kakao',
            'access_token' => 'old-at',
            'refresh_token' => 'old-rt',
            'token_expires_at' => null,
            'raw' => ['v' => 1],
        ]);

        $u = $this->socialiteUser([
            'id' => 'existing-kakao',
            'nickname' => 'AfterNick',
            'email' => 'after@example.com',
            'avatar' => 'https://new.example/q.png',
        ], ['v' => 2], ['token' => 'new-at', 'refresh' => 'new-rt']);

        $returned = $this->authService()->loginWithKakao($u);

        $this->assertTrue($user->is($returned));
        $fresh = $returned->fresh();
        $this->assertSame('AfterNick', $fresh->name);
        $this->assertSame('after@example.com', $fresh->email);
        $this->assertSame('https://new.example/q.png', $fresh->avatar_url);
        $this->assertNotNull($fresh->last_login_at);

        $social = SocialAccount::query()->where('provider_user_id', 'existing-kakao')->first();
        $this->assertSame(['v' => 2], $social->raw);
    }

    public function test_update_user_account_does_not_overwrite_name_when_kakao_has_no_explicit_display_name(): void
    {
        $user = User::query()->create([
            'name' => 'KeepThisName',
            'email' => null,
            'password' => null,
            'avatar_url' => null,
            'last_login_at' => null,
        ]);

        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_user_id' => 'no-nick-kakao',
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'raw' => [],
        ]);

        $u = $this->socialiteUser([
            'id' => 'no-nick-kakao',
            'nickname' => '',
            'name' => '',
            'email' => null,
        ], ['id' => 'no-nick-kakao']);

        $this->authService()->loginWithKakao($u);

        $this->assertSame('KeepThisName', $user->fresh()->name);
    }

    public function test_update_user_account_preserves_avatar_when_kakao_avatar_url_missing(): void
    {
        $user = User::query()->create([
            'name' => 'U',
            'email' => null,
            'password' => null,
            'avatar_url' => 'https://keep.example/face.png',
            'last_login_at' => null,
        ]);

        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_user_id' => 'no-avatar-kakao',
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'raw' => [],
        ]);

        $u = $this->socialiteUser([
            'id' => 'no-avatar-kakao',
            'avatar' => '',
        ]);

        $this->authService()->loginWithKakao($u);

        $this->assertSame('https://keep.example/face.png', $user->fresh()->avatar_url);
    }

    public function test_get_or_create_user_links_existing_user_by_email(): void
    {
        $existing = User::query()->create([
            'name' => 'Existing',
            'email' => 'match@example.com',
            'password' => null,
            'avatar_url' => null,
            'last_login_at' => null,
        ]);

        $u = $this->socialiteUser([
            'id' => 'link-by-email-1',
            'email' => 'match@example.com',
            'nickname' => 'FromKakao',
        ]);

        $returned = $this->authService()->loginWithKakao($u);

        $this->assertTrue($existing->is($returned));
        $this->assertSame('FromKakao', $returned->fresh()->name);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $existing->id,
            'provider' => 'kakao',
            'provider_user_id' => 'link-by-email-1',
        ]);
    }

    public function test_get_or_create_user_creates_new_user_when_no_email_match_and_no_social(): void
    {
        $u = $this->socialiteUser([
            'id' => 'brand-new-kakao',
            'email' => null,
        ]);

        $returned = $this->authService()->loginWithKakao($u);

        $this->assertSame('Nick', $returned->name);
        $this->assertSame('kakao-brand-new-kakao@oauth.invalid', $returned->email);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $returned->id,
            'provider' => 'kakao',
            'provider_user_id' => 'brand-new-kakao',
        ]);
    }

    public function test_is_duplicate_social_account_detects_constraint_name_in_message(): void
    {
        $previous = new \Exception('SQL error: ... uniq_social_provider_user ...');
        $e = new QueryException('insert into social_accounts', [], $previous);

        $this->assertTrue($this->invokePrivate('isDuplicateSocialAccount', $e));
    }

    public function test_is_duplicate_social_account_detects_sqlite_unique_failed_message(): void
    {
        $previous = new \Exception('UNIQUE constraint failed: social_accounts.provider');
        $e = new QueryException('insert into social_accounts', [], $previous);

        $this->assertTrue($this->invokePrivate('isDuplicateSocialAccount', $e));
    }

    public function test_is_duplicate_social_account_returns_false_for_unrelated_error(): void
    {
        $previous = new \Exception('no such column: foo');
        $e = new QueryException('select foo', [], $previous);

        $this->assertFalse($this->invokePrivate('isDuplicateSocialAccount', $e));
    }
}
