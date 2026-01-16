<?php

namespace App\Http\Controllers;

use App\Exceptions\TemplateAlreadyExistsException;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class TemplateController extends Controller
{

    /**
     *  Helper Methods
     **/


    /**
     * 템플릿 저장 디렉토리 경로
     * config/templates.php에서 설정값을 가져옵니다.
     */
    private function getTemplatesDir(): string
    {
        return config('templates.storage_directory');
    }


     /**
     *  Controller Logic
     **/

    /**
     * 템플릿 목록 조회
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handlerGet(Request $request): JsonResponse
    {
            $templates = $this->getAllTemplates();
            return response()->json($templates, 200);
    }

    /**
     * POST
     * /templates : Template 생성 or 수정 
     * /templates/render : initrd 환경 클라이언트에게 지정된 경로로 완성한 Template을 응답.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handlerPost(Request $request): JsonResponse
    {
            $action = $request->query('action');

        if ($action === 'render') {
            return $this->handlerRender($request);
            } 

            return $this->handlerSaveTemplate($request);
    }


    /**
     * 템플릿 렌더링 (plain text 디스크 정보 받아서 처리)
     * 
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function handlerRender(Request $request)
    {
        $rawInput = $request->getContent();

        if (empty($rawInput)) {
            return response("Error: Empty request body\n", 400)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        // 디버깅: 실제 받은 raw 데이터 확인
        Log::debug('Raw input length: ' . strlen($rawInput));
        Log::debug('Raw input first 500 chars: ' . substr($rawInput, 0, 500));
        
        // TODO 1. Valid Disk Filtering
        $filteredDisks = $this->filterValidDisks($rawInput);
        
        // TODO 2. Plain/text -> JSON
        $parsedData = $this->convertToJsonFormat($rawInput, $filteredDisks);

        // TODO 3. Select OS and Data Disk
        $diskAssignment = $this->determineOsAndDataDisk($parsedData['disks']);

        // TODO 4. Replace Placeholders(__OS_DISK__, __DATA_DISK__) in Template to values (from TODO 3.)
        $kickstartCode = $this->renderTemplate(
            $parsedData['template'],
            $diskAssignment['osDisk'],
            $diskAssignment['dataDisk']
        );

        // TODO 5. 

        // Kickstart 코드 반환
        return response($kickstartCode, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    
    /**
     * DELETE
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handlerDelete(Request $request): JsonResponse
    {
        $name = $request->query('name');
        
        if (empty($name)) {
            return response()->json([
                'success' => false,
                'error' => 'Template name is required'
            ], 400);
        }
        
        $this->deleteTemplate($name);
        
        return response()->json([
            'success' => true,
            'message' => 'Template deleted: ' . $name
        ], 200);
    }


    /**
     *  Business Logic
     **/



    /**
     * 템플릿 생성 (별도 엔드포인트)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handlerCreate(Request $request): JsonResponse
    {
        // handlerSaveTemplate과 동일한 로직 사용
        // 단, 생성 전에 중복 체크를 명시적으로 수행
        return $this->handlerSaveTemplate($request);
    }


    /**
     * 템플릿 저장 (생성 또는 수정)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    private function handlerSaveTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|in:db,web,app',
            'volumeGroups' => 'nullable|array',
            'osPartitions' => 'nullable|array',
            'dataEnabled' => 'nullable|boolean',
            'dataPartitions' => 'nullable|array',
            'kickstartCode' => 'nullable|string',
            'createdAt' => 'nullable|string',
            'modifiedAt' => 'nullable|string',
        ]);
        
        $result = $this->saveTemplate($validated);
        
        return response()->json([
            'success' => true,
            'message' => $result['isNew'] ? 'Template created' : 'Template updated',
            'template' => $result['template']
        ], 200);
    }


    /**
     * 템플릿 저장 로직 (생성 또는 수정)
     * 
     * @param array $data
     * @return array ['isNew' => bool, 'template' => array]
     * @throws TemplateStorageException
     */
    private function saveTemplate(array $data): array
    {
        $name = $data['name'];
        $templatesDir = $this->getTemplatesDir();
        $filePath = $templatesDir . '/' . $name . '.json';
        
        try {
            // 기존 파일 존재 여부 확인 (생성 vs 수정 구분)
            $isNew = !Storage::exists($filePath);
            
            // Timestamp 
            $now = date('Y-m-d H:i');
            if ($isNew) {
                $data['createdAt'] = $now;
            }
            $data['modifiedAt'] = $now;
            
            // JSON으로 변환하여 파일 저장
            // JSON_PRETTY_PRINT = 보기 좋게 들여쓰기
            // JSON_UNESCAPED_UNICODE = 한글 그대로 저장 (이스케이프 안함)
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            if ($json === false) {
                throw new TemplateStorageException('Failed to encode template data to JSON');
            }
            
            // 파일 쓰기
            $result = Storage::put($filePath, $json);
            
            if (!$result) {
                throw new TemplateStorageException('Failed to save template file');
            }

            // rwxwxrwx 
            $fullPath = Storage::path($filePath);
            chmod($fullPath, 0777);
            
            return [
                'isNew' => $isNew,
                'template' => $data
            ];
        } catch (TemplateStorageException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to save template: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to save template: ' . $e->getMessage());
        }
    }


    /**
     * TODO1. Valid Disk Filtering
     * 
     * Plain text에서 유효한 디스크만 필터링 (가상 디바이스, USB, 파티션 제외)
     * 
     * @param string $rawInput Plain text 입력 (===CMDLINE===, ===LSBLK===, ===BY-ID=== 섹션 포함)
     * @return array 필터링된 디스크 배열
     * @throws TemplateStorageException
     */
    private function filterValidDisks(string $rawInput): array
    {
        try {
            // 섹션별로 분리
            $sections = $this->parseSections($rawInput);
            
            // 디버깅: 섹션 확인
            Log::debug('Sections found: ' . implode(', ', array_keys($sections)));
            
            // LSBLK 파싱
            $lsblkData = $this->parseLsblkSection($sections['LSBLK'] ?? []);
            Log::debug('LSBLK parsed: ' . json_encode($lsblkData));
            
            // BY-ID 파싱
            $byidData = $this->parseByidSection($sections['BY-ID'] ?? []);
            Log::debug('BY-ID parsed: ' . json_encode($byidData));
            
            // 디스크 정보 결합 및 필터링 (가상 디바이스, USB, 파티션 제외)
            $disks = $this->combineAndFilterDisks($lsblkData, $byidData);
            Log::debug('Disks after filtering: ' . json_encode($disks));
            
            return $disks;
        } catch (\Exception $e) {
            Log::error('Failed to filter valid disks: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to filter disk information: ' . $e->getMessage());
        }
    }

    /**
     * TODO2. Plain/text -> JSON
     * 
     * 필터링된 디스크와 템플릿 이름을 JSON 형식으로 변환
     * 
     * @param string $rawInput Plain text 입력 (템플릿 이름 추출용)
     * @param array $filteredDisks 필터링된 디스크 배열
     * @return array ['template' => string, 'disks' => array]
     * @throws TemplateStorageException
     */
    private function convertToJsonFormat(string $rawInput, array $filteredDisks): array
    {
        try {
            // 섹션별로 분리
            $sections = $this->parseSections($rawInput);
            
            // 디버깅: 섹션 확인
            if (isset($sections['CMDLINE'])) {
                Log::debug('CMDLINE lines: ' . count($sections['CMDLINE']));
                Log::debug('CMDLINE content: ' . json_encode($sections['CMDLINE']));
            } else {
                Log::error('CMDLINE section not found! Available sections: ' . implode(', ', array_keys($sections)));
            }
            
            // /proc/cmdline -> template name 추출
            $templateName = $this->parseCmdlineSection($sections['CMDLINE'] ?? []);
            
            if (empty($templateName)) {
                $cmdlineContent = isset($sections['CMDLINE']) ? implode(' ', $sections['CMDLINE']) : '(empty)';
                Log::error('Template name not found. CMDLINE content: [' . $cmdlineContent . ']');
                throw new TemplateStorageException('Template name not found in cmdline. Please check inst.ks.template parameter.');
            }
            
            return [
                'template' => $templateName,
                'disks' => $filteredDisks
            ];
        } catch (TemplateStorageException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to convert to JSON format: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to convert disk information to JSON: ' . $e->getMessage());
        }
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
        
        // 디버깅
        Log::debug('parseCmdlineSection - cmdline: [' . $cmdline . ']');
        Log::debug('parseCmdlineSection - lines count: ' . count($lines));
        
        // inst.ks.template=xxx 패턴 찾기
        if (preg_match('/inst\.ks\.template=([^\s]+)/', $cmdline, $matches)) {
            Log::debug('Template name found: ' . $matches[1]);
            return $matches[1];
        }
        
        Log::debug('Template name NOT found. Regex pattern: /inst\.ks\.template=([^\s]+)/');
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
                $sizeByte = (int)$matches[2];
                $hctl = $matches[3] ?? '';
                
                $lsblkData[$kernelName] = [
                    'sizeByte' => $sizeByte,
                    'hctl' => $hctl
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
            // 예: "lrwxrwxrwx. 1 root root   9 Jan 13 02:22 scsi-0QEMU_QEMU_HARDDISK_drive-scsi0 -> ../../sda"
            // ls -al 형식: permissions links owner group size date time name -> target
            // -> 앞의 마지막 단어가 by-id 이름
            if (preg_match('/\s+([^\s]+)\s+->\s+\.\.\/\.\.\/(\w+)$/', $line, $matches)) {
                $byIdName = $matches[1];
                $targetDevice = $matches[2];
                
                // USB 장치 제외 (usb-로 시작하는 by-id 이름)
                // 예: usb-iODD_External_HDD_... -> ../../sdc
                if (strpos($byIdName, 'usb-') === 0) {
                    continue;
                }
                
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
     * 디스크 정보 결합 및 필터링 (OS/Data 디스크만 남김)
     * 
     * 가상 디바이스, USB 장치, 파티션을 제외하고 유효한 디스크만 필터링합니다.
     * 최대 2개 디스크(OS + Data)만 반환합니다.
     * 
     * @param array $lsblkData
     * @param array $byidData
     * @return array 최대 2개 디스크 (OS + Data)
     */
    private function combineAndFilterDisks(array $lsblkData, array $byidData): array
    {
        $disks = [];
        
        foreach ($lsblkData as $kernelName => $lsblkInfo) {
            // 파티션 필터링 (sda1, sda2 등 숫자로 끝나는 디바이스 제외)
            // lsblk -d 옵션으로 디스크만 가져오지만, 안전을 위해 추가 필터링
            if (preg_match('/\d+$/', $kernelName)) {
                continue;
            }
            
            // 가상/특수 디바이스 필터링 (sr0, loop0, fd, zram, dm- 등)
            if ($this->isVirtualDevice($kernelName)) {
                continue;
            }
            
            // by-id 이름이 있는 디스크만 포함
            if (!isset($byidData[$kernelName]) || empty($byidData[$kernelName]['byIdNames'])) {
                continue;
            }
            
            // USB 장치 필터링: by-id 이름 중 하나라도 usb-로 시작하면 제외
            $hasUsbById = false;
            foreach ($byidData[$kernelName]['byIdNames'] as $byIdName) {
                if (strpos($byIdName, 'usb-') === 0) {
                    $hasUsbById = true;
                    break;
                }
            }
            if ($hasUsbById) {
                continue;
            }
            
            // 디스크 정보 결합
            $disks[] = [
                'kernelName' => $kernelName,
                'sizeByte' => $lsblkInfo['sizeByte'],
                'hctl' => $lsblkInfo['hctl'],
                'byIdNames' => $byidData[$kernelName]['byIdNames']
            ];
        }
        
        // OS/Data 디스크 결정 로직 적용
        // 최대 2개 디스크만 반환 (OS + Data)
        return $this->selectOsAndDataDisks($disks);
    }

    /**
     * OS/Data 디스크 선택 (1개 또는 2개만 허용)
     * 
     * 디스크 선택 로직:
     * - 디스크 1개: OS_DISK만
     * - 디스크 2개: 크기 비교 → HCTL 비교
     * - 디스크 3개 이상: 지원하지 않음 (예외 발생)
     * 
     * @param array $disks
     * @return array 1개 또는 2개 디스크
     * @throws TemplateStorageException
     */
    private function selectOsAndDataDisks(array $disks): array
    {
        $count = count($disks);
        
        // 디스크가 없으면 에러
        if ($count === 0) {
            throw new TemplateStorageException('No disks found. At least one disk is required.');
        }
        
        // 디스크가 1개면 그대로 반환 (OS_DISK)
        if ($count === 1) {
            return $disks;
        }
        
        // 디스크가 2개면 그대로 반환 (OS + Data)
        if ($count === 2) {
            return $disks;
        }
        
        // 디스크가 3개 이상이면 에러 발생
        $diskNames = array_column($disks, 'kernelName');
        throw new TemplateStorageException(
            'Too many disks detected (' . $count . ' disks: ' . implode(', ', $diskNames) . '). ' .
            'Only 1 or 2 disks are supported (OS disk and optionally Data disk).'
        );
    }

    /**
     * TODO 3. Select OS and Data Disk
     * 
     * 디스크 크기 및 HCTL 비교를 통해 OS/Data 디스크 결정
     * 
     * 결정 기준:
     * 1. 크기 비교: 더 작은 디스크가 OS_DISK
     * 2. 크기가 같으면 HCTL 비교: Target 값이 작은 디스크가 OS_DISK
     * 
     * @param array $disks 필터링된 디스크 배열
     * @return array ['osDisk' => array|null, 'dataDisk' => array|null]
     * @throws TemplateStorageException
     */
    private function determineOsAndDataDisk(array $disks): array
    {
        $count = count($disks);
        
        if ($count === 0) {
            throw new TemplateStorageException('No disks found. At least one disk is required.');
        }
        
        // 디스크가 1개면 OS_DISK만
        if ($count === 1) {
            Log::info('Single disk: OS_DISK = ' . $disks[0]['kernelName']);
            return [
                'osDisk' => $disks[0],
                'dataDisk' => null
            ];
        }
        
        // 디스크가 2개 이상일 때 검증
        Log::info('Multiple disks validation started - ' . $count . ' disks');
        
        $disk1 = $disks[0];
        $disk2 = $disks[1];
        
        $size1 = (int)$disk1['sizeByte'];
        $size2 = (int)$disk2['sizeByte'];
        
        Log::debug('Disk size comparison: ' . $disk1['kernelName'] . ' = ' . $size1 . ' bytes, ' . $disk2['kernelName'] . ' = ' . $size2 . ' bytes');
        
        // 검증 기준 1: sizeByte 비교 (더 작은 사이즈가 OS_DISK)
        if ($size1 < $size2) {
            Log::info('Criterion 1 applied: ' . $disk1['kernelName'] . ' = OS_DISK (smaller), ' . $disk2['kernelName'] . ' = DATA_DISK');
            return [
                'osDisk' => $disk1,
                'dataDisk' => $disk2
            ];
        } elseif ($size1 > $size2) {
            Log::info('Criterion 1 applied: ' . $disk2['kernelName'] . ' = OS_DISK (smaller), ' . $disk1['kernelName'] . ' = DATA_DISK');
            return [
                'osDisk' => $disk2,
                'dataDisk' => $disk1
            ];
        } else {
            // 검증 기준 2: 용량이 같으면 HCTL 비교
            Log::info('Same size - Criterion 2 applied: HCTL comparison');
            
            $hctl1 = $disk1['hctl'];
            $hctl2 = $disk2['hctl'];
            
            Log::debug('HCTL comparison: ' . $disk1['kernelName'] . ' = ' . $hctl1 . ', ' . $disk2['kernelName'] . ' = ' . $hctl2);
            
            // HCTL 파싱: "H:C:T:L" 형식
            $hctl1Parts = explode(':', $hctl1);
            $hctl2Parts = explode(':', $hctl2);
            
            if (count($hctl1Parts) >= 4 && count($hctl2Parts) >= 4) {
                $h1 = (int)$hctl1Parts[0]; // H (Host)
                $c1 = (int)$hctl1Parts[1]; // C (Channel)
                $t1 = (int)$hctl1Parts[2]; // T (Target)
                $l1 = (int)$hctl1Parts[3]; // L (LUN)
                
                $h2 = (int)$hctl2Parts[0];
                $c2 = (int)$hctl2Parts[1];
                $t2 = (int)$hctl2Parts[2];
                $l2 = (int)$hctl2Parts[3];
                
                Log::debug('HCTL parsed: ' . $disk1['kernelName'] . ' = H:' . $h1 . ' C:' . $c1 . ' T:' . $t1 . ' L:' . $l1);
                Log::debug('HCTL parsed: ' . $disk2['kernelName'] . ' = H:' . $h2 . ' C:' . $c2 . ' T:' . $t2 . ' L:' . $l2);
                
                // 전제 조건 확인: H, C, L 값이 동일한지 확인
                if ($h1 == $h2 && $c1 == $c2 && $l1 == $l2) {
                    // H, C, L이 동일하면 T(Target) 비교
                    Log::info('H, C, L values match - Target comparison possible');
                    Log::debug('Target comparison: ' . $disk1['kernelName'] . ' = ' . $t1 . ', ' . $disk2['kernelName'] . ' = ' . $t2);
                    
                    if ($t1 < $t2) {
                        Log::info('Criterion 2 applied: ' . $disk1['kernelName'] . ' = OS_DISK (Target ' . $t1 . ' < ' . $t2 . '), ' . $disk2['kernelName'] . ' = DATA_DISK');
                        return [
                            'osDisk' => $disk1,
                            'dataDisk' => $disk2
                        ];
                    } elseif ($t2 < $t1) {
                        Log::info('Criterion 2 applied: ' . $disk2['kernelName'] . ' = OS_DISK (Target ' . $t2 . ' < ' . $t1 . '), ' . $disk1['kernelName'] . ' = DATA_DISK');
                        return [
                            'osDisk' => $disk2,
                            'dataDisk' => $disk1
                        ];
                    } else {
                        // Target 값이 같음 (예외 처리)
                        Log::warning('Target values are identical - setting first disk as OS_DISK');
                        return [
                            'osDisk' => $disk1,
                            'dataDisk' => $disk2
                        ];
                    }
                } else {
                    // H, C, L 값이 다르면 HCTL 비교 불가 - 첫 번째 디스크를 OS_DISK로
                    Log::warning('H, C, L values differ - HCTL comparison not possible. Setting first disk as OS_DISK');
                    Log::debug('  ' . $disk1['kernelName'] . ': H=' . $h1 . ' C=' . $c1 . ' L=' . $l1);
                    Log::debug('  ' . $disk2['kernelName'] . ': H=' . $h2 . ' C=' . $c2 . ' L=' . $l2);
                    return [
                        'osDisk' => $disk1,
                        'dataDisk' => $disk2
                    ];
                }
            } else {
                // HCTL 형식이 올바르지 않으면 첫 번째 디스크를 OS_DISK로
                Log::warning('HCTL format error - setting first disk as OS_DISK');
                return [
                    'osDisk' => $disk1,
                    'dataDisk' => $disk2
                ];
            }
        }
    }

    /**
     * TODO 4. Replace Placeholders(__OS_DISK__, __DATA_DISK__) in Template
     * 
     * 템플릿 로드 및 플레이스홀더 치환
     * 
     * Laravel Storage에서 템플릿을 로드하고, __OS_DISK__, __DATA_DISK__ 플레이스홀더를
     * 실제 디스크 경로(/dev/disk/by-id/...)로 치환합니다.
     * 
     * @param string $templateName 템플릿 이름
     * @param array|null $osDisk OS 디스크
     * @param array|null $dataDisk Data 디스크
     * @return string Kickstart 코드
     * @throws TemplateStorageException
     */
    private function renderTemplate(string $templateName, ?array $osDisk, ?array $dataDisk): string
    {
        // 템플릿 로드
        $template = $this->loadTemplate($templateName);
        
        if (empty($template['kickstartCode'])) {
            throw new TemplateStorageException('kickstartCode not found in template');
        }
        
        $kickstartCode = $template['kickstartCode'];
        Log::info('Template loaded: ' . $templateName);
        
        // OS_DISK 경로 선택
        $osDiskPath = $this->getDiskPath($osDisk, 'OS');
        
        if (!$osDiskPath) {
            throw new TemplateStorageException('Failed to determine OS_DISK path');
        }
        
        // DATA_DISK 경로 선택 (있을 경우)
        $dataDiskPath = $this->getDiskPath($dataDisk, 'DATA');
        
        // 플레이스홀더 치환
        $kickstartCode = str_replace('__OS_DISK__', $osDiskPath, $kickstartCode);
        
        if ($dataDiskPath) {
            $kickstartCode = str_replace('__DATA_DISK__', $dataDiskPath, $kickstartCode);
        } else {
            // DATA_DISK가 없으면 빈 문자열로 치환
            $kickstartCode = str_replace('__DATA_DISK__', '', $kickstartCode);
        }
        
        Log::info('Placeholders replaced: __OS_DISK__ = ' . $osDiskPath . ', __DATA_DISK__ = ' . ($dataDiskPath ?? '(empty)'));
        
        return $kickstartCode;
    }

    /**
     * 템플릿 파일 로드
     * 
     * @param string $templateName
     * @return array 템플릿 데이터
     * @throws TemplateNotFoundException
     * @throws TemplateStorageException
     */
    private function loadTemplate(string $templateName): array
    {
        $templatesDir = $this->getTemplatesDir();
        $filePath = $templatesDir . '/' . $templateName . '.json';
        
        if (!Storage::exists($filePath)) {
            throw new TemplateNotFoundException($templateName);
        }
        
        try {
            $content = Storage::get($filePath);
            $template = json_decode($content, true);
            
            if ($template === null) {
                throw new TemplateStorageException('Failed to decode template JSON');
            }
            
            return $template;
        } catch (\Exception $e) {
            Log::error('Failed to load template: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to load template: ' . $e->getMessage());
        }
    }

    /**
     * by-id 이름에서 우선순위에 따라 최적의 이름 선택
     * 
     * 우선순위:
     * 1. WWID 형식 (scsi-32hex, scsi-16hex, scsi-3/5/6로 시작하는 16/32hex)
     * 2. WWN 형식 (wwn-0x...)
     * 3. 기타 scsi-로 시작하는 이름
     * 
     * @param array $byIdNames
     * @return string|null
     */
    private function selectBestByIdName(array $byIdNames): ?string
    {
        if (empty($byIdNames) || !is_array($byIdNames)) {
            return null;
        }
        
        $priority1 = []; // WWID 형식 (scsi-32hex or scsi-16hex)
        $priority2 = []; // WWN 형식 (wwn-xxx)
        $priority3 = []; // WWID 형식이 아닌 scsi-xxx
        
        foreach ($byIdNames as $name) {
            // 1순위: WWID 형식 확인
            if (preg_match('/^scsi-[0-9a-f]{32}$/', $name) || 
                preg_match('/^scsi-[0-9a-f]{16}$/', $name) ||
                preg_match('/^scsi-[356][0-9a-f]{15}$/', $name) ||
                preg_match('/^scsi-[356][0-9a-f]{31}$/', $name)) {
                $priority1[] = $name;
            }
            // 2순위: WWN 형식
            elseif (preg_match('/^wwn-0x[0-9a-f]+$/', $name)) {
                $priority2[] = $name;
            }
            // 3순위: WWID 형식이 아닌 scsi-xxx
            elseif (preg_match('/^scsi-/', $name)) {
                $priority3[] = $name;
            }
        }
        
        // 우선순위에 따라 반환
        if (!empty($priority1)) {
            return $priority1[0];
        } elseif (!empty($priority2)) {
            return $priority2[0];
        } elseif (!empty($priority3)) {
            return $priority3[0];
        }
        
        // 아무것도 없으면 첫 번째 항목 반환
        return $byIdNames[0] ?? null;
    }

    /**
     * 디스크 객체에서 최적의 by-id 경로 선택
     * 
     * @param array|null $disk 디스크 객체 또는 null
     * @param string $diskType 디스크 타입 ('OS' 또는 'DATA')
     * @return string|null 선택된 경로 또는 null
     */
    private function getDiskPath(?array $disk, string $diskType): ?string
    {
        if (!$disk || empty($disk['byIdNames'])) {
            return null;
        }
        
        $selectedById = $this->selectBestByIdName($disk['byIdNames']);
        if ($selectedById) {
            $path = '/dev/disk/by-id/' . $selectedById;
            Log::info($diskType . '_DISK selected: ' . $selectedById . ' -> ' . $path);
            return $path;
        }
        
        return null;
    }

    /**
     * 가상/특수 디바이스 체크
     * 
     * @param string $kernelName
     * @return bool
     */
    private function isVirtualDevice(string $kernelName): bool
    {
        // 가상/특수 디바이스 패턴
        $virtualPatterns = [
            '/^sr/',      // CD-ROM (sr0, sr1, ...)
            '/^loop/',    // Loop device (loop0, loop1, ...)
            '/^fd/',      // Floppy disk
            '/^zram/',    // Compressed RAM disk
            '/^dm-/',     // Device Mapper
        ];
        
        foreach ($virtualPatterns as $pattern) {
            if (preg_match($pattern, $kernelName)) {
                return true;
            }
        }
        
        return false;
    }


    /**
     * 전체 템플릿 목록 조회 
     * 
     * @return array
     * @throws TemplateStorageException
     */
    private function getAllTemplates(): array
    {
        $templates = [];
        $templatesDir = $this->getTemplatesDir();
        
        try {
        // Storage를 사용하여 파일 목록 가져오기
        $files = Storage::files($templatesDir);
        
        foreach ($files as $file) {
            // only .json file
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
        } catch (\Exception $e) {
            Log::error('Failed to get templates: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to retrieve templates: ' . $e->getMessage());
        }
    }

    /**
     * 템플릿 삭제 로직
     * 
     * @param string $name
     * @return void
     * @throws TemplateNotFoundException
     * @throws TemplateStorageException
     */
    private function deleteTemplate(string $name): void
    {
        $templatesDir = $this->getTemplatesDir();
        $filePath = $templatesDir . '/' . $name . '.json';
        
        try {
            // 파일 존재 여부 확인
            if (!Storage::exists($filePath)) {
                throw new TemplateNotFoundException($name);
            }
            
            // 파일 삭제
            $result = Storage::delete($filePath);
            
            if (!$result) {
                throw new TemplateStorageException('Failed to delete template file');
            }
        } catch (TemplateNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to delete template: ' . $e->getMessage());
            throw new TemplateStorageException('Failed to delete template: ' . $e->getMessage());
        }
    }

} 