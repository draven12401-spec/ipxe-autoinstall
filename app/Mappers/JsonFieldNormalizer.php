<?php

namespace App\Mappers;

use App\Dto\NetworkDto;
use App\Dto\PackagesDto;

/**
 * templates.packages_json / network_json ↔ PackagesDto / NetworkDto 정규화.
 * DB NULL·빈 배열은 DTO null로 통일, 저장 시 의미 없는 빈 배열은 NULL로 저장.
 */
final class JsonFieldNormalizer
{
    /** @param mixed $fromModel Eloquent array cast 결과 (null|array) */
    public static function toPackagesDto(mixed $fromModel): ?PackagesDto
    {
        if ($fromModel === null) {
            return null;
        }
        if (! is_array($fromModel)) {
            return null;
        }
        if ($fromModel === []) {
            return null;
        }

        return PackagesDto::fromArray($fromModel);
    }

    /** @param mixed $fromModel Eloquent array cast 결과 (null|array) */
    public static function toNetworkDto(mixed $fromModel): ?NetworkDto
    {
        if ($fromModel === null) {
            return null;
        }
        if (! is_array($fromModel)) {
            return null;
        }
        if ($fromModel === []) {
            return null;
        }

        return NetworkDto::fromArray($fromModel);
    }

    public static function packagesToDbJson(?PackagesDto $dto): ?array
    {
        if ($dto === null) {
            return null;
        }
        $arr = $dto->toArray();
        if ($arr === []) {
            return null;
        }

        return $arr;
    }

    public static function networkToDbJson(?NetworkDto $dto): ?array
    {
        if ($dto === null) {
            return null;
        }
        $arr = $dto->toArray();
        if ($arr === []) {
            return null;
        }

        return $arr;
    }
}
