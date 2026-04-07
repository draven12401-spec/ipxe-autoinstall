<script setup>
import { ref, onMounted } from 'vue'
import { useTemplateStore } from '@/stores/templateStore'

import TemplateList from '@/features/kickstart/template/components/TemplateList.vue'
import TemplateEditor from '@/features/kickstart/template/components/TemplateEditor.vue'
import KsCodePreview from '@/features/kickstart/template/components/KsCodePreview.vue'
import NewTemplateModal from '@/features/kickstart/template/modals/NewTemplateModal.vue'
import DeleteTemplateModal from '@/features/kickstart/template/modals/DeleteTemplateModal.vue'

const templateStore = useTemplateStore()
const activeSlide = ref(0) // 0: 설정 메뉴, 1: 템플릿 관리

onMounted(async () => {
    templateStore.setPreviewSection('all')
    await templateStore.fetchItems()
    const first = templateStore.items[0]
    if (first) {
        await templateStore.selectTemplate(first.templateId)
    }
})
</script>

<template>
    <div style="padding:24px">
        <main class="container">
            <!-- navbar: 현행 유지 -->
            <div class="page-title animate-in">
                <a href="/" class="back-link">← 메인 메뉴로 돌아가기</a>
                <h1>KickStart 설정</h1>
                <p>Kickstart 구성 요소를 선택하여 관리합니다</p>
            </div>

            <!-- 캐러셀: 두 Section 전환 (설정 메뉴 | 템플릿 관리) -->
            <div class="kickstart-carousel">
                <div class="kickstart-carousel-indicators">
                    <button
                        type="button"
                        class="carousel-indicator"
                        :class="{ active: activeSlide === 0 }"
                        @click="activeSlide = 0">
                        ⚙️ 설정 메뉴
                    </button>
                    <button
                        type="button"
                        class="carousel-indicator"
                        :class="{ active: activeSlide === 1 }"
                        @click="activeSlide = 1">
                        📁 템플릿 관리
                    </button>
                </div>

                <hr class="kickstart-carousel-divider" />

                <div class="kickstart-carousel-inner">
                    <!-- Section 1: 설치 패키지 / 파티션 / 네트워크 / 계정 정보 -->
                    <div
                        class="kickstart-carousel-slide"
                        :class="{ active: activeSlide === 0 }">
                        <div class="main-menu-container">
                            <div class="menu-cards">
                                <router-link to="/kickstart/packages" class="menu-card animate-in delay-1">
                                    <span class="menu-card-icon">📦</span>
                                    <div class="menu-card-title">설치 패키지</div>
                                    <div class="menu-card-description">설치할 패키지 목록을 관리합니다</div>
                                </router-link>
                                <router-link to="/kickstart/partition" class="menu-card animate-in delay-2">
                                    <span class="menu-card-icon">💾</span>
                                    <div class="menu-card-title">파티션</div>
                                    <div class="menu-card-description">
                                        디스크 파티션 템플릿을 관리합니다<br>
                                        OS 디스크 및 Data 디스크 파티션을 구성할 수 있습니다
                                    </div>
                                </router-link>
                                <a href="#" class="menu-card animate-in delay-3" @click.prevent="alert('네트워크 설정 기능은 준비 중입니다.')">
                                    <span class="menu-card-icon">🌐</span>
                                    <div class="menu-card-title">네트워크</div>
                                    <div class="menu-card-description">네트워크 설정을 관리합니다</div>
                                    <span class="menu-card-todo">TODO</span>
                                </a>
                                <a href="#" class="menu-card animate-in delay-4" @click.prevent="alert('계정 정보 관리 기능은 준비 중입니다.')">
                                    <span class="menu-card-icon">👤</span>
                                    <div class="menu-card-title">계정 정보</div>
                                    <div class="menu-card-description">사용자 계정 및 루트 비밀번호를 설정합니다</div>
                                    <span class="menu-card-todo">TODO</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: 템플릿 목록 + 편집 -->
                    <div
                        class="kickstart-carousel-slide"
                        :class="{ active: activeSlide === 1 }">
                        <div class="main-grid">
                            <TemplateList />
                            <TemplateEditor>
                                <template #ksCodePreview>
                                    <KsCodePreview />
                                </template>
                            </TemplateEditor>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <NewTemplateModal />
    <DeleteTemplateModal />
</template>
