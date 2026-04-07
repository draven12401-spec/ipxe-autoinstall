<script setup>
import { computed } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'
import { usePartitionStore } from '@/stores/partitionStore'
import { useToastTemplateResult } from '@/composables/useToastTemplateResult'

const uiStore = useUiStore()
const templateStore = useTemplateStore()
const partitionStore = usePartitionStore()
const { showUpdateSuccess, showError } = useToastTemplateResult()

// 현재 선택된 템플릿의 이름/태그를 양방향 바인딩
const templateName = computed({
    get() {
        return templateStore.currentTemplate?.name ?? ''
    },
    set(value) {
        if (!templateStore.currentId) return
        templateStore.updateLocalTemplate(templateStore.currentId, { name: value })
    },
})

const templateTag = computed({
    get() {
        return templateStore.currentTemplate?.tag ?? 'db'
    },
    set(value) {
        if (!templateStore.currentId) return
        templateStore.updateLocalTemplate(templateStore.currentId, { tag: value })
    },
})

function handleReset() {
    if (!templateStore.currentTemplate) return
    if (!window.confirm('템플릿을 초기화하시겠습니까?')) return

    // 마지막으로 저장된 템플릿 기준으로 파티션/관련 상태 초기화
    partitionStore.loadFromTemplate(templateStore.currentTemplate)
    templateStore.dirty = false
    partitionStore.dirty = false
}

async function handleSave() {
    if (!templateStore.currentId) return

    try {
        const before = templateStore.currentTemplate
        const currentId = templateStore.currentId
        await templateStore.updateTemplate()

        // 서버 저장 완료 후 목록/프리뷰를 다시 불러와 화면 상태를 동기화
        await templateStore.fetchItems()
        if (currentId) {
            await templateStore.selectTemplate(currentId)
            if (templateStore.currentTemplate) {
                partitionStore.loadFromTemplate(templateStore.currentTemplate)
                showUpdateSuccess(templateStore.currentTemplate)
            } else if (before) {
                showUpdateSuccess(before)
            }
        }
    } catch (e) {
        showError(templateStore.error ?? e?.message)
        // templateStore.error에 메시지 설정됨, 카드 자체는 유지
    }
}
</script>

<template>
    <div class="card animate-in delay-2">
        <div class="card-header">
            <h2 class="card-title">
                <span>✏️</span>
                템플릿 편집
            </h2>
        </div>
        <div class="card-body">
            <!-- 메타 영역: 이름/태그 편집 또는 "편집 중: 이름 + 템플릿 관리로 이동" 등 슬롯으로 교체 가능 -->
            <slot name="templateMeta">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">템플릿 이름</label>
                        <input
                            v-model="templateName"
                            type="text"
                            class="form-input"
                            id="templateName"
                            placeholder="예시: 2025-12-31-DB#1"
                            :disabled="!uiStore.canEditTemplateMeta || !templateStore.currentId">
                    </div>
                    <div class="form-group">
                        <label class="form-label">서버 Tag</label>
                        <select
                            v-model="templateTag"
                            class="form-input form-select"
                            id="templateType"
                            :disabled="!uiStore.canEditTemplateMeta || !templateStore.currentId">
                            <option value="db">Database</option>
                            <option value="web">Web Server</option>
                            <option value="app">Application</option>
                        </select>
                    </div>
                </div>
            </slot>

            <!-- Partition --> 
            <slot name="partitionTip" />
            <slot name="VolumeGroupSection" />
            <slot name="osDiskSection" />
            <slot name="dataDiskSection" />

            <!-- Packages page sections -->
            <slot name="EnvironmentSection" />
            <slot name="GroupsSection" />
            <slot name="PackagesSection" />

            <!-- KickStart Code Preview -->
            <slot name="ksCodePreview" />

            <!-- Action Buttons -->
            <div class="action-row">
                <button
                    class="btn btn-secondary"
                    type="button"
                    @click="handleReset">
                    <span>🔄</span> 초기화
                </button>
                <button
                    class="btn btn-primary"
                    type="button"
                    :disabled="templateStore.loading || !templateStore.currentId"
                    @click="handleSave">
                    <span>💾</span>
                    {{ templateStore.loading ? '저장 중…' : '템플릿 저장' }}
                </button>
            </div>

            <slot />
        </div> <!-- <div class="card-body"> -->
    </div> 
</template>
