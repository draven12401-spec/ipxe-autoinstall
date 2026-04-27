<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $e)
    {
        // API 요청인 경우 JSON 응답 반환
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->renderJsonResponse($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * API 요청에 대한 JSON 응답 렌더링
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Illuminate\Http\JsonResponse
     */
    protected function renderJsonResponse(Request $request, Throwable $e)
    {
        // 템플릿 관련 커스텀 예외 처리
        if ($e instanceof TemplateAlreadyExistsException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], $e->getStatusCode());
        }

        if ($e instanceof TemplateNotFoundException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], $e->getStatusCode());
        }

        if ($e instanceof TemplateStorageException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], $e->getStatusCode());
        }

        if ($e instanceof TemplateException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], $e->getStatusCode());
        }

        // iPXE 메뉴 관련 커스텀 예외 처리
        if ($e instanceof RockyVersionNotFoundException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'debug' => [
                    'html_dir' => '/var/www/html',
                    'items_found' => []
                ]
            ], $e->getStatusCode());
        }

        if ($e instanceof TemplatesEmptyException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'debug' => [
                    'templates_dir' => config('templates.storage_directory'),
                    'template_files_count' => 0
                ]
            ], $e->getStatusCode());
        }

        if ($e instanceof IpxeMenuException) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], $e->getStatusCode());
        }

        // API 요청에서 ValidationException이 redirect로 빠지지 않게 JSON으로 고정
        if ($e instanceof ValidationException) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }

        // 그 외 예외는 부모 클래스가 처리
        return parent::render($request, $e);
    }
}
