# 데이터 흐름 정리 문서

## 개요

현재 프로젝트는 Laravel 기반의 RockyLinux 자동 설치 관리 시스템입니다. 클라이언트(브라우저), 컨트롤러/서비스, 뷰 간의 데이터 흐름을 정리합니다.

## 아키텍처 개요

```mermaid
graph TB
    subgraph Client["클라이언트 (브라우저)"]
        JS[ks-partition.js]
        View[partition.blade.php]
    end
    
    subgraph Routes["라우트"]
        WebRoutes[web.php]
        ApiRoutes[api.php]
    end
    
    subgraph Controllers["컨트롤러"]
        TemplateCtrl[TemplateController]
        IpxeCtrl[IpxeMenuController]
    end
    
    subgraph Services["서비스"]
        IpxeService[IpxeMenuService]
    end
    
    subgraph Storage["스토리지"]
        FileStorage[파일 시스템<br/>JSON 템플릿]
        PxeMenu[PXE 메뉴 파일]
    end
    
    JS -->|API 호출| ApiRoutes
    View -->|렌더링| JS
    ApiRoutes -->|라우팅| TemplateCtrl
    ApiRoutes -->|라우팅| IpxeCtrl
    IpxeCtrl -->|의존성 주입| IpxeService
    TemplateCtrl -->|읽기/쓰기| FileStorage
    IpxeService -->|읽기| FileStorage
    IpxeService -->|쓰기| PxeMenu
```

## 주요 데이터 흐름

### 1. 템플릿 관리 흐름 (CRUD)

#### 1.1 템플릿 목록 조회

```mermaid
sequenceDiagram
    participant Client as 클라이언트<br/>(ks-partition.js)
    participant Route as 라우트<br/>(api.php)
    participant Controller as TemplateController
    participant Storage as 파일 스토리지
    
    Client->>Route: GET /api/kickstart/templates
    Route->>Controller: handlerGet()
    Controller->>Storage: getAllTemplates()<br/>JSON 파일 읽기
    Storage-->>Controller: 템플릿 배열
    Controller-->>Client: JSON 응답 (200)
    Client->>Client: renderTemplateList()<br/>UI 업데이트
```

**파일 경로:**
- 클라이언트: `resources/js/ks-partition.js` (76-103줄)
- 라우트: `routes/api.php` (23줄)
- 컨트롤러: `app/Http/Controllers/TemplateController.php` (41-45줄, 893-926줄)

#### 1.2 템플릿 생성/수정

```mermaid
sequenceDiagram
    participant Client as 클라이언트<br/>(ks-partition.js)
    participant Route as 라우트<br/>(api.php)
    participant TemplateCtrl as TemplateController
    participant Storage as 파일 스토리지
    participant IpxeCtrl as IpxeMenuController
    participant IpxeService as IpxeMenuService
    
    Client->>Route: POST /api/kickstart/templates<br/>(JSON body)
    Route->>TemplateCtrl: handlerPost()
    TemplateCtrl->>TemplateCtrl: handlerSaveTemplate()<br/>검증 및 처리
    TemplateCtrl->>Storage: saveTemplate()<br/>JSON 파일 저장
    Storage-->>TemplateCtrl: 저장 완료
    TemplateCtrl-->>Client: 성공 응답 (200)
    Client->>Route: POST /api/kickstart/ipxe-menu/update
    Route->>IpxeCtrl: createMenu()
    IpxeCtrl->>IpxeService: createMenu()
    IpxeService->>Storage: getTemplatesFromStorage()<br/>템플릿 목록 조회
    Storage-->>IpxeService: 템플릿 목록
    IpxeService->>IpxeService: buildMenuContent()<br/>메뉴 코드 생성
    IpxeService->>IpxeService: saveMenuToFile()<br/>/var/www/html/ipxe/menu.ipxe 저장
    IpxeService-->>IpxeCtrl: 생성 완료
    IpxeCtrl-->>Client: 메뉴 업데이트 완료
```

**파일 경로:**
- 클라이언트: `resources/js/ks-partition.js` (105-117줄, 1432-1495줄)
- 라우트: `routes/api.php` (24줄, 29줄)
- 컨트롤러: `app/Http/Controllers/TemplateController.php` (55-64줄, 161-182줄)
- 서비스: `app/Services/IpxeMenuService.php` (265-289줄, 299-331줄)

#### 1.3 템플릿 삭제

```mermaid
sequenceDiagram
    participant Client as 클라이언트<br/>(ks-partition.js)
    participant Route as 라우트<br/>(api.php)
    participant Controller as TemplateController
    participant Storage as 파일 스토리지
    participant IpxeCtrl as IpxeMenuController
    participant IpxeService as IpxeMenuService
    
    Client->>Route: DELETE /api/kickstart/templates?name=xxx
    Route->>Controller: handlerDelete()
    Controller->>Storage: deleteTemplate()<br/>JSON 파일 삭제
    Storage-->>Controller: 삭제 완료
    Controller-->>Client: 성공 응답 (200)
    Client->>Route: POST /api/kickstart/ipxe-menu/update
    Route->>IpxeCtrl: createMenu()
    IpxeCtrl->>IpxeService: createMenu()
    IpxeService->>IpxeService: PXE 메뉴 재생성
    IpxeService-->>Client: 업데이트 완료
```

**파일 경로:**
- 클라이언트: `resources/js/ks-partition.js` (119-129줄, 1354-1388줄)
- 라우트: `routes/api.php` (26줄)
- 컨트롤러: `app/Http/Controllers/TemplateController.php` (115-132줄, 936-959줄)

### 2. 템플릿 렌더링 흐름 (Kickstart 코드 생성)

#### 2.1 설치 시 템플릿 요청

```mermaid
sequenceDiagram
    participant Initrd as initrd 환경<br/>(설치 중인 서버)
    participant Route as 라우트<br/>(api.php)
    participant Controller as TemplateController
    participant Storage as 파일 스토리지
    
    Initrd->>Route: POST /api/kickstart/templates/deploy<br/>Plain text body
    Note over Initrd: ===CMDLINE===<br/>===LSBLK===<br/>===BY-ID===
    Route->>Controller: deploy()
    Controller->>Controller: filterValidDisks()<br/>디스크 필터링
    Controller->>Controller: convertToJsonFormat()<br/>템플릿 이름 추출
    Controller->>Storage: loadTemplate()<br/>템플릿 파일 로드
    Storage-->>Controller: 템플릿 JSON
    Controller->>Controller: determineOsAndDataDisk()<br/>OS/Data 디스크 결정
    Controller->>Controller: renderTemplate()<br/>플레이스홀더 치환<br/>__OS_DISK__ → /dev/disk/by-id/...
    Controller-->>Initrd: Kickstart 코드 (plain text)
    Initrd->>Initrd: 설치 진행
```

**파일 경로:**
- 라우트: `routes/api.php` (25줄)
- 컨트롤러: `app/Http/Controllers/TemplateController.php` (73-106줄)
  - `filterValidDisks()`: 251-277줄
  - `convertToJsonFormat()`: 289-322줄
  - `determineOsAndDataDisk()`: 587-700줄
  - `renderTemplate()`: 716-751줄

### 3. PXE 메뉴 생성 흐름

```mermaid
sequenceDiagram
    participant Client as 클라이언트<br/>(선택적)
    participant Route as 라우트<br/>(api.php)
    participant Controller as IpxeMenuController
    participant Service as IpxeMenuService
    participant FileSystem as 파일 시스템
    participant Storage as 템플릿 스토리지
    
    Client->>Route: POST /api/kickstart/ipxe-menu/update
    Route->>Controller: createMenu()
    Controller->>Service: createMenu()
    Service->>FileSystem: detectRockyVersions()<br/>/var/www/html/rocky9_* 검색
    FileSystem-->>Service: 버전 목록
    Service->>Storage: getTemplatesFromStorage()<br/>템플릿 목록 조회
    Storage-->>Service: 템플릿 이름 배열
    Service->>Service: buildMenuContent()<br/>iPXE 메뉴 코드 생성
    Service->>FileSystem: saveMenuToFile()<br/>/var/www/html/ipxe/menu.ipxe 저장
    FileSystem-->>Service: 저장 완료
    Service-->>Controller: 생성 결과
    Controller-->>Client: JSON 응답
```

**파일 경로:**
- 라우트: `routes/api.php` (29줄)
- 컨트롤러: `app/Http/Controllers/IpxeMenuController.php` (31-76줄)
- 서비스: `app/Services/IpxeMenuService.php`
  - `createMenu()`: 265-289줄
  - `detectRockyVersions()`: 18-47줄
  - `getTemplatesFromStorage()`: 54-80줄
  - `buildMenuContent()`: 89-256줄
  - `saveMenuToFile()`: 299-331줄

## 파일별 역할

### 클라이언트 측

#### `resources/js/ks-partition.js`
- **역할**: 프론트엔드 애플리케이션 로직
- **주요 기능**:
  - 템플릿 목록 로드 및 렌더링 (`loadTemplatesFromServer()`, `renderTemplateList()`)
  - 템플릿 CRUD 작업 (`saveTemplateToServer()`, `deleteTemplateFromServer()`)
  - 파티션 설정 관리 (OS/Data 디스크, VG, LV)
  - Kickstart 코드 생성 (`generateKickstartCode()`)
  - PXE 메뉴 업데이트 요청 (`updatePxeMenu()`)
  - UI 상태 관리 및 렌더링

#### `resources/views/kickstart/partition.blade.php`
- **역할**: HTML 구조 및 UI 마크업
- **주요 기능**:
  - 템플릿 목록 UI
  - 파티션 편집 폼
  - 모달 다이얼로그
  - JavaScript 파일 로드 (`@vite(['resources/js/ks-partition.js'])`)

### 서버 측

#### `routes/api.php`
- **역할**: API 엔드포인트 정의
- **주요 라우트**:
  - `GET /api/kickstart/templates` - 템플릿 목록 조회
  - `POST /api/kickstart/templates` - 템플릿 생성/수정
  - `POST /api/kickstart/templates/deploy` - 템플릿 배포
  - `DELETE /api/kickstart/templates` - 템플릿 삭제
  - `POST /api/kickstart/ipxe-menu/update` - PXE 메뉴 업데이트

#### `app/Http/Controllers/TemplateController.php`
- **역할**: 템플릿 관리 및 렌더링 로직
- **주요 메서드**:
  - `handlerGet()` - 템플릿 목록 조회
  - `handlerPost()` - 템플릿 생성/수정 또는 렌더링 라우팅
  - `handlerDelete()` - 템플릿 삭제
  - `deploy()` - 설치 시 Kickstart 코드 생성
  - `saveTemplate()` - 템플릿 파일 저장
  - `loadTemplate()` - 템플릿 파일 로드
  - `filterValidDisks()` - 디스크 필터링
  - `determineOsAndDataDisk()` - OS/Data 디스크 결정
  - `renderTemplate()` - 플레이스홀더 치환

#### `app/Http/Controllers/IpxeMenuController.php`
- **역할**: PXE 메뉴 생성 엔드포인트
- **주요 메서드**:
  - `createMenu()` - PXE 메뉴 생성 요청 처리

#### `app/Services/IpxeMenuService.php`
- **역할**: PXE 메뉴 생성 비즈니스 로직
- **주요 메서드**:
  - `createMenu()` - 전체 메뉴 생성 프로세스
  - `detectRockyVersions()` - Rocky Linux 버전 자동 감지
  - `getTemplatesFromStorage()` - 템플릿 목록 조회
  - `buildMenuContent()` - iPXE 메뉴 코드 생성
  - `saveMenuToFile()` - 메뉴 파일 저장

## 데이터 형식

### 템플릿 JSON 구조

템플릿은 JSON 파일로 저장되며, 다음 구조를 가집니다:

```json
{
  "name": "2025-01-14-DB#1",
  "type": "db",
  "volumeGroups": [
    {
      "id": "vg-os-1234567890",
      "name": "vg-os",
      "disk": "os",
      "lvs": [
        {
          "id": "lv-root",
          "name": "root",
          "mount": "/",
          "fs": "xfs",
          "size": 0,
          "grow": true
        },
        {
          "id": "lv-home",
          "name": "home",
          "mount": "/home",
          "fs": "xfs",
          "size": 1024,
          "grow": false
        }
      ]
    }
  ],
  "osPartitions": [
    {
      "id": "boot-efi",
      "mount": "/boot/efi",
      "fs": "efi",
      "size": 1024,
      "type": "required",
      "locked": true,
      "grow": false,
      "vgId": null
    },
    {
      "id": "boot",
      "mount": "/boot",
      "fs": "xfs",
      "size": 1024,
      "type": "required",
      "locked": true,
      "grow": false,
      "vgId": null
    }
  ],
  "dataEnabled": true,
  "dataPartitions": [],
  "kickstartCode": "# 자동 생성된 파티션 설정\nignoredisk --only-use=__OS_DISK__,__DATA_DISK__\n...",
  "createdAt": "2025-01-14 10:00",
  "modifiedAt": "2025-01-14 15:30"
}
```

**필드 설명:**
- `name`: 템플릿 이름 (파일명과 동일)
- `type`: 서버 유형 (`db`, `web`, `app`)
- `volumeGroups`: Volume Group 배열 (LVM 구성)
- `osPartitions`: OS 디스크 파티션 배열
- `dataEnabled`: Data 디스크 사용 여부
- `dataPartitions`: Data 디스크 파티션 배열
- `kickstartCode`: 생성된 Kickstart 코드 (플레이스홀더 포함)
- `createdAt`: 생성 일시
- `modifiedAt`: 수정 일시

### 렌더링 요청 형식 (Plain Text)

설치 중인 서버에서 템플릿 렌더링을 요청할 때는 다음 형식의 Plain Text를 전송합니다:

```
===CMDLINE===
BOOT_IMAGE=(hd0,msdos1)/vmlinuz inst.stage2=hd:LABEL=Rocky-9-4-x86_64-dvd inst.ks.template=2025-01-14-DB#1 inst.text

===LSBLK===
NAME SIZE HCTL
sda 34359738368 0:0:0:0
sdb 107374182400 0:0:0:1

===BY-ID===
lrwxrwxrwx. 1 root root   9 Jan 13 02:22 scsi-0QEMU_QEMU_HARDDISK_drive-scsi0 -> ../../sda
lrwxrwxrwx. 1 root root   9 Jan 13 02:22 scsi-0QEMU_QEMU_HARDDISK_drive-scsi1 -> ../../sdb
```

**섹션 설명:**
- `===CMDLINE===`: 커널 커맨드라인 (템플릿 이름 포함)
- `===LSBLK===`: `lsblk -d` 출력 (디스크 정보)
- `===BY-ID===`: `/dev/disk/by-id` 심볼릭 링크 목록

### Kickstart 코드 응답 형식

렌더링된 Kickstart 코드는 Plain Text 형식으로 반환됩니다:

```
# 자동 생성된 파티션 설정
#
# 사용 전 변수 치환 필요:
#   __OS_DISK__   → 실제 OS 디스크 경로 (예: /dev/disk/by-id/...)
#   __DATA_DISK__ → 실제 Data 디스크 경로

ignoredisk --only-use=__OS_DISK__,__DATA_DISK__
clearpart --all --initlabel
bootloader --boot-drive=__OS_DISK__

# OS 디스크 - Standard 파티션
part /boot/efi --fstype="efi" --ondisk=__OS_DISK__ --size=1024
part /boot --fstype="xfs" --ondisk=__OS_DISK__ --size=1024

# OS 디스크 - LVM (vg-os)
part pv.os --fstype="lvmpv" --ondisk=__OS_DISK__ --size=1024 --grow
volgroup vg-os --pesize=4096 pv.os
logvol / --fstype="xfs" --size=1024 --grow --name=root --vgname=vg-os
logvol /home --fstype="xfs" --size=1024 --name=home --vgname=vg-os

# Data 디스크 - LVM (vg-data)
part pv.data --fstype="lvmpv" --ondisk=__DATA_DISK__ --size=1024 --grow
volgroup vg-data --pesize=4096 pv.data
logvol /data --fstype="xfs" --size=1024 --grow --name=data --vgname=vg-data
```

**플레이스홀더:**
- `__OS_DISK__`: OS 디스크 경로로 치환됨 (예: `/dev/disk/by-id/scsi-0QEMU_QEMU_HARDDISK_drive-scsi0`)
- `__DATA_DISK__`: Data 디스크 경로로 치환됨 (없으면 빈 문자열)

## 주요 특징

### 1. 양방향 데이터 흐름
- 클라이언트 ↔ 서버 간 JSON 통신
- RESTful API 설계
- 비동기 요청 처리 (Fetch API)

### 2. 템플릿 기반 아키텍처
- JSON 파일로 템플릿 저장 및 관리
- 파일 시스템 기반 스토리지 (Laravel Storage)
- 템플릿 이름 = 파일명 (`.json` 확장자)

### 3. 동적 렌더링
- 설치 시 디스크 정보를 받아 Kickstart 코드 생성
- 디스크 자동 감지 및 필터링
- OS/Data 디스크 자동 결정 (크기, HCTL 비교)

### 4. 자동 동기화
- 템플릿 변경 시 PXE 메뉴 자동 업데이트
- 버전 자동 감지 (`/var/www/html/rocky9_*`)
- 템플릿 목록 기반 메뉴 생성

### 5. 에러 처리
- 커스텀 예외 클래스 사용
  - `TemplateNotFoundException`
  - `TemplateAlreadyExistsException`
  - `TemplateStorageException`
  - `RockyVersionNotFoundException`
  - `TemplatesEmptyException`
  - `IpxeMenuException`

## 데이터 흐름 요약

```mermaid
graph LR
    subgraph User["사용자 작업"]
        Create[템플릿 생성]
        Edit[템플릿 편집]
        Delete[템플릿 삭제]
        View[템플릿 조회]
    end
    
    subgraph Client["클라이언트"]
        JS[JavaScript<br/>API 호출]
    end
    
    subgraph Server["서버"]
        API[API 라우트]
        Ctrl[컨트롤러]
        Svc[서비스]
        Storage[파일 스토리지]
    end
    
    subgraph Install["설치 프로세스"]
        Initrd[initrd 환경]
        Render[템플릿 렌더링]
        Kickstart[Kickstart 코드]
    end
    
    User -->|UI 조작| Client
    Client -->|HTTP 요청| Server
    Server -->|파일 I/O| Storage
    Server -->|응답| Client
    Client -->|UI 업데이트| User
    
    Initrd -->|디스크 정보| Server
    Server -->|렌더링| Render
    Render -->|Kickstart 코드| Initrd
    Initrd -->|설치 진행| Install
```

## 참고 사항

1. **템플릿 저장 위치**: `config/templates.php`의 `storage_directory` 설정값 사용
2. **PXE 메뉴 위치**: `/var/www/html/ipxe/menu.ipxe`
3. **Rocky 버전 감지**: `/var/www/html/rocky9_*` 패턴의 심볼릭 링크/디렉토리
4. **디스크 필터링**: 가상 디바이스(sr0, loop0), USB 장치, 파티션 제외
5. **OS/Data 디스크 결정**: 크기 비교 → HCTL 비교 순서로 결정

## iPXE 커널 파라미터 참고 (운영 메모)

`VFS: Unable to mount root fs on unknown-block(0,0)` 장애 분석 시, iPXE `kernel` 라인의 설치 소스/네트워크 파라미터를 먼저 확인합니다.

### 권장 파라미터 의미

- `inst.stage2=${server}/rocky9_3`: Anaconda 설치 런타임 이미지(`images/install.img`) 위치 지정
- `inst.repo=${server}/rocky9_3`: 패키지 저장소(BaseOS/AppStream) 루트 지정
- `inst.ks=${server}/ks/base-ks.cfg`: Kickstart 파일 위치 지정
- `ip=dhcp`: 설치 초기(dracut) 네트워크 인터페이스 활성화
- `inst.text`: 텍스트 모드 설치

### 권장 예시

```ipxe
kernel ${server}/rocky9_3/images/pxeboot/vmlinuz inst.stage2=${server}/rocky9_3 inst.repo=${server}/rocky9_3 inst.ks=${server}/ks/base-ks.cfg ip=dhcp inst.text
initrd ${server}/rocky9_3/images/pxeboot/initrd.img
boot
```

### 점검 포인트

- `inst.stage2`/`inst.repo`는 동일한 설치 트리 루트를 가리키는지 확인
- `/api/ipxe/menu.ipxe` 응답에서 최종 렌더된 `kernel` 라인 값을 직접 검증
- 설치 소스 URL에서 최소 `images/pxeboot/vmlinuz`, `images/pxeboot/initrd.img`, `images/install.img` 접근 가능 여부 확인

