<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Templates Storage Configuration
    |--------------------------------------------------------------------------
    |
    | 템플릿 파일 저장 디렉토리 설정
    | storage/app/{directory} 경로에 저장됩니다.
    |
    */

    'storage_directory' => env('TEMPLATES_STORAGE_DIR', 'templates'),

    'pagination' => [
        'default_per_page' => (int) env('TEMPLATES_PAGINATION_PER_PAGE', 5),
        'min_per_page' => 1,
        'max_per_page' => 50,
    ],
];

