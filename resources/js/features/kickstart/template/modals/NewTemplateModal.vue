<script setup>
import { ref } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'
import { usePartitionStore } from '@/stores/partitionStore'
import { useToastTemplateResult } from '@/composables/useToastTemplateResult'

const ui = useUiStore()
const templateStore = useTemplateStore()
const partitionStore = usePartitionStore()
const { showCreateSuccess, showError } = useToastTemplateResult()

const name = ref('')
const tag = ref('web')

function close() {
    ui.close('newTemplate')
}

async function handleCreate() {
    const payload = {
        name: name.value,
        tag: tag.value,
        hostname: null,
        rootPwd: null,
        // 새 템플릿은 기본적으로 파티션 없이 생성하고,
        // 이후 Partition 화면에서 개별적으로 구성하도록 한다.
        partitions: [],
    }
    try {
        const template = await templateStore.createTemplate(payload)
        partitionStore.loadFromTemplate(template)
        showCreateSuccess(template)
        close()
    } catch (e) {
        showError(templateStore.error ?? e?.message)
        // templateStore.error에 메시지 설정됨, 모달은 유지
    }
}
</script>

<template>
    <div
        class="modal-overlay"
        :class="{ active: ui.modals.newTemplate }">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3>📝 새 템플릿 생성</h3>
                <button class="modal-close" type="button" @click="close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">템플릿 이름</label>
                    <input
                        v-model="name"
                        type="text"
                        class="form-input"
                        placeholder="예: 2025-01-02-DB#1">
                </div>
                <div class="form-group">
                    <label class="form-label">서버 유형 (태그)</label>
                    <select v-model="tag" class="form-input form-select">
                        <option value="db">Database</option>
                        <option value="web">Web Server</option>
                        <option value="app">Application</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" @click="close">취소</button>

                <button
                    class="btn btn-primary"
                    type="button"
                    :disabled="templateStore.loading"
                    @click="handleCreate">
                    {{ templateStore.loading ? '생성 중…' : '생성' }}
                </button>
            </div>
        </div>
    </div>
</template>
