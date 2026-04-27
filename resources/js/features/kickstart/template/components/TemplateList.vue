<script setup>
import { useRoute } from 'vue-router'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'

const route = useRoute()
const ui = useUiStore()
const templateStore = useTemplateStore()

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

function openDeleteModal(item) {
    templateStore.setCurrentId(item.templateId)
    ui.open('deleteTemplate')
}
</script>

<template>
    <div class="card animate-in delay-1">
        <div class="card-header">
            <h2 class="card-title">
                <span>📁</span>
                템플릿 목록
                <span class="count-badge">{{ templateStore.items.length }}</span>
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
    </div>
</template>
