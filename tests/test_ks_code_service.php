<?php
/**
 * DeployKickstartCodeBuilderService 테스트 스크립트
 * 
 * 실행: php tests/test_ks_code_service.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Laravel 애플리케이션 부트스트랩
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Dto\PartitionDto;
use App\Services\DeployKickstartCodeBuilderService;

echo "=== DeployKickstartCodeBuilderService 테스트 ===\n\n";

// 테스트 케이스 1: OS 디스크만 (Standard + LVM 혼합)
echo "[ 테스트 1: OS 디스크만 (Standard + LVM) ]\n";
echo str_repeat("-", 50) . "\n";

$partitions1 = [
    // OS 디스크 - Standard 파티션
    new PartitionDto(
        partitionId: 'p1',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot/efi',
        size: 1024,
        isGrow: false,
        fileSystem: 'efi'
    ),
    new PartitionDto(
        partitionId: 'p2',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot',
        size: 1024,
        isGrow: false,
        fileSystem: 'xfs'
    ),
    // OS 디스크 - LVM 파티션 (vg-os)
    new PartitionDto(
        partitionId: 'p3',
        onDisk: '__OS_DISK__',
        mountPoint: 'swap',
        size: 4096,
        isGrow: false,
        fileSystem: 'swap',
        vgName: 'vg-os',
        lvName: 'swap'
    ),
    new PartitionDto(
        partitionId: 'p4',
        onDisk: '__OS_DISK__',
        mountPoint: '/',
        size: 0,
        isGrow: true,
        fileSystem: 'xfs',
        vgName: 'vg-os',
        lvName: 'root'
    ),
];

$service = new DeployKickstartCodeBuilderService();
$result1 = $service->createKickstartCode($partitions1);

echo $result1 . "\n";
echo "\n";

// 테스트 케이스 2: OS + Data 디스크 (LVM)
echo "[ 테스트 2: OS + Data 디스크 (LVM) ]\n";
echo str_repeat("-", 50) . "\n";

$partitions2 = [
    // OS 디스크 - Standard 파티션
    new PartitionDto(
        partitionId: 'p1',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot/efi',
        size: 1024,
        isGrow: false,
        fileSystem: 'efi'
    ),
    new PartitionDto(
        partitionId: 'p2',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot',
        size: 1024,
        isGrow: false,
        fileSystem: 'xfs'
    ),
    // OS 디스크 - LVM (vg-os)
    new PartitionDto(
        partitionId: 'p3',
        onDisk: '__OS_DISK__',
        mountPoint: 'swap',
        size: 4096,
        isGrow: false,
        fileSystem: 'swap',
        vgName: 'vg-os',
        lvName: 'swap'
    ),
    new PartitionDto(
        partitionId: 'p4',
        onDisk: '__OS_DISK__',
        mountPoint: '/',
        size: 0,
        isGrow: true,
        fileSystem: 'xfs',
        vgName: 'vg-os',
        lvName: 'root'
    ),
    // Data 디스크 - LVM (vg-data)
    new PartitionDto(
        partitionId: 'p5',
        onDisk: '__DATA_DISK__',
        mountPoint: '/data',
        size: 0,
        isGrow: true,
        fileSystem: 'xfs',
        vgName: 'vg-data',
        lvName: 'data'
    ),
];

$result2 = $service->createKickstartCode($partitions2);

echo $result2 . "\n";
echo "\n";

// 테스트 케이스 3: Standard 파티션만 (LVM 없음)
echo "[ 테스트 3: Standard 파티션만 (LVM 없음) ]\n";
echo str_repeat("-", 50) . "\n";

$partitions3 = [
    new PartitionDto(
        partitionId: 'p1',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot/efi',
        size: 1024,
        isGrow: false,
        fileSystem: 'efi'
    ),
    new PartitionDto(
        partitionId: 'p2',
        onDisk: '__OS_DISK__',
        mountPoint: '/boot',
        size: 1024,
        isGrow: false,
        fileSystem: 'xfs'
    ),
    new PartitionDto(
        partitionId: 'p3',
        onDisk: '__OS_DISK__',
        mountPoint: 'swap',
        size: 4096,
        isGrow: false,
        fileSystem: 'swap'
    ),
    new PartitionDto(
        partitionId: 'p4',
        onDisk: '__OS_DISK__',
        mountPoint: '/',
        size: 0,
        isGrow: true,
        fileSystem: 'xfs'
    ),
    // Data 디스크 - Standard
    new PartitionDto(
        partitionId: 'p5',
        onDisk: '__DATA_DISK__',
        mountPoint: '/data',
        size: 0,
        isGrow: true,
        fileSystem: 'xfs'
    ),
];

$result3 = $service->createKickstartCode($partitions3);

echo $result3 . "\n";
echo "\n";

// 유효성 검증 테스트
echo "[ 테스트 4: 유효성 검증 ]\n";
echo str_repeat("-", 50) . "\n";

$validation1 = $service->validatePartitions($partitions1);
echo "테스트 1 유효성: " . ($validation1['valid'] ? '✅ 통과' : '❌ 실패') . "\n";
if (!$validation1['valid']) {
    foreach ($validation1['errors'] as $error) {
        echo "  - {$error}\n";
    }
}

$validation2 = $service->validatePartitions($partitions2);
echo "테스트 2 유효성: " . ($validation2['valid'] ? '✅ 통과' : '❌ 실패') . "\n";

$validation3 = $service->validatePartitions($partitions3);
echo "테스트 3 유효성: " . ($validation3['valid'] ? '✅ 통과' : '❌ 실패') . "\n";

echo "\n=== 테스트 완료 ===\n";

