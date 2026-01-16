<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RockyLinux Auto Install Manager</title>
    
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
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            max-width: 900px;
            width: 100%;
        }
        
        .menu-card {
            background: var(--bg-card);
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 3rem 2rem;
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
            font-size: 4rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .menu-card-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .menu-card-description {
            color: var(--text-secondary);
            font-size: 1rem;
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
                <span class="logo-text">RockyLinux Auto Install Manager</span>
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
            <h1>Auto Install Manager</h1>
            <p>서버 자동 설치 설정을 관리합니다</p>
        </div>

        <div class="main-menu-container">
            <div class="menu-cards">
                <!-- KickStart -->
                <a href="/kickstart" class="menu-card animate-in delay-1">
                    <span class="menu-card-icon">⚙️</span>
                    <div class="menu-card-title">KickStart</div>
                    <div class="menu-card-description">
                        Kickstart 설정을 관리합니다<br>
                        파티션, 패키지, 네트워크, 계정 정보를 구성할 수 있습니다
                    </div>
                </a>

                <!-- AutoInstall -->
                <a href="#" class="menu-card animate-in delay-2" onclick="event.preventDefault(); alert('AutoInstall 기능은 준비 중입니다.');">
                    <span class="menu-card-icon">🚀</span>
                    <div class="menu-card-title">AutoInstall</div>
                    <div class="menu-card-description">
                        자동 설치 설정을 관리합니다
                    </div>
                    <span class="menu-card-todo">TODO</span>
                </a>
            </div>
        </div>
    </main>
</body>
</html>

