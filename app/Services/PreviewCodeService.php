<?php

namespace App\Services;

use App\Services\TemplateService;
use App\Dto\TemplateDto;
use App\Dto\PartitionDto;
use App\Dto\NetworkDto;
use App\Dto\PackagesDto;
use Illuminate\Support\Facades\Log;

class PreviewCodeService
{
    public function __construct(
        private TemplateService $templateService
    ) {}


    public function preview(string $templateId, string $section = 'all'): string {

        $templateDto = $this->templateService->findById($templateId);
        $partitions = $templateDto->partitions;
        $sections = [ 'all', 'partition', 'network', 'packages'];
        if (!in_array($section, $sections, true)) {
            $section = 'all';
        }

        $keys = match ($section) {
            'all' => ['repoUrl', 'partition', 'network', 'packages'],
            'partition' => ['partition'],
            'network' => ['network'],
            'packages' => ['packages'],
        };

        $builders = [
            'repoUrl' => fn () => $this-> repoUrlBuilder(),
            'partition' => fn () => $this->partitionBuilder($partitions),
            'network' => fn () => $this-> networkBuilder($templateDto),
            'packages' => fn () => $this-> packagesBuilder($templateDto),
        ];

        $blocks = [];
        foreach ($keys as $key) {
            $block = $builders[$key]();
            if ($block === null) {
                continue;
            }

            $block = trim($block);

            if ($block === '') {
                continue;
            }
            
            $blocks[] = $block;
        }

        $previewCode = implode("\n\n", $blocks) . "\n";

        return $previewCode;
        
    }

    private function repoUrlBuilder(): string {
        return "url --url=__REPO_URL__";
    }

    private function partitionBuilder(array $partitions): string {
        $lines = [];
        $osPartitions = [];
        $dataPartitions = [];

        $dataPartitions = $this->getPartitionsForDisk($partitions, '__DATA_DISK__');
        $hasDataDisk = !empty($dataPartitions);

        // ignoredisk
        $diskList = '__OS_DISK__';
        if ($hasDataDisk) {
            $diskList .= ',__DATA_DISK__';
            $dataPartitions = $this->getPartitionsForDisk($partitions,'__DATA_DISK__');
        }
        $lines[] = "ignoredisk --only-use={$diskList}";
        $lines[] = 'clearpart --all --initlabel';
        $lines[] = 'bootloader --boot-drive=__OS_DISK__';
        $lines[] = '';

        // os disk 
        $osPartitions = $this->getPartitionsForDisk($partitions,'__OS_DISK__');

        $this->createPartitionPreview($lines, $osPartitions);
        if ($hasDataDisk) $this->createPartitionPreview($lines, $dataPartitions);
        
        return implode("\n", $lines);
    }

    private function networkBuilder(TemplateDto $templateDto): string {
        return ''; // TODO
    }

    private function packagesBuilder(TemplateDto $templateDto): string {
        return ''; // TODO
    }

    // helper functions

    private function getPartitionsForDisk(array $partitions, string $onDisk): array {
        return array_values(
            array_filter(
                $partitions, 
                fn($partition) => $partition->onDisk === $onDisk
            )
        );    
    }

    private function getStandardPartitions(array $partitions): array {
        return array_values(
            array_filter(
                $partitions,
                fn($partition) => $partition->vgName === null
            )
        );
    }

    private function getLVMPartitions(array $partitions): array {
        return array_values(
            array_filter(
                $partitions,
                fn($partition) => $partition->vgName !== null
            )
        );
    }

    private function getVgNames(array $partitions): array {
        $vgNames = [];

        foreach ($partitions as $partition) {
            if ($partition->vgName !== null && !in_array($partition->vgName, $vgNames, true)) {
                $vgNames[] = $partition->vgName;
            }
        }

        return $vgNames;
    }

    private function getLvsByVgName(array $partitions, string $vgname): array {
        return array_values(
            array_filter(
                $partitions,
                fn($partition) => $partition->vgName === $vgname
            )
        );
    }

    private function createPvName(string $vgName): string {
        $suffix = str_starts_with($vgName, 'vg-') ? substr($vgName, 3) : $vgName;
        return "pv.{$suffix}";
    }

    private function createPartitionPreview(array &$lines, array $partitions): void {
        $standardPartitions = $this->getStandardPartitions($partitions);
        $lvmPartitions = $this->getLVMPartitions($partitions);
        $vgNames = $this->getVgNames($lvmPartitions);

        if (!empty($standardPartitions)) {
            foreach ($standardPartitions as $partition) {
                $sizeOption = $partition->isGrow ? '--size=1024 --grow' : "--size={$partition->size}";
                
                if ($partition->mountPoint === '/boot/efi') {
                    $lines[] = "part {$partition->mountPoint} --fstype=\"efi\" --ondisk={$partition->onDisk} {$sizeOption} --fsoptions=\"umask=0077,shortname=winnt\"";
                } else {
                    $lines[] = "part {$partition->mountPoint} --fstype=\"{$partition->fileSystem}\" --ondisk={$partition->onDisk} {$sizeOption}";
                }
            }
        }

        foreach ($vgNames as $vgName) {
            $lvsByVgName = $this->getLvsByVgName($lvmPartitions, $vgName);
            if(!empty($lvsByVgName)) {
                $pvName = $this->createPvName($vgName);
                $lines[] = "part {$pvName} --fstype=\"lvmpv\" --ondisk={$lvsByVgName[0]->onDisk} --size=1024 --grow";
                $lines[] = "volgroup {$vgName} --pesize=4096 {$pvName}";

                foreach ($lvsByVgName as $lv) {
                    if (!$lv->isGrow) {
                        $lines[] = "logvol {$lv->mountPoint} --fstype=\"{$lv->fileSystem}\" --size={$lv->size} --name={$lv->lvName} --vgname={$vgName}";
                    }
                }

                foreach ($lvsByVgName as $lv) {
                    if ($lv->isGrow) {
                        $lines[] = "logvol {$lv->mountPoint} --fstype=\"{$lv->fileSystem}\" --size=1024 --grow --name={$lv->lvName} --vgname={$vgName}";
                    }
                }
            }
        } // foreach ($vgNames as $vgName)
    } // createPartitionPreview
}