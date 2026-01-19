<?php

namespace App\Http\Controllers;

use App\Exceptions\TemplateAlreadyExistsException;
use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use App\Services\TemplateService;
use App\Services\RenderService;
use App\Http\Requests\Template\StoreTemplateRequest;
use App\Http\Requests\Template\RenderTemplateRequest;
use App\Http\Resources\Template\TemplateResource;
use App\Http\Resources\Template\TemplateCollection;
use App\Http\Resources\Template\TemplateSaveResponseResource;
use App\Http\Resources\Template\TemplateDeleteResponseResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class TemplateController extends Controller
{
    public function __construct(
        private TemplateService $templateService,
        private RenderService $renderService,
    ) {}

    /**
     * 템플릿 목록 조회
     * 
     * Service에서 TemplateDto[] 반환 → TemplateCollection Resource로 응답
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handlerGet(Request $request): JsonResponse
    {
        $templates = $this->templateService->findAll();
        
        return (new TemplateCollection($templates))->response();
    }

    /**
     * @deprecated 라우트에서 handlerSaveTemplate을 직접 연결하도록 변경됨
     * 하위 호환성을 위해 유지 (action=render 쿼리 지원)
     * 
     * @note render 액션 호출 시 handlerRender는 RenderTemplateRequest를 기대하지만,
     *       런타임에서 Laravel이 자동으로 처리하므로 호환성 유지됨
     */
    public function handlerPost(Request $request): JsonResponse
    {
        $action = $request->query('action');

        if ($action === 'render') {
            // @phpstan-ignore-next-line - RenderTemplateRequest는 Request를 상속받으므로 런타임 호환
            return $this->handlerRender($request);
        }

        // 기존 방식으로 호출하는 클라이언트를 위한 폴백
        return $this->legacySaveTemplate($request);
    }

    /**
     * 레거시 저장 로직 (하위 호환성)
     * @deprecated 새 클라이언트는 handlerSaveTemplate 사용
     */
    private function legacySaveTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'tag' => 'nullable|string|in:db,web,app',
            'hostname' => 'nullable|string|max:255',
            'partitions' => 'nullable|array',
            'packages' => 'nullable|array',
            'network' => 'nullable|array',
            'rootPwd' => 'nullable|string',
        ]);

        $templateDto = \App\Dto\TemplateDto::fromArray($validated);
        $result = $this->templateService->save($templateDto);
        
        return TemplateSaveResponseResource::make($result)->response();
    }

    /**
     * 템플릿 렌더링 (plain text 디스크 정보 받아서 처리)
     * 
     * RenderService를 사용하여 플레이스홀더를 실제 디스크 경로로 치환
     * 
     * @param RenderTemplateRequest $request
     * @return \Illuminate\Http\Response
     */
    public function handlerRender(RenderTemplateRequest $request)
    {
        // 검증은 RenderTemplateRequest에서 자동 처리됨
        $rawInput = $request->getContent();

        Log::debug('handlerRender: Raw input length: ' . strlen($rawInput));
        
        $kickstartCode = $this->renderService->render($rawInput);

        return response($kickstartCode, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * 템플릿 삭제
     * 
     * Service에서 삭제 처리 → TemplateDeleteResponseResource로 응답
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
        
        $this->templateService->delete($name);
        
        return TemplateDeleteResponseResource::make(['name' => $name])->response();
    }

    /**
     * 템플릿 저장 (생성 또는 수정)
     * 
     * StoreTemplateRequest로 검증 → TemplateDto 변환 → Service 호출 → Resource 응답
     * 
     * @param StoreTemplateRequest $request
     * @return JsonResponse
     */
    public function handlerSaveTemplate(StoreTemplateRequest $request): JsonResponse
    {
        $templateDto = $request->toDto();
        $result = $this->templateService->save($templateDto);
        
        return TemplateSaveResponseResource::make($result)->response();
    }
}
