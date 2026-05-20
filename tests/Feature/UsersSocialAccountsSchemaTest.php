<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersSocialAccountsSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function insertUser(array $overrides = []): int
    {
        $base = [
            'name' => 'OAuth User',
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'remember_token' => null,
            'avatar_url' => null,
            'last_login_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return (int) DB::table('users')->insertGetId(array_merge($base, $overrides));
    }

    private function insertSocialAccount(int $userId, array $overrides = []): void
    {
        $base = [
            'user_id' => $userId,
            'provider' => 'kakao',
            'provider_user_id' => 'provider-uid-1',
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'raw' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('social_accounts')->insert(array_merge($base, $overrides));
    }

    /** users: OAuth MVP 컬럼 존재 */
    public function test_users_table_has_expected_columns(): void
    {
        foreach ([
            'name',
            'email',
            'email_verified_at',
            'password',
            'remember_token',
            'avatar_url',
            'last_login_at',
        ] as $column) {
            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "Expected column users.{$column} to exist."
            );
        }
    }

    /** social_accounts: 테이블 및 컬럼 존재 */
    public function test_social_accounts_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('social_accounts'));

        foreach ([
            'user_id',
            'provider',
            'provider_user_id',
            'access_token',
            'refresh_token',
            'token_expires_at',
            'raw',
        ] as $column) {
            $this->assertTrue(
                Schema::hasColumn('social_accounts', $column),
                "Expected column social_accounts.{$column} to exist."
            );
        }
    }

    /** users: email NULL 인 행은 여러 건 허용 (MySQL/MariaDB unique+null 전제와 동일하게 SQLite에서도 검증) */
    public function test_users_allows_multiple_rows_with_null_email(): void
    {
        $id1 = $this->insertUser(['name' => 'A']);
        $id2 = $this->insertUser(['name' => 'B']);

        $this->assertDatabaseHas('users', ['id' => $id1, 'email' => null]);
        $this->assertDatabaseHas('users', ['id' => $id2, 'email' => null]);
    }

    /** users: 동일한 비-null email 중복 삽입 거부 */
    public function test_users_rejects_duplicate_non_null_email(): void
    {
        $this->insertUser(['email' => 'dup@example.com']);

        $this->expectException(QueryException::class);

        $this->insertUser(['email' => 'dup@example.com']);
    }

    /** social_accounts: 존재하지 않는 user_id 참조 시 FK 위반 */
    public function test_social_accounts_rejects_unknown_user_id(): void
    {
        $this->expectException(QueryException::class);

        $this->insertSocialAccount(999_999_999);
    }

    /** social_accounts: (provider, provider_user_id) 유니크 */
    public function test_social_accounts_rejects_duplicate_provider_and_provider_user_id(): void
    {
        $userId1 = $this->insertUser(['name' => 'U1']);
        $userId2 = $this->insertUser(['name' => 'U2']);

        $this->insertSocialAccount($userId1, [
            'provider' => 'kakao',
            'provider_user_id' => 'same-kakao-id',
        ]);

        $this->expectException(QueryException::class);

        $this->insertSocialAccount($userId2, [
            'provider' => 'kakao',
            'provider_user_id' => 'same-kakao-id',
        ]);
    }

    /** users 삭제 시 social_accounts cascade 삭제 */
    public function test_user_delete_cascades_social_accounts(): void
    {
        $userId = $this->insertUser();
        $this->insertSocialAccount($userId, [
            'provider' => 'kakao',
            'provider_user_id' => 'kakao-1',
        ]);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $userId,
            'provider' => 'kakao',
            'provider_user_id' => 'kakao-1',
        ]);

        DB::table('users')->where('id', $userId)->delete();

        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $userId,
        ]);
    }

    /** social_accounts: 토큰·raw 저장 후 조회 (텍스트/json 경로 스모크) */
    public function test_social_accounts_persists_tokens_and_raw_json(): void
    {
        $userId = $this->insertUser();
        $this->insertSocialAccount($userId, [
            'provider' => 'kakao',
            'provider_user_id' => 'kakao-json',
            'access_token' => 'at-secret',
            'refresh_token' => 'rt-secret',
            'token_expires_at' => now(),
            'raw' => json_encode(['sub' => 'kakao-json']),
        ]);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $userId,
            'provider' => 'kakao',
            'provider_user_id' => 'kakao-json',
            'access_token' => 'at-secret',
            'refresh_token' => 'rt-secret',
        ]);
    }
}
