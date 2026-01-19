<?php

namespace App\Services;

use App\Dto\DiskDto;
use App\Exceptions\TemplateStorageException;
use Illuminate\Support\Facades\Log;

/**
 * 디스크 파싱 서비스
 * 
 * Plain text 입력(CMDLINE, LSBLK, BY-ID 섹션)을 파싱하여
 * 템플릿 이름과 DiskDto 배열을 추출합니다.
 */
class DiskParserService
{
    /**
     * Raw input에서 템플릿 이름, 디스크 목록, repository URL 파싱
     * 
     * @param string $rawInput Plain text 입력
     * @return array ['templateName' => string, 'disks' => DiskDto[], 'repositoryUrl' => string|null]
     * @throws TemplateStorageException
     */
    public function parse(string $rawInput): array
    {
        // 섹션별로 분리
        $sections = $this->parseSections($rawInput);
        
        Log::debug('DiskParserService: Sections found: ' . implode(', ', array_keys($sections)));
        
        // 템플릿 이름 추출
        $templateName = $this->parseCmdlineSection($sections['CMDLINE'] ?? []);
        
        if (empty($templateName)) {
            throw new TemplateStorageException(
                'Template name not found in cmdline. Please check inst.ks.template parameter.'
            );
        }
        
        // Repository URL 추출
        $repositoryUrl = $this->parseRepositoryUrl($sections['CMDLINE'] ?? []);
        if ($repositoryUrl !== null) {
            Log::debug('DiskParserService: Repository URL found: ' . $repositoryUrl);
        }
        
        // LSBLK 파싱
        $lsblkData = $this->parseLsblkSection($sections['LSBLK'] ?? []);
        Log::debug('DiskParserService: LSBLK parsed: ' . json_encode($lsblkData));
        
        // BY-ID 파싱
        $byidData = $this->parseByidSection($sections['BY-ID'] ?? []);
        Log::debug('DiskParserService: BY-ID parsed: ' . json_encode($byidData));
        
        // 디스크 정보 결합하여 DiskDto 배열 생성
        $disks = $this->combineToDisks($lsblkData, $byidData);
        Log::debug('DiskParserService: Disks combined: ' . count($disks) . ' disks');
        
        return [
            'templateName' => $templateName,
            'disks' => $disks,
            'repositoryUrl' => $repositoryUrl,
        ];
    }

    /**
     * 섹션별로 데이터 분리
     * 
     * @param string $rawInput
     * @return array ['CMDLINE' => array, 'LSBLK' => array, 'BY-ID' => array]
     */
    private function parseSections(string $rawInput): array
    {
        $sections = [];
        $currentSection = null;
        
        foreach (explode("\n", $rawInput) as $line) {
            $line = trim($line);
            
            // Section Header (하이픈 포함 가능: BY-ID)
            if (preg_match('/^===([\w-]+)===$/', $line, $matches)) {
                $currentSection = $matches[1];
                $sections[$currentSection] = [];
                continue;
            }
            
            // Skip Empty Line 
            if (empty($line)) {
                continue;
            }
            
            // 현재 섹션에 라인 추가
            if ($currentSection) {
                $sections[$currentSection][] = $line;
            }
        }
        
        return $sections;
    }

    /**
     * CMDLINE 섹션에서 템플릿 이름 추출
     * 
     * @param array $lines
     * @return string|null
     */
    private function parseCmdlineSection(array $lines): ?string
    {
        $cmdline = implode(' ', $lines);
        
        Log::debug('DiskParserService: CMDLINE: [' . $cmdline . ']');
        
        // inst.ks.template=xxx 패턴 찾기
        if (preg_match('/inst\.ks\.template=([^\s]+)/', $cmdline, $matches)) {
            Log::debug('DiskParserService: Template name found: ' . $matches[1]);
            return $matches[1];
        }
        
        Log::debug('DiskParserService: Template name NOT found');
        return null;
    }

    /**
     * CMDLINE 섹션에서 repository URL 추출
     * 
     * @param array $lines
     * @return string|null
     */
    private function parseRepositoryUrl(array $lines): ?string
    {
        $cmdline = implode(' ', $lines);
        
        // inst.repo=xxx 패턴 찾기
        if (preg_match('/inst\.repo=([^\s]+)/', $cmdline, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * LSBLK 섹션 파싱
     * 
     * @param array $lines
     * @return array ['kernelName' => ['sizeByte' => int, 'hctl' => string], ...]
     */
    private function parseLsblkSection(array $lines): array
    {
        $lsblkData = [];
        
        foreach ($lines as $line) {
            // 헤더 라인 제외
            if (preg_match('/^NAME\s+SIZE/', $line)) {
                continue;
            }
            
            // NAME SIZE HCTL 형식 파싱
            // 예: "sda 34359738368 0:0:0:0"
            // 또는: "loop0 889905152" (HCTL 없을 수 있음)
            if (preg_match('/^(\w+)\s+(\d+)(?:\s+([\d:]+))?$/', $line, $matches)) {
                $kernelName = $matches[1];
                $sizeByte = (int) $matches[2];
                $hctl = $matches[3] ?? '';
                
                $lsblkData[$kernelName] = [
                    'sizeByte' => $sizeByte,
                    'hctl' => $hctl,
                ];
            }
        }
        
        return $lsblkData;
    }

    /**
     * BY-ID 섹션 파싱
     * 
     * @param array $lines
     * @return array ['kernelName' => ['byIdNames' => array], ...]
     */
    private function parseByidSection(array $lines): array
    {
        $byidData = [];
        
        foreach ($lines as $line) {
            // "total 0" 라인 제외
            if (preg_match('/^total\s+\d+$/', $line)) {
                continue;
            }
            
            // 디렉토리 엔트리 제외
            if (preg_match('/^d/', $line)) {
                continue;
            }
            
            // 파티션 제외 (-part 포함 라인 스킵)
            if (strpos($line, '-part') !== false) {
                continue;
            }
            
            // 심볼릭 링크만 처리 (-> 포함)
            if (strpos($line, '->') === false) {
                continue;
            }
            
            // "scsi-xxx -> ../../sda" 형식 파싱
            // ls -al 형식: permissions links owner group size date time name -> target
            if (preg_match('/\s+([^\s]+)\s+->\s+\.\.\/\.\.\/(\w+)$/', $line, $matches)) {
                $byIdName = $matches[1];
                $targetDevice = $matches[2];
                
                // 파티션 제외 (sda1, sda2 등)
                if (preg_match('/\d+$/', $targetDevice)) {
                    continue;
                }
                
                if (!isset($byidData[$targetDevice])) {
                    $byidData[$targetDevice] = ['byIdNames' => []];
                }
                
                $byidData[$targetDevice]['byIdNames'][] = $byIdName;
            }
        }
        
        return $byidData;
    }

    /**
     * LSBLK와 BY-ID 데이터를 결합하여 DiskDto 배열 생성
     * 
     * @param array $lsblkData
     * @param array $byidData
     * @return DiskDto[]
     */
    private function combineToDisks(array $lsblkData, array $byidData): array
    {
        $disks = [];
        
        foreach ($lsblkData as $kernelName => $lsblkInfo) {
            // 파티션 필터링 (sda1, sda2 등 숫자로 끝나는 디바이스 제외)
            if (preg_match('/\d+$/', $kernelName)) {
                continue;
            }
            
            $byIdNames = $byidData[$kernelName]['byIdNames'] ?? [];
            
            $disk = new DiskDto(
                kernelName: $kernelName,
                sizeByte: $lsblkInfo['sizeByte'],
                hctl: $lsblkInfo['hctl'] ?: null,
                byIdNames: $byIdNames,
            );
            
            $disks[] = $disk;
        }
        
        return $disks;
    }
}

