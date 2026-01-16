<?php

namespace App\Utils;

final class InputNormalizer
{
    /**
     * 배열에서 문자열 값을 nullable로 정규화
     * - 키가 없거나 null이면 null 반환
     * - 빈 문자열('')이면 null 반환
     * - 그 외에는 trim 후 반환
     */
    public static function strOrNull(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }
        $v = trim((string)$data[$key]);
        return $v === '' ? null : $v;
    }

    /**
     * 배열에서 문자열 값을 기본값과 함께 정규화
     * - 키가 없거나 null이면 기본값 반환
     * - 빈 문자열('')이면 기본값 반환
     * - 그 외에는 trim 후 반환
     */
    public static function strOrDefault(array $data, string $key, string $default): string
    {
        $v = self::strOrNull($data, $key);
        return $v ?? $default;
    }

    /**
     * 배열에서 정수 값을 기본값과 함께 정규화
     * - 키가 없거나 null이거나 빈 문자열이면 기본값 반환
     * - 음수는 0으로 변환
     */
    public static function intOrDefault(array $data, string $key, int $default): int
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return $default;
        }
        $n = (int)$data[$key];
        return $n < 0 ? 0 : $n;
    }

    /**
     * 배열에서 불리언 값을 기본값과 함께 정규화
     * 
     * - 입력이 true/false, "true"/"false", 1/0, "1"/"0" 등이어도 bool로 정규화
     * - 이상한 값(예: "yes", "no", "abc")이면 예외 발생 (조용히 false로 삼키지 않음)
     * 
     * @throws \InvalidArgumentException 유효하지 않은 불리언 값일 때
     */
    public static function boolOrDefault(array $data, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return $default;
        }
        $v = filter_var($data[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($v === null) {
            throw new \InvalidArgumentException($key . ' must be a boolean (true/false). Got: ' . (string)$data[$key]);
        }
        return $v;
    }
}

