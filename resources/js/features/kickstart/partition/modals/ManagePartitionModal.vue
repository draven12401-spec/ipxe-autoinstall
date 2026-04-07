<script setup>
import { ref, watch, computed, reactive } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { usePartitionStore } from '@/stores/partitionStore'

const ui = useUiStore()
const partitionStore = usePartitionStore()

// 상수: 알려진 마운트 포인트 목록
const KNOWN_MOUNT_POINTS = new Set([
    '/', '/boot', '/boot/efi', '/home', '/var', '/var/log',
    '/tmp', '/opt', '/srv', '/data', 'swap'
])

const disk = computed(() => ui.modalContext?.disk)
const onDisk = computed(() => {
    return disk.value === 'data' ? '__DATA_DISK__' : '__OS_DISK__'
})

const partitionId = computed(() => ui.modalContext?.partitionId)  
const isEditMode = computed(() => !!partitionId.value)            
const submitButtonText = computed(() => isEditMode.value ? '수정' : '추가')
const modalTitle = computed(() => `📁 파티션 ${isEditMode.value ? '수정' : '추가'}`)
const vgOptions = computed(() => partitionStore.vgNamesInModal)
const showLvNameInput = computed(() => partitionForm.vgName !== 'standard')

const partitionForm = reactive({
    mountPoint: '',
    customMountPoint: '',
    size: 1024,
    isGrow: false,
    fsType: 'xfs',
    vgName: 'standard',
    lvName: ''
})

const finalMountPoint = computed(() => {
    if (partitionForm.mountPoint === 'custom' || !partitionForm.mountPoint) {
        return partitionForm.customMountPoint.trim()
    }
    return partitionForm.mountPoint
})

// vgName 변경 시 lvName 초기화 (기존 watch)
watch(() => partitionForm.vgName, (v) => {
    if (v === 'standard') partitionForm.lvName = ''
})

// 폼 초기화 함수
function resetForm() {
    Object.assign(partitionForm, {
        mountPoint: '',
        customMountPoint: '',
        size: 1024,
        isGrow: false,
        fsType: 'xfs',
        vgName: 'standard',
        lvName: ''
    })
}

// 파티션 데이터로 폼 채우기
function hydrateFormFromPartition(partition) {
    const mp = partition.mountPoint ?? ''

    Object.assign(partitionForm, {
        mountPoint: KNOWN_MOUNT_POINTS.has(mp) ? mp : (mp ? 'custom' : ''),
        customMountPoint: KNOWN_MOUNT_POINTS.has(mp) ? '' : mp,
        size: partition.size ?? 1024,
        isGrow: !!partition.isGrow,
        fsType: partition.fileSystem ?? 'xfs',
        vgName: partition.vgName ?? 'standard',
        lvName: partition.lvName ?? ''
    })
}

// 모달 컨텍스트 변경 감지 
watch(
    () => ui.modalContext,
    (context) => {
        if (!context) return  // 모달이 닫힐 때
        
        resetForm()  // 항상 초기화
        
        if (context.partitionId) {
            // 수정 모드: 파티션 찾아서 폼 채우기
            const partition = partitionStore.items.find(
                p => p.partitionId === context.partitionId
            )
            if (partition) {
                hydrateFormFromPartition(partition)
            }
        } // if (context.partitionId) 
    }
)

function createPartitionDto() {
    return {
        onDisk: onDisk.value,
        mountPoint: finalMountPoint.value,
        size: partitionForm.isGrow ? 0 : partitionForm.size,
        isGrow: partitionForm.isGrow,
        fileSystem: partitionForm.fsType,
        vgName: partitionForm.vgName === 'standard' ? null : partitionForm.vgName,
        lvName: partitionForm.vgName === 'standard' ? null : partitionForm.lvName,
    }
}

function savePartition() {
    const partitionDto = createPartitionDto()

    if (isEditMode.value) {
        const index = partitionStore.items.findIndex(
            p => p.partitionId === partitionId.value
        )

        if (index === -1) {
            ui.showToast('수정할 파티션을 찾지 못했어요', { type: 'error', icon: '⚠️' })
            return
        }
        partitionStore.updatePartition(index, partitionDto) 
    } else {
        partitionStore.addPartition(partitionDto)
    }
    
    ui.close('managePartition')
}

function close() {
    ui.close('managePartition')
}
</script>

<template>
    <div class="modal-overlay" 
         :class="{ active: ui.modals.managePartition }"
         id="partitionModalOverlay">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 id="partitionModalTitle">{{ modalTitle }}</h3>
                <button class="modal-close" @click="close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">마운트 포인트</label>
                    <div class="mount-input-group">
                        <select v-model="partitionForm.mountPoint" class="form-input form-select">
                            <option value="">-- 선택 또는 직접 입력 --</option>
                            <option value="/">/</option>
                            <option value="/boot">/boot</option>
                            <option value="/boot/efi">/boot/efi</option>
                            <option value="/home">/home</option>
                            <option value="/var">/var</option>
                            <option value="/var/log">/var/log</option>
                            <option value="/tmp">/tmp</option>
                            <option value="/opt">/opt</option>
                            <option value="/srv">/srv</option>
                            <option value="/data">/data</option>
                            <option value="swap">swap</option>
                            <option value="custom">✏️ 직접 입력...</option>
                        </select>
                        <input :class="{ show: partitionForm.mountPoint === 'custom' || !partitionForm.mountPoint }"
                               v-model="partitionForm.customMountPoint" 
                               type="text" 
                               class="form-input" 
                               placeholder="예: /mydata, /app">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">할당 방식</label>
                    <select v-model="partitionForm.vgName" class="form-input form-select">
                        <option value="standard">Standard (일반 파티션)</option>
                        <option 
                            v-for="vg in vgOptions"
                            :key="vg.name"
                            :value="vg.name">
                            {{ vg.name }} 
                        </option>
                    </select>
                </div>
                
                <div class="form-group" v-if="showLvNameInput">
                    <label class="form-label">LV 이름</label>
                    <input v-model="partitionForm.lvName" type="text" class="form-input" placeholder="예: home, var">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">크기</label>
                        <div class="size-input-modal">
                            <input v-model.number="partitionForm.size" type="number" class="form-input" id="newPartSize" placeholder="1024">
                            <span class="size-unit">MB</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <label class="checkbox-inline">
                            <input v-model="partitionForm.isGrow" type="checkbox"> 나머지 전부 (--grow)
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">파일시스템</label>
                    <select v-model="partitionForm.fsType" class="form-input form-select">
                        <option value="xfs">xfs</option>
                        <option value="ext4">ext4</option>
                        <option value="swap">swap</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="partitionModalSubmit" @click="savePartition">{{ submitButtonText }}</button>
            </div>
        </div>
    </div>
</template>