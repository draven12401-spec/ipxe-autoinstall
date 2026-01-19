<?php

namespace App\Repositories;

use App\Dto\TemplateDto;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

/**
 * 템플릿 파일 저장소
 * 
 * JSON 파일 기반으로 템플릿을 저장/조회/삭제합니다.
 * 나중에 DB로 마이그레이션할 때 이 클래스만 수정하면 됩니다.
 */
class TemplateRepository
{
    private string $templatesDir;
    private string $sequenceFile;
    private string $partitionSequenceFile;

    public function __construct()
    {
        $this->templatesDir = config('templates.storage_directory');
        $this->sequenceFile = $this->templatesDir . '/.sequence';
        $this->partitionSequenceFile = $this->templatesDir . '/.partition_sequence';
    }

    /**
     * 템플릿 DTO를 JSON 파일로 저장
     * 
     * @param TemplateDto $dto
     * @return bool
     */
    public function save(TemplateDto $dto): bool
    {
        $filePath = $this->getFilePath($dto->name);
        
        $json = json_encode($dto->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if ($json === false) {
            Log::error('Failed to encode template to JSON: ' . $dto->name);
            return false;
        }
        
        $result = Storage::put($filePath, $json);
        
        if ($result) {
            // 파일 권한 설정
            $fullPath = Storage::path($filePath);
            @chmod($fullPath, 0777);
            
            // 파일 시스템 캐시 클리어 (타이밍 문제 해결)
            clearstatcache(true, $fullPath);
            
            // 파일이 실제로 존재하고 읽을 수 있는지 확인
            if (!file_exists($fullPath) || !is_readable($fullPath)) {
                Log::warning('TemplateRepository: File may not be fully written: ' . $fullPath);
                // 재시도 (최대 3회)
                $retries = 0;
                while ($retries < 3 && (!file_exists($fullPath) || !is_readable($fullPath))) {
                    usleep(100000); // 100ms 대기
                    clearstatcache(true, $fullPath);
                    $retries++;
                }
            }
        }
        
        return $result;
    }

    /**
     * 이름으로 템플릿 조회
     * 
     * @param string $name
     * @return array|null JSON 배열 또는 null
     */
    public function findByName(string $name): ?array
    {
        $filePath = $this->getFilePath($name);
        
        if (!Storage::exists($filePath)) {
            return null;
        }
        
        $content = Storage::get($filePath);
        $data = json_decode($content, true);
        
        if ($data === null) {
            Log::error('Failed to decode template JSON: ' . $name);
            return null;
        }
        
        return $data;
    }

    /**
     * 모든 템플릿 조회
     * 
     * @return array[] 템플릿 배열들의 배열
     */
    public function findAll(): array
    {
        $templates = [];
        
        $files = Storage::files($this->templatesDir);
        
        foreach ($files as $file) {
            // .json 파일만 처리 (.sequence 등 제외)
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'json') {
                continue;
            }
            
            $content = Storage::get($file);
            $template = json_decode($content, true);
            
            if ($template !== null) {
                $templates[] = $template;
            }
        }
        
        // 수정일 기준 내림차순 정렬 (최신 먼저)
        usort($templates, function($a, $b) {
            return strcmp($b['modifiedAt'] ?? '', $a['modifiedAt'] ?? '');
        });
        
        return $templates;
    }

    /**
     * 템플릿 삭제
     * 
     * @param string $name
     * @return bool
     */
    public function delete(string $name): bool
    {
        $filePath = $this->getFilePath($name);
        
        if (!Storage::exists($filePath)) {
            return false;
        }
        
        return Storage::delete($filePath);
    }

    /**
     * 템플릿 존재 여부 확인
     * 
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool
    {
        return Storage::exists($this->getFilePath($name));
    }

    /**
     * templateId로 템플릿 조회
     * 
     * @param string $templateId
     * @return array|null JSON 배열 또는 null (파일 이름 포함: '_fileName' 키)
     */
    public function findByTemplateId(string $templateId): ?array
    {
        $files = Storage::files($this->templatesDir);
        
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'json') {
                continue;
            }
            
            $content = Storage::get($file);
            $template = json_decode($content, true);
            
            if ($template !== null && ($template['templateId'] ?? null) === $templateId) {
                // 파일 이름 (확장자 제외)을 추가하여 반환
                $template['_fileName'] = pathinfo($file, PATHINFO_FILENAME);
                return $template;
            }
        }
        
        return null;
    }

    /**
     * 다음 템플릿 시퀀스 ID 생성 (1, 2, 3, ...)
     * 
     * @return int
     */
    public function getNextSequenceId(): int
    {
        $currentId = 0;
        
        if (Storage::exists($this->sequenceFile)) {
            $content = Storage::get($this->sequenceFile);
            $currentId = (int) trim($content);
        }
        
        $nextId = $currentId + 1;
        
        Storage::put($this->sequenceFile, (string) $nextId);
        
        return $nextId;
    }

    /**
     * 다음 파티션 시퀀스 ID 생성 (글로벌 unique, 1, 2, 3, ...)
     * 
     * @return int
     */
    public function getNextPartitionSequenceId(): int
    {
        $currentId = 0;
        
        if (Storage::exists($this->partitionSequenceFile)) {
            $content = Storage::get($this->partitionSequenceFile);
            $currentId = (int) trim($content);
        }
        
        $nextId = $currentId + 1;
        
        Storage::put($this->partitionSequenceFile, (string) $nextId);
        
        return $nextId;
    }

    /**
     * 파일 경로 생성
     * 
     * @param string $name
     * @return string
     */
    private function getFilePath(string $name): string
    {
        return $this->templatesDir . '/' . $name . '.json';
    }
}

