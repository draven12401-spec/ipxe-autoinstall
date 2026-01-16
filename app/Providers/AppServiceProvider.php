<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Storage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // 템플릿 저장 디렉토리 초기화
        // storage/app/{directory} 디렉토리가 없으면 생성
        $templatesDir = config('templates.storage_directory');
        if (!Storage::exists($templatesDir)) {
            Storage::makeDirectory($templatesDir);
        }
    }
}
