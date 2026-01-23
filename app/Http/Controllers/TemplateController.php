<?php

namespace App\Http\Controllers;

use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use App\Services\TemplateService;
use App\Services\RenderService;
use App\Http\Requests\Template\SaveTemplateRequest;
use App\Http\Requests\Template\UpdateTemplateRequest;
use App\Http\Requests\Template\RenderTemplateRequest;
use App\Http\Resources\Template\TemplateCollection;
use App\Http\Resources\Template\TemplateResource;
use App\Http\Resources\Template\TemplateSaveResponseResource;
use App\Http\Resources\Template\TemplateUpdateResponseResource;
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
    public function handlerGetAllList(Request $request): JsonResponse
    {
        $templates = $this->templateService->findAll();
        
        return (new TemplateCollection($templates))->response();
    }

    /**
     * templateId로 템플릿 조회
     * 
     * GET /api/kickstart/templates/{templateId}
     * 
     * @param Request $request
     * @param string $templateId
     * @return JsonResponse
     */
    public function handlerGetById(Request $request, string $templateId): JsonResponse
    {
        $template = $this->templateService->findById($templateId);
        
        return TemplateResource::make($template)->response();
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
     * 템플릿 신규 생성
     * 
     * POST /api/kickstart/templates
     * templateId가 없어야 함
     * 
     * @param SaveTemplateRequest $request
     * @return JsonResponse
     */
    public function handlerSave(SaveTemplateRequest $request): JsonResponse
    {
        $templateDto = $request->toDto();
        $result = $this->templateService->save($templateDto);
        
        return TemplateSaveResponseResource::make($result)->response();
    }

    /**
     * 템플릿 수정
     * 
     * PUT /api/kickstart/templates/{templateId}
     * URL의 templateId를 사용하여 템플릿 수정
     * 
     * @param UpdateTemplateRequest $request
     * @param string $templateId
     * @return JsonResponse
     */
    public function handlerUpdate(UpdateTemplateRequest $request, string $templateId): JsonResponse
    {
        $this->templateService->findById($templateId);
        
        // DTO 생성 및 저장
        $templateDto = $request->toDto($templateId);
        $result = $this->templateService->save($templateDto);
        
        return TemplateUpdateResponseResource::make($result)->response();
    }
}