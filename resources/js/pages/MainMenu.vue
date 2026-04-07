<template>
    <div style="padding:24px">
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
                            Kickstart 파일을 작성합니다<br>
                            Rocky Linux
                        </div>
                    </a>

                    <!-- AutoInstall -->
                    <a href="#" class="menu-card animate-in delay-2" onclick="event.preventDefault(); alert('AutoInstall 기능은 준비 중입니다.');">
                        <span class="menu-card-icon">🚀</span>
                        <div class="menu-card-title">AutoInstall</div>
                        <div class="menu-card-description">
                            자동 설치 설정을 관리합니다<br>
                            Ubuntu
                        </div>
                        <span class="menu-card-todo">TODO</span>
                    </a>
                </div>
            </div>
        </main>
    </div>
</template>