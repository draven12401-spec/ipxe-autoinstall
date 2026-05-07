<?php

namespace App\Http\Controllers;

use App\Services\TemplateService;
use App\Services\DeployService;
use App\Services\PreviewService;
use App\Http\Requests\Template\GetTemplateRequest;
use App\Http\Requests\Template\SaveTemplateRequest;
use App\Http\Requests\Template\UpdateTemplateRequest;
use App\Http\Requests\Template\DeployTemplateRequest;
use App\Http\Resources\Template\TemplateCollection;
use App\Http\Resources\Template\TemplateResource;
use App\Http\Resources\Template\TemplateSaveResponseResource;
use App\Http\Resources\Template\TemplateUpdateResponseResource;
use App\Http\Resources\Template\TemplateDeleteResponseResource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Kickstart Template API
 *
 * TemplateService : Template CRUD + Business Logic
 * DeployService : Deploy KickstartCode to Target Server
 * PreviewService : Response Kickstart PreviewCode to Web Client
 */
class TemplateController extends Controller
{
    /**
     * @param TemplateService $templateService 
     * @param DeployService $deployService 
     * @param PreviewService $previewService
     */
    public function __construct(
        private TemplateService $templateService,
        private DeployService $deployService,
        private PreviewService $previewService,
    ) {}


    public function findPage(GetTemplateRequest $request): JsonResponse
    {
        /** @var LengthAwarePaginator $paginator */
        $paginator = $this->templateService->findPage(
            $request->integer('page'),
            $request->integer('per_page')
        );

        return TemplateCollection::fromPaginator($paginator)->response();
    }

    /**
     * 저장된 모든 템플릿을 조회.
     *
     * TemplateService에서 TemplateDto[] 반환 → TemplateCollection으로 응답.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function findAll(Request $request): JsonResponse
    {
        $templates = $this->templateService->findAll();

        return (new TemplateCollection($templates))->response();
    } // findAll()

    /**
     * PK(templateId)로 템플릿을 조회.
     *
     * GET /api/kickstart/templates/{templateId}
     *
     * @param Request $request
     * @param string $templateId
     * @return JsonResponse
     */
    public function findById(Request $request, string $templateId): JsonResponse
    {
        $template = $this->templateService->findById($templateId);

        return TemplateResource::make($template)->response();
    } // findById()

    /**
     * 이름으로 템플릿을 삭제.
     *
     * TemplateService에서 삭제 처리 → TemplateDeleteResponseResource로 응답.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function delete(Request $request): JsonResponse
    {
        $name = $request->query('name');

        if (empty($name)) {
            return response()->json([
                'success' => false,
                'error' => 'Template name is required',
            ], 400);
        }

        $this->templateService->delete($name);

        return TemplateDeleteResponseResource::make(['name' => $name])->response();
    } // delete()

    /**
     * 템플릿 신규 생성.
     *
     * POST /api/kickstart/templates
     * templateId는 비어 있어야 함.
     *
     * @param SaveTemplateRequest $request
     * @return JsonResponse
     */
    public function create(SaveTemplateRequest $request): JsonResponse
    {
        $templateDto = $request->toDto();
        $result = $this->templateService->save($templateDto);

        return TemplateSaveResponseResource::make($result)->response();
    } // create()

    /**
     * 템플릿 수정.
     *
     * PUT /api/kickstart/templates/{templateId}
     * URL의 templateId로 수정. 
     * modifiedAt : Optimistic Lock 기준 시간
     *
     * @param UpdateTemplateRequest $request
     * @param string $templateId
     * @return JsonResponse
     */
    public function update(UpdateTemplateRequest $request, string $templateId): JsonResponse
    {
        $this->templateService->findById($templateId);

        $lastKnownUpdatedAt = $this->templateService->parseLastKnownUpdateAt(
            $request->validated('modifiedAt')
        );
        $templateDto = $request->toDto($templateId);
        $result = $this->templateService->save($templateDto, $lastKnownUpdatedAt);

        return TemplateUpdateResponseResource::make($result)->response();
    } // update()

    /**
     * 템플릿 배포 (plain text 디스크 정보 수신).
     *
     * DeployService로 플레이스홀더(__OS_DISK__, __DATA_DISK__)를 실제 디스크 경로로 치환.
     *
     * @param DeployTemplateRequest $request
     * @return \Illuminate\Http\Response
     */
    public function deploy(DeployTemplateRequest $request)
    {
        $deployTargetPayload = $request->getContent();

        Log::debug('deploy: Install target payload length: ' . strlen($deployTargetPayload));

        $deployKickstartCode = $this->deployService->createDeployKickstartCode($deployTargetPayload);

        return response($deployKickstartCode, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    } // deploy()

    /**
     * 템플릿 프리뷰 코드 조회.
     *
     * Web client에 Placeholder(__OS_DISK__, __DATA_DISK__)를 포함한 preview KickstartCode 반환.
     *
     * @param Request $request
     * @param string $templateId
     * @return Response
     */
    public function preview(Request $request, string $templateId): Response
    {
        $section = $request->query('section', 'all');
        $previewCode = $this->previewService->preview($templateId, $section);

        return response($previewCode, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    } // preview()

} // TemplateController