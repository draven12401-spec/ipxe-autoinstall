<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'

const route = useRoute()
const ui = useUiStore()
const templateStore = useTemplateStore()
const FIXED_PER_PAGE = 5

const pagination = computed(() => templateStore.pagination ?? {})
const totalCount = computed(() => pagination.value.total ?? 0)
const currentPage = computed(() => pagination.value.current_page ?? 1)
const lastPage = computed(() => Math.max(1, pagination.value.last_page ?? 1))
const canGoPrev = computed(() => currentPage.value > 1 && !templateStore.loading)
const canGoNext = computed(() => currentPage.value < lastPage.value && !templateStore.loading)

// 페이지 번호가 너무 많을 때 UI가 길어지는 것을 막기 위해 현재 페이지 기준의 좁은 범위만 노출
const pageNumbers = computed(() => {
    const maxVisible = 5
    const totalPages = lastPage.value
    const current = currentPage.value
    const half = Math.floor(maxVisible / 2)

    let start = Math.max(1, current - half)
    let end = Math.min(totalPages, start + maxVisible - 1)

    if (end - start + 1 < maxVisible) {
        start = Math.max(1, end - maxVisible + 1)
    }

    const pages = []
    for (let page = start; page <= end; page += 1) {
        pages.push(page)
    }
    return pages
})

function formatDateTime(value) {
    if (!value) return '-'

    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return value

    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')

    return `${year}-${month}-${day} ${hours}:${minutes}`
}

/** /kickstart 일 때만 생성·삭제 버튼 표시, 그 외(파티션 등)는 "템플릿 관리로 이동"만 */
const isManageRoute = () => route.path === '/kickstart'

async function selectTemplate(item) {
    await templateStore.selectTemplate(item.templateId)
}

async function goToPage(page) {
    if (templateStore.loading) return
    if (page < 1 || page > lastPage.value) return
    if (page === currentPage.value) return
    await templateStore.fetchItems({
        page,
        perPage: FIXED_PER_PAGE,
    })
}

async function goPrevPage() {
    if (!canGoPrev.value) return
    await goToPage(currentPage.value - 1)
}

async function goNextPage() {
    if (!canGoNext.value) return
    await goToPage(currentPage.value + 1)
}

function openDeleteModal(item) {
    templateStore.setCurrentId(item.templateId)
    ui.open('deleteTemplate')
}
</script>

<template>
    <div class="card animate-in delay-1">
        <div class="card-header template-list-header">
            <h2 class="card-title template-list-title">
                <span>📁</span>
                템플릿 목록
                <span class="count-badge">{{ totalCount }}</span>
            </h2>
            <template v-if="isManageRoute()">
                <button class="btn btn-primary btn-sm" @click="ui.open('newTemplate')">+ 새 템플릿</button>
            </template>
            <template v-else>
                <router-link to="/kickstart" class="btn btn-secondary btn-sm template-manage-link">
                    템플릿 관리로 이동
                </router-link>
            </template>
        </div>
        <div class="card-body template-list">

            <div v-if="templateStore.error" class="template-list-state template-list-error">
                {{ templateStore.error }}
            </div>
            <div v-else-if="templateStore.loading" class="template-list-state">
                <span class="loading-spinner" aria-hidden="true" />
                <span>템플릿 목록을 불러오는 중...</span>
            </div>
            <div v-else-if="templateStore.items.length === 0 && totalCount === 0" class="template-list-state">
                등록된 템플릿이 없습니다.
            </div>
            <div v-else-if="templateStore.items.length === 0 && totalCount > 0" class="template-list-state">
                현재 페이지에 표시할 템플릿이 없습니다.
            </div>

            <div class="template-items">
                <div v-for="item in templateStore.items"
                    :key="item.templateId"
                    class="template-item"
                    :class="{ active: item.templateId === templateStore.currentId }"
                    @click="selectTemplate(item)">

                    <div class="template-header">
                        <span class="template-name">{{ item.name }}</span>

                        <div class="template-actions">
                            <span
                                class="template-badge"
                                :class="`badge-${item.tag || 'app'}`">
                                {{ String(item.tag || 'app').toUpperCase() }}
                            </span>
                        </div>

                        <button
                            v-if="isManageRoute()"
                            type="button"
                            class="btn-icon btn-delete btn-template-delete"
                            title="템플릿 삭제"
                            @click.stop="openDeleteModal(item)">
                            🗑️
                        </button>
                    </div>
                    <div class="template-meta">
                        <span>📅 생성: {{ formatDateTime(item.createdAt) }}</span>
                    </div>
                    <div class="template-meta">
                        <span>✏️ 수정: {{ formatDateTime(item.modifiedAt) }}</span>
                    </div>
                </div> <!-- v-for="item in templateStore.items" -->  
            </div>

            <div class="template-list-toolbar" v-if="totalCount > 0">
                <div class="template-list-meta">
                    총 {{ totalCount }}개
                    <span>({{ currentPage }} / {{ lastPage }} 페이지)</span>
                </div>
            </div>

            <div v-if="totalCount > 0" class="template-pagination template-pagination-bottom">
                <button
                    type="button"
                    class="btn btn-secondary btn-sm template-page-btn template-page-side-btn"
                    :disabled="!canGoPrev"
                    @click="goPrevPage">
                    이전
                </button>

                <button
                    v-for="page in pageNumbers"
                    :key="page"
                    type="button"
                    class="btn btn-sm template-page-btn"
                    :class="page === currentPage ? 'btn-primary' : 'btn-secondary'"
                    :disabled="templateStore.loading || page === currentPage"
                    @click="goToPage(page)">
                    {{ page }}
                </button>

                <button
                    type="button"
                    class="btn btn-secondary btn-sm template-page-btn template-page-side-btn"
                    :disabled="!canGoNext"
                    @click="goNextPage">
                    다음
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.template-list-header {
    gap: 1rem;
    flex-wrap: nowrap;
}

.template-list-title {
    margin-right: 0.75rem;
    font-size: 0.95rem;
    white-space: nowrap;
    flex-shrink: 0;
}

.template-manage-link {
    margin-left: auto;
    white-space: nowrap;
    font-size: 0.8rem;
    padding: 0.45rem 0.75rem;
}

.template-list {
    gap: 0.75rem;
    overflow: hidden;
    max-height: none;
}

.template-list-toolbar {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
}

.template-list-meta {
    font-size: 0.95rem;
    color: var(--text-secondary);
}

.template-list-state {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.loading-spinner {
    width: 0.9rem;
    height: 0.9rem;
    border: 2px solid rgba(45, 212, 191, 0.3);
    border-top-color: var(--accent-primary);
    border-radius: 50%;
    animation: template-spin 0.75s linear infinite;
}

.template-pagination {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: nowrap;
}

.template-pagination-bottom {
    margin-top: 0.5rem;
    justify-content: flex-start;
}

.template-page-btn {
    min-width: 2.05rem;
    padding: 0.35rem 0.42rem;
    font-size: 0.8rem;
    line-height: 1.1;
}

.template-page-side-btn {
    min-width: 2.6rem;
}

.template-items {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    flex: 1 1 auto;
    min-height: 0;
    max-height: calc(100vh - 420px);
    overflow-y: auto;
    padding-right: 0.2rem;
}

@keyframes template-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>
