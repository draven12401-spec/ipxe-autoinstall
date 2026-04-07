<!-- ManageVgModal.vue -->
<script setup>
import { ref } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { usePartitionStore } from '@/stores/partitionStore'
import { useToastConfirmDelete } from '@/composables/useToastConfirmDelete'

const ui = useUiStore()
const partitionStore = usePartitionStore()

const newVgName = ref('')

const { requestDelete: requestDeleteVg } = useToastConfirmDelete({
    ui,
    onConfirm: ({ vgName }) => {
        partitionStore.removeVolumeGroup(vgName)
    },
    buildMessage: (phase, { vgName }) => {
        const vg = partitionStore.vgNamesInModal.find(v => v.name === vgName)
        const usageCount = vg?.usageCount ?? 0

        if (phase === 'pending') {
            const baseText =
                usageCount > 0
                    ? `"${vgName}"을 삭제하면 해당 VG를 사용하는 ${usageCount}개의 파티션들도 자동으로 삭제됩니다. 한 번 더 누르면 계속합니다.`
                    : `"${vgName}"을 삭제하려면 한 번 더 누르세요.`

            return {
                text: baseText,
                type: 'info',
                icon: '⚠️',
                duration: 4000,
            }
        }

        return {
            text:
                usageCount > 0
                    ? `"${vgName}" 및 관련 파티션들이 삭제되었어요`
                    : `"${vgName}"이 삭제되었어요`,
            type: 'success',
            icon: '🗑️',
        }
    },
})

function addVolumeGroup() {
    if (newVgName.value.trim()) {
        partitionStore.addVolumeGroup(newVgName.value.trim())
        newVgName.value = '' // Input Initialize
    }
}

function deleteVolumeGroup(vgName) {
    requestDeleteVg(vgName, { vgName })
}

function close() {
    ui.close('manageVg')
}
</script>

<template>
    <div class="modal-overlay" 
         :class="{ active: ui.modals.manageVg }"
         id="vgModalOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 id="vgModalTitle">📦 Volume Group 관리</h3>
                <button class="modal-close" @click="close">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-description">VG를 추가하면 파티션 할당 시 선택할 수 있습니다. PV는 VG 이름 기반으로 자동 생성됩니다.</p>
                
                <!-- Add VG Form -->
                <div class="vg-add-form">
                    <input 
                        v-model="newVgName"
                        @keyup.enter="addVolumeGroup"
                        type="text" 
                        class="form-input" 
                        id="newVgName" 
                        placeholder="VG 이름 (예: vg-app)"
                    >
                    <button class="btn btn-primary btn-sm" @click="addVolumeGroup">추가</button>
                </div>

                <!-- VG List -->
                <div class="vg-list-section">
                    <div class="vg-list-title">목록</div>
                    
                    <div class="vg-list" id="vgList">
                        <div 
                            v-for="vg in partitionStore.vgNamesInModal"
                            :key="vg.name"
                            class="vg-list-item"
                        >
                            <span class="vg-list-item-name">{{ vg.name }}</span>
                            <button 
                                class="btn btn-danger btn-xs" 
                                @click="deleteVolumeGroup(vg.name)"
                            >
                                삭제
                            </button>
                        </div>

                        <div 
                            v-if="partitionStore.vgNamesInModal.length === 0"
                            class="vg-list-empty"
                        >
                            등록된 VG가 없습니다.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" @click="close">닫기</button>
            </div>
        </div>
    </div>
</template>
