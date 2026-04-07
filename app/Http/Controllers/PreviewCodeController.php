<?php

namespace App\Http\Controllers;

use App\Exceptions\TemplateNotFoundException;
use App\Exceptions\TemplateStorageException;
use App\Services\TemplateService;
use App\Services\PreviewCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PreviewCodeController extends Controller
{
    public function __construct(
        private PreviewCodeService $previewCodeService
    ) {}

    // Web client (placeholder : __OS_DISK__, __DATA_DISK__)
    public function preview(Request $request,string $templateId): Response
    {
        $section = $request->query('section','all');
        $previewCode = $this->previewCodeService->preview($templateId, $section);

        return response($previewCode, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

