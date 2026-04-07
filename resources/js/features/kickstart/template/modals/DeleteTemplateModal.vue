<script setup>
import { computed } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'
import { useToastTemplateResult } from '@/composables/useToastTemplateResult'

const ui = useUiStore()
const templateStore = useTemplateStore()
const { showDeleteSuccess, showError } = useToastTemplateResult()

const currentTemplate = computed(() => templateStore.currentTemplate)

function close() {
    ui.close('deleteTemplate')
}

async function handleDelete() {
    const target = currentTemplate.value
    if (!templateStore.currentId) return
    try {
        await templateStore.deleteTemplate(templateStore.currentId)
        close()
        showDeleteSuccess(target)
    } catch (e) {
        showError(templateStore.error ?? e?.message)
        // templateStore.error에 메시지 설정됨, 모달은 유지
    }
}
</script>

<template>
    <div
        class="modal-overlay"
        :class="{ active: ui.modals.deleteTemplate }">
        <div class="modal modal-sm">
            <div class="modal-header modal-header-danger">
                <h3>⚠️ 템플릿 삭제</h3>
                <button class="modal-close" type="button" @click="close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="confirm-content">
                    <div class="confirm-icon">🗑️</div>
                    <p class="confirm-message">
                        <strong>{{ currentTemplate?.name ?? currentTemplate?.templateId ?? '이 템플릿' }}</strong>을(를) 삭제하시겠습니까?
                    </p>
                    <p class="confirm-warning">이 작업은 되돌릴 수 없습니다.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" @click="close">취소</button>
                <button
                    class="btn btn-danger"
                    type="button"
                    :disabled="templateStore.loading"
                    @click="handleDelete">
                    {{ templateStore.loading ? '삭제 중…' : '삭제' }}
                </button>
            </div>
        </div>
    </div>
</template>
