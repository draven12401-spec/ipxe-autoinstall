<?php

namespace Tests\Unit\Mappers;

use App\Dto\NetworkDto;
use App\Dto\PackagesDto;
use App\Mappers\JsonFieldNormalizer;
use PHPUnit\Framework\TestCase;

class JsonFieldNormalizerTest extends TestCase
{
    public function test_toPackagesDto_null_and_empty_array_return_null(): void
    {
        $this->assertNull(JsonFieldNormalizer::toPackagesDto(null));
        $this->assertNull(JsonFieldNormalizer::toPackagesDto([]));
    }

    public function test_toNetworkDto_null_and_empty_array_return_null(): void
    {
        $this->assertNull(JsonFieldNormalizer::toNetworkDto(null));
        $this->assertNull(JsonFieldNormalizer::toNetworkDto([]));
    }

    public function test_toPackagesDto_non_empty_array_returns_dto(): void
    {
        $dto = JsonFieldNormalizer::toPackagesDto(['any' => 1]);
        $this->assertInstanceOf(PackagesDto::class, $dto);
    }

    public function test_toNetworkDto_non_empty_array_returns_dto(): void
    {
        $dto = JsonFieldNormalizer::toNetworkDto(['iface' => 'eth0']);
        $this->assertInstanceOf(NetworkDto::class, $dto);
    }

    public function test_packagesToDbJson_null_returns_null(): void
    {
        $this->assertNull(JsonFieldNormalizer::packagesToDbJson(null));
    }

    public function test_networkToDbJson_null_returns_null(): void
    {
        $this->assertNull(JsonFieldNormalizer::networkToDbJson(null));
    }
}
