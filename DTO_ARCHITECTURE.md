# DTO 아키텍처 가이드

## 개요

이 문서는 Laravel 프로젝트에서 **Domain DTO**, **Request DTO (FormRequest)**, **Response DTO (Resource)**의 역할과 데이터 흐름을 설명합니다. 각 계층의 목적과 Laravel 공식 문서 기반의 구현 방식을 다룹니다.

---

## 목차

1. [계층 구조 개요](#계층-구조-개요)
2. [각 계층의 역할](#각-계층의-역할)
3. [데이터 흐름](#데이터-흐름)
4. [Laravel 공식 문서 출처](#laravel-공식-문서-출처)
5. [실제 구현 예시](#실제-구현-예시)

---

## 계층 구조 개요

### 3계층 DTO 구조

데이터는 다음과 같은 계층을 통해 흐릅니다:

1. **Client (Browser)**
   - HTTP Request (JSON) 전송

2. **Request DTO (FormRequest)**
   - 위치: `app/Http/Requests/Template/`
   - 역할:
     - HTTP 요청 검증
     - 권한 체크
     - 입력 데이터 정제
   - 출력: `validated()` 데이터

3. **Domain DTO**
   - 위치: `app/Dto/`
   - 역할:
     - 비즈니스 로직 데이터 구조
     - 도메인 불변성 검증
     - 서비스 계층 간 데이터 전달
   - 출력: Domain DTO 객체

4. **Service Layer**
   - 역할:
     - 비즈니스 로직 처리
     - Domain DTO 사용
   - 출력: Domain DTO (결과)

5. **Response DTO (Resource)**
   - 위치: `app/Http/Resources/Template/`
   - 역할:
     - 응답 데이터 포맷 변환
     - 필드 선택/제외
     - 메타데이터 추가
   - 출력: JSON Response

6. **Client (Browser)**
   - 최종 JSON 응답 수신

---

## 각 계층의 역할

### 1. Domain DTO (도메인 데이터 전송 객체)

**위치**: `app/Dto/`

**역할**:
- 비즈니스 로직 계층에서 사용하는 순수한 데이터 구조
- 도메인 불변성(Invariant) 보장
- 서비스 계층 간 데이터 계약(Contract) 정의
- 타입 안정성(Type Safety) 제공

**특징**:
- HTTP 요청/응답과 독립적
- 여러 컨텍스트에서 재사용 가능 (API, CLI, Queue 등)
- 불변성(Immutability) 보장 (`readonly` 속성)
- 정규화(Normalization) 및 정책 검증 포함

**예시 파일**:
- `app/Dto/TemplateDto.php`
- `app/Dto/PartitionDto.php`
- `app/Dto/PackagesDto.php`
- `app/Dto/NetworkDto.php`

**Laravel 공식 문서**:
> Domain DTO는 Laravel 공식 문서에 명시적으로 포함되어 있지 않지만, 커뮤니티에서 널리 사용되는 패턴입니다. `spatie/laravel-data` 같은 패키지가 이를 지원합니다.

**구현 예시**:
```php
final class TemplateDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $tag,
        public readonly ?array $partitions = null,
        // ...
    ) {
        $this->validate(); // 정책 검증
    }

    public static function fromArray(array $data): self
    {
        // 정규화 수행
        return new self(...);
    }

    public function toArray(): array
    {
        // 배열 변환
    }
}
```

---

### 2. Request DTO (FormRequest)

**위치**: `app/Http/Requests/Template/`

**역할**:
- HTTP 요청의 유효성 검사(Validation)
- 권한 체크(Authorization)
- 입력 데이터 정제 및 기본값 설정
- Domain DTO로의 변환

**Laravel 공식 문서 출처**:
> Laravel 공식 문서: [Form Request Validation](https://laravel.com/docs/11.x/validation#form-request-validation)
> 
> "Form request classes are custom request classes that encapsulate their own validation and authorization logic."

**특징**:
- 컨트롤러 도달 전 자동 검증
- 검증 실패 시 자동으로 422 JSON 응답 반환
- `validated()` 메서드로 검증된 데이터만 접근 가능
- `authorize()` 메서드로 권한 체크

**예시 파일**:
- `app/Http/Requests/Template/StoreTemplateRequest.php`
- `app/Http/Requests/Template/DeleteTemplateRequest.php`
- `app/Http/Requests/Template/GetTemplateRequest.php`
- `app/Http/Requests/Template/RenderTemplateRequest.php`

**구현 예시**:
```php
class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 권한 체크
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'tag' => ['required', 'string', 'in:db,web,app'],
            // ...
        ];
    }

    public function toDto(): TemplateDto
    {
        return TemplateDto::fromArray($this->validated());
    }
}
```

**Laravel 공식 문서 인용**:
> "When using form requests, you don't need to manually check if the request validation failed. Laravel will automatically redirect the user back if validation fails. In addition, validation errors will automatically be shared with the view." ([Laravel Docs](https://laravel.com/docs/11.x/validation#form-request-validation))

---

### 3. Response DTO (Resource)

**위치**: `app/Http/Resources/Template/`

**역할**:
- Domain DTO 또는 모델을 JSON 응답 형식으로 변환
- 응답 필드 선택 및 제외
- 보안 필드 제거 (예: `rootPwd`)
- 메타데이터 추가 (예: `success`, `count`)

**Laravel 공식 문서 출처**:
> Laravel 공식 문서: [API Resources](https://laravel.com/docs/11.x/eloquent-resources)
> 
> "When building APIs, you may need a transformation layer that sits between your Eloquent models and the JSON responses that are actually returned to your application's users."

**특징**:
- `toArray()` 메서드로 응답 형식 제어
- `with()` 메서드로 메타데이터 추가
- 중첩 Resource 지원
- 조건부 필드 포함 가능

**예시 파일**:
- `app/Http/Resources/Template/TemplateResource.php` (단일)
- `app/Http/Resources/Template/TemplateCollection.php` (목록)
- `app/Http/Resources/Template/TemplateSaveResponseResource.php` (저장 응답)
- `app/Http/Resources/Template/TemplateDeleteResponseResource.php` (삭제 응답)

**구현 예시**:
```php
class TemplateResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var TemplateDto $templateDto */
        $templateDto = $this->resource;

        return [
            'templateId' => $templateDto->templateId,
            'name' => $templateDto->name,
            'tag' => $templateDto->tag,
            // rootPwd는 보안상 제외
        ];
    }
}
```

**Laravel 공식 문서 인용**:
> "Resources are simple, lightweight classes that transform your models and model collections into JSON. Think of resources as a transformation layer between your models and the JSON responses that are actually returned to your application's users." ([Laravel Docs](https://laravel.com/docs/11.x/eloquent-resources))

---

## 데이터 흐름

### 전체 흐름도

#### 1. Client Request
클라이언트가 HTTP 요청을 전송합니다:

```http
POST /api/kickstart/templates HTTP/1.1
Content-Type: application/json

{
  "name": "2025-01-15-DB#1",
  "tag": "db",
  "partitions": [...]
}
```

#### 2. Route → Controller
라우트가 요청을 컨트롤러로 전달합니다:

```php
Route::post('templates', [TemplateController::class, 'handlerPost']);
```

#### 3. FormRequest (Request DTO)
FormRequest가 요청을 가로채서 검증을 수행합니다:

- `StoreTemplateRequest::authorize()` → 권한 체크
- `StoreTemplateRequest::rules()` → 검증 규칙 적용
- 검증 실패 시: 자동으로 422 JSON 응답 반환
- 검증 성공 시: `validated()` 데이터 반환

#### 4. 검증 성공 → validated() 데이터
FormRequest 검증을 통과한 데이터:

```php
[
  "name" => "2025-01-15-DB#1",
  "tag" => "db",
  "partitions" => [...]
]
```

#### 5. Domain DTO 변환
검증된 데이터를 Domain DTO로 변환합니다:

```php
StoreTemplateRequest::toDto()
→ TemplateDto::fromArray($validated)
→ 정규화 및 정책 검증 수행
```

#### 6. Service Layer
Service에서 비즈니스 로직을 처리합니다:

```php
TemplateService::save($templateDto)
→ 비즈니스 로직 처리
→ Domain DTO 반환
```

#### 7. Response DTO (Resource)
Domain DTO를 Response DTO로 변환합니다:

```php
TemplateSaveResponseResource::make([
  'isNew' => true,
  'template' => $templateDto
])
```

#### 8. JSON Response
최종 JSON 응답이 클라이언트로 전송됩니다:

```json
{
  "success": true,
  "message": "Template created successfully",
  "template": {
    "templateId": "...",
    "name": "2025-01-15-DB#1",
    "tag": "db",
    ...
  },
  "isNew": true
}
```

### 단계별 상세 설명

#### Step 1: HTTP 요청 도착

```http
POST /api/kickstart/templates HTTP/1.1
Content-Type: application/json

{
  "name": "2025-01-15-DB#1",
  "tag": "db",
  "partitions": [
    {
      "onDisk": "__OS_DISK__",
      "mountPoint": "/boot/efi",
      "size": 1024,
      "isGrow": false,
      "fileSystem": "efi"
    }
  ]
}
```

#### Step 2: FormRequest 검증

**Laravel 공식 문서**: [Form Request Validation](https://laravel.com/docs/11.x/validation#form-request-validation)

```php
// app/Http/Requests/Template/StoreTemplateRequest.php
class StoreTemplateRequest extends FormRequest
{
    // 1. 권한 체크
    public function authorize(): bool
    {
        return true;
    }

    // 2. 검증 규칙
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'tag' => ['required', 'string', 'in:db,web,app'],
            'partitions.*.onDisk' => ['required', 'string', 'in:__OS_DISK__,__DATA_DISK__'],
            // ...
        ];
    }

    // 3. 검증 실패 시 자동으로 422 응답 반환
    // 검증 성공 시 validated() 데이터 반환
}
```

**Laravel 공식 문서 인용**:
> "If validation fails, a redirect response will be generated to send the user back to their previous location. The errors will also be flashed to the session so they are available for display. If the request was an AJAX request, a HTTP response with a 422 status code will be returned to the user including a JSON representation of the validation errors." ([Laravel Docs](https://laravel.com/docs/11.x/validation#form-request-validation))

#### Step 3: Domain DTO 변환

```php
// Controller에서
$templateDto = $request->toDto();
// 또는
$templateDto = TemplateDto::fromArray($request->validated());
```

**Domain DTO의 역할**:
- 입력 데이터 정규화 (타입 변환, 기본값 설정)
- 도메인 불변성 검증 (비즈니스 규칙)
- 서비스 계층으로 전달

```php
// app/Dto/TemplateDto.php
public static function fromArray(array $data): self
{
    // 정규화 수행
    $partitions = null;
    if (isset($data['partitions']) && is_array($data['partitions'])) {
        $partitions = array_map(
            fn($partition) => PartitionDto::fromArray($partition),
            $data['partitions']
        );
    }
    
    return new self(
        name: $data['name'],
        tag: $data['tag'] ?? 'app',
        partitions: $partitions,
        // ...
    );
    // 생성자에서 validate() 호출 → 정책 검증
}
```

#### Step 4: Service Layer 처리

```php
// Service에서 Domain DTO 사용
class TemplateService
{
    public function save(TemplateDto $templateDto): array
    {
        // 비즈니스 로직 처리
        // Domain DTO의 불변성 보장
        // ...
        
        return [
            'isNew' => $isNew,
            'template' => $savedTemplateDto // Domain DTO 반환
        ];
    }
}
```

#### Step 5: Response DTO 변환

**Laravel 공식 문서**: [API Resources](https://laravel.com/docs/11.x/eloquent-resources)

```php
// Controller에서
return TemplateSaveResponseResource::make([
    'isNew' => $result['isNew'],
    'template' => $savedTemplateDto,
])->response();
```

**Resource의 역할**:
- Domain DTO를 클라이언트 응답 형식으로 변환
- 보안 필드 제외 (예: `rootPwd`)
- 메타데이터 추가

```php
// app/Http/Resources/Template/TemplateSaveResponseResource.php
class TemplateSaveResponseResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'success' => true,
            'message' => $this->resource['isNew'] 
                ? 'Template created successfully' 
                : 'Template updated successfully',
            'template' => new TemplateResource($this->resource['template']),
            'isNew' => $this->resource['isNew'],
        ];
    }
}
```

**Laravel 공식 문서 인용**:
> "Resources are simple, lightweight classes that transform your models and model collections into JSON. Think of resources as a transformation layer between your models and the JSON responses that are actually returned to your application's users." ([Laravel Docs](https://laravel.com/docs/11.x/eloquent-resources))

---

## Laravel 공식 문서 출처

### 1. FormRequest (Request DTO)

**공식 문서**: [Laravel Validation - Form Request Validation](https://laravel.com/docs/11.x/validation#form-request-validation)

**주요 내용**:
- Form request classes는 validation과 authorization 로직을 캡슐화
- `rules()` 메서드로 검증 규칙 정의
- `authorize()` 메서드로 권한 체크
- 검증 실패 시 자동으로 422 응답 반환

**인용**:
> "Form request classes are custom request classes that encapsulate their own validation and authorization logic."

### 2. Resource (Response DTO)

**공식 문서**: [Laravel Eloquent - API Resources](https://laravel.com/docs/11.x/eloquent-resources)

**주요 내용**:
- Eloquent 모델과 JSON 응답 사이의 변환 계층
- `toArray()` 메서드로 응답 형식 제어
- `ResourceCollection`으로 컬렉션 처리
- `with()` 메서드로 메타데이터 추가

**인용**:
> "When building APIs, you may need a transformation layer that sits between your Eloquent models and the JSON responses that are actually returned to your application's users."

### 3. Domain DTO

**공식 문서**: 명시적 언급 없음

**커뮤니티 패턴**:
- Domain DTO는 Laravel 공식 문서에 명시적으로 포함되어 있지 않음
- 하지만 커뮤니티에서 널리 사용되는 패턴
- `spatie/laravel-data` 같은 패키지가 지원
- Clean Architecture / Layered Architecture 패턴의 일부

---

## 실제 구현 예시

### Controller에서의 사용

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\Template\StoreTemplateRequest;
use App\Http\Requests\Template\DeleteTemplateRequest;
use App\Http\Resources\Template\TemplateCollection;
use App\Http\Resources\Template\TemplateSaveResponseResource;
use App\Http\Resources\Template\TemplateDeleteResponseResource;
use App\Dto\Template\TemplateDto;
use App\Services\TemplateService;

class TemplateController extends Controller
{
    public function __construct(
        private TemplateService $templateService
    ) {}

    /**
     * GET /api/kickstart/templates
     * 템플릿 목록 조회
     */
    public function handlerGet(GetTemplateRequest $request): JsonResponse
    {
        // Service에서 Domain DTO 배열 반환
        $templateDtos = $this->templateService->getAll();
        
        // Response DTO로 변환
        return TemplateCollection::make($templateDtos)->response();
    }

    /**
     * POST /api/kickstart/templates
     * 템플릿 저장 (생성/수정)
     */
    public function handlerPost(StoreTemplateRequest $request): JsonResponse
    {
        // 1. FormRequest에서 Domain DTO로 변환
        $templateDto = $request->toDto();
        
        // 2. Service에서 비즈니스 로직 처리
        $result = $this->templateService->save($templateDto);
        
        // 3. Response DTO로 변환하여 반환
        return TemplateSaveResponseResource::make([
            'isNew' => $result['isNew'],
            'template' => $result['template'],
        ])->response();
    }

    /**
     * DELETE /api/kickstart/templates?name=xxx
     * 템플릿 삭제
     */
    public function handlerDelete(DeleteTemplateRequest $request): JsonResponse
    {
        $name = $request->validated()['name'];
        
        $this->templateService->delete($name);
        
        return TemplateDeleteResponseResource::make([
            'name' => $name,
        ])->response();
    }
}
```

### Service Layer 예시

```php
<?php

namespace App\Services;

use App\Dto\Template\TemplateDto;
use Illuminate\Support\Facades\Storage;

class TemplateService
{
    /**
     * Domain DTO를 받아서 처리
     */
    public function save(TemplateDto $templateDto): array
    {
        // Domain DTO의 불변성 보장
        // 비즈니스 로직 처리
        
        $data = $templateDto->toArray();
        $isNew = !Storage::exists($this->getTemplatePath($templateDto->name));
        
        // 저장 로직...
        
        // Domain DTO 반환
        return [
            'isNew' => $isNew,
            'template' => TemplateDto::fromArray($savedData),
        ];
    }

    /**
     * Domain DTO 배열 반환
     */
    public function getAll(): array
    {
        $templates = Storage::files($this->getTemplatesDir());
        
        return array_map(
            fn($file) => TemplateDto::fromArray(json_decode(Storage::get($file), true)),
            $templates
        );
    }
}
```

---

## 각 계층의 책임 분리

### Request DTO (FormRequest)의 책임

✅ **해야 할 것**:
- HTTP 요청 검증 (타입, 길이, 필수 여부)
- 권한 체크
- 입력 데이터 기본 검증

❌ **하지 말아야 할 것**:
- 비즈니스 로직 검증 (도메인 규칙)
- 데이터 정규화 (Domain DTO에서 수행)
- 응답 형식 정의

### Domain DTO의 책임

✅ **해야 할 것**:
- 도메인 불변성 검증 (정책 검증)
- 데이터 정규화 (타입 변환, 기본값)
- 비즈니스 로직 계층 간 데이터 전달

❌ **하지 말아야 할 것**:
- HTTP 요청 검증 (FormRequest에서 수행)
- 응답 형식 정의 (Resource에서 수행)
- 데이터베이스 접근

### Response DTO (Resource)의 책임

✅ **해야 할 것**:
- 응답 데이터 포맷 변환
- 보안 필드 제외
- 메타데이터 추가

❌ **하지 말아야 할 것**:
- 비즈니스 로직 처리
- 데이터 검증
- 데이터 정규화

---

## 장점 및 효과

### 1. 책임 분리 (Separation of Concerns)

**Laravel 공식 문서 인용**:
> "Form request classes are custom request classes that encapsulate their own validation and authorization logic." ([Laravel Docs](https://laravel.com/docs/11.x/validation#form-request-validation))

각 계층이 명확한 책임을 가짐:
- **FormRequest**: HTTP 검증
- **Domain DTO**: 도메인 불변성
- **Resource**: 응답 변환

### 2. 타입 안정성 (Type Safety)

Domain DTO를 통해 타입 안정성 확보:
```php
// Service 메서드 시그니처가 명확함
public function save(TemplateDto $templateDto): array
{
    // $templateDto는 항상 유효한 상태
}
```

### 3. 재사용성 (Reusability)

Domain DTO는 여러 컨텍스트에서 재사용 가능:
- API 요청
- CLI 명령어
- Queue Job
- 테스트

### 4. 유지보수성 (Maintainability)

변경 시 영향 범위가 명확:
- 검증 규칙 변경 → FormRequest만 수정
- 응답 형식 변경 → Resource만 수정
- 도메인 규칙 변경 → Domain DTO만 수정

### 5. 테스트 용이성 (Testability)

각 계층을 독립적으로 테스트 가능:
```php
// Domain DTO 테스트
$dto = TemplateDto::fromArray($data);
$this->assertInstanceOf(TemplateDto::class, $dto);

// FormRequest 테스트
$request = StoreTemplateRequest::create('/templates', 'POST', $data);
$request->validateResolved();
$this->assertTrue($request->authorize());
```

---

## 요약

### 데이터 흐름 요약

1. **Client Request** → HTTP 요청 전송
2. **FormRequest** → HTTP 요청 검증
3. **Domain DTO** → 정규화 및 정책 검증
4. **Service Layer** → 비즈니스 로직 처리
5. **Domain DTO** → 처리 결과 (Domain DTO)
6. **Resource** → 응답 데이터 변환
7. **JSON Response** → 클라이언트로 전송

### 각 계층의 핵심 역할

| 계층 | 역할 | Laravel 공식 지원 |
|------|------|------------------|
| **Request DTO** | HTTP 요청 검증 | ✅ FormRequest |
| **Domain DTO** | 도메인 불변성 보장 | ❌ 커뮤니티 패턴 |
| **Response DTO** | 응답 데이터 변환 | ✅ Resource |

### Laravel 공식 문서 출처

1. **FormRequest**: [Laravel Validation - Form Request Validation](https://laravel.com/docs/11.x/validation#form-request-validation)
2. **Resource**: [Laravel Eloquent - API Resources](https://laravel.com/docs/11.x/eloquent-resources)
3. **Domain DTO**: 공식 문서 없음 (커뮤니티 패턴)

---

## 참고 자료

- [Laravel Validation Documentation](https://laravel.com/docs/11.x/validation)
- [Laravel API Resources Documentation](https://laravel.com/docs/11.x/eloquent-resources)
- [Laravel HTTP Requests Documentation](https://laravel.com/docs/11.x/requests)

---

**작성일**: 2025-01-15  
**프로젝트**: autoInstall  
**Laravel 버전**: 11.x

