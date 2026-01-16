<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KickStart Manager</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    @vite(['resources/css/app.css'])
    <style>
        .main-menu-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 120px);
            padding: 2rem;
        }
        
        .menu-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            width: 100%;
        }
        
        .menu-card {
            background: var(--bg-card);
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 2.5rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
            position: relative;
            overflow: hidden;
        }
        
        .menu-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 212, 170, 0.1), rgba(0, 168, 232, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .menu-card:hover {
            border-color: var(--accent-primary);
            transform: translateY(-5px);
            box-shadow: var(--shadow-glow);
        }
        
        .menu-card:hover::before {
            opacity: 1;
        }
        
        .menu-card-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .menu-card-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .menu-card-description {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-top: 1rem;
        }
        
        .menu-card-todo {
            display: inline-block;
            background: var(--accent-warning);
            color: var(--bg-primary);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 1rem;
        }
        
        .page-title {
            text-align: center;
            padding: 2rem 0;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .page-title p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            text-decoration: none;
            margin-bottom: 2rem;
            transition: color 0.3s ease;
        }
        
        .back-link:hover {
            color: var(--accent-primary);
        }
    </style>
</head>
<body>
    <!-- ============================================
         Header
         ============================================ -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">🐧</div>
                <span class="logo-text">KickStart Manager</span>
            </div>
            <div class="header-status">
                <span class="status-dot"></span>
                <span>PXE Server Online</span>
            </div>
        </div>
    </header>

    <!-- ============================================
         Main Content
         ============================================ -->
    <main class="container">
        <div class="page-title animate-in">
            <a href="/" class="back-link">← 메인 메뉴로 돌아가기</a>
            <h1>KickStart 설정</h1>
            <p>Kickstart 구성 요소를 선택하여 관리합니다</p>
        </div>

        <div class="main-menu-container">
            <div class="menu-cards">
                <!-- 설치 패키지 -->
                <a href="#" class="menu-card animate-in delay-1" onclick="event.preventDefault(); alert('설치 패키지 관리 기능은 준비 중입니다.');">
                    <span class="menu-card-icon">📦</span>
                    <div class="menu-card-title">설치 패키지</div>
                    <div class="menu-card-description">
                        설치할 패키지 목록을 관리합니다
                    </div>
                    <span class="menu-card-todo">TODO</span>
                </a>

                <!-- 파티션 -->
                <a href="/kickstart/partition" class="menu-card animate-in delay-2">
                    <span class="menu-card-icon">💾</span>
                    <div class="menu-card-title">파티션</div>
                    <div class="menu-card-description">
                        디스크 파티션 템플릿을 관리합니다<br>
                        OS 디스크 및 Data 디스크 파티션을 구성할 수 있습니다
                    </div>
                </a>

                <!-- 네트워크 -->
                <a href="#" class="menu-card animate-in delay-3" onclick="event.preventDefault(); alert('네트워크 설정 기능은 준비 중입니다.');">
                    <span class="menu-card-icon">🌐</span>
                    <div class="menu-card-title">네트워크</div>
                    <div class="menu-card-description">
                        네트워크 설정을 관리합니다
                    </div>
                    <span class="menu-card-todo">TODO</span>
                </a>

                <!-- 계정 정보 -->
                <a href="#" class="menu-card animate-in delay-4" onclick="event.preventDefault(); alert('계정 정보 관리 기능은 준비 중입니다.');">
                    <span class="menu-card-icon">👤</span>
                    <div class="menu-card-title">계정 정보</div>
                    <div class="menu-card-description">
                        사용자 계정 및 루트 비밀번호를 설정합니다
                    </div>
                    <span class="menu-card-todo">TODO</span>
                </a>
            </div>
        </div>
    </main>
</body>
</html>

