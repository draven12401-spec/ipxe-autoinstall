<script setup>
import { setType, setLabel } from '../utils/partitionUi'
import { useToastConfirmDelete } from '@/composables/useToastConfirmDelete'

import { useUiStore } from '@/stores/uiStore'
import { usePartitionStore } from '@/stores/partitionStore'

const ui = useUiStore()
const partitionStore = usePartitionStore()

const { requestDelete: requestDeletePartition } = useToastConfirmDelete({
    ui,
    onConfirm: ({ partition }) => {
        partitionStore.removePartition(partition.partitionId)
    },
    buildMessage: (phase, { partition }) => {
        if (phase === 'pending') {
            return {
                text: `"${partition.mountPoint}" 파티션을 삭제하려면 한 번 더 눌러주세요`,
                type: 'info',
                icon: '⚠️',
                duration: 4000,
            }
        }
        return {
            text: `"${partition.mountPoint}" 파티션을 삭제했어요`,
            type: 'success',
            icon: '🗑️',
        }
    },
})

function handleDeleteClick(partition) {
    requestDeletePartition(partition.partitionId, { partition })
}
</script>

<template>
    <div class="disk-section">
        <div class="section-title">
            <h3>
                <span>📦</span>
                Data 디스크
            </h3>
            <div class="section-actions">
                <button class="btn btn-secondary btn-xs" @click="ui.open('managePartition',{ disk: 'data' })">+ 파티션 추가</button>
            </div>
        </div>

        <div>
            <!-- Tree Preview -->
            <div class="unified-tree" id="dataTreePreview">
                <div class="tree-line">
                    <span class="tree-icon">📦</span>
                    <span class="tree-var">__DATA_DISK__</span>
                </div>
                <div v-for="(partition, index) in partitionStore.dataPartitions"
                    :key="partition.partitionId"
                    class="tree-line indent-1">
                    <span class="tree-connector">
                        {{ index === partitionStore.dataPartitions.length - 1 ? '└─' : '├─' }}
                    </span>
                    <span class="tree-icon">📁</span>
                    <span class="tree-mount">{{ partition.mountPoint }}</span>
                    <span class="tree-size">
                        ({{ partition.isGrow ? '--grow' : `${partition.size} MB` }}, {{ partition.fileSystem }})
                    </span>
                </div>
            </div>

            <!-- Partitions Table -->
            <div class="partition-header">
                <span></span>
                <span>마운트</span>
                <span>할당</span>
                <span>크기 (MB)</span>
                <span>파일시스템</span>
                <span>작업</span>
            </div>
            <div id="dataPartitionList">
                <div v-for="(partition, index) in partitionStore.dataPartitions"
                :key="partition.partitionId"
                class="partition-row">
                    <span class="partition-icon">📁</span>
                    <span class="partition-mount">{{ partition.mountPoint }}</span>
                    <span class="row-type" :class="setType(partition)">
                        {{ setLabel(partition) }}
                    </span>
                    <span class="partition-size" :class="{ 'grow-badge': partition.isGrow }">
                        {{ partition.isGrow ? '--grow' : partition.size }}
                    </span>
                    <span class="partition-fs">{{ partition.fileSystem }}</span>
                    <div class="row-actions">
                        <button
                            class="btn-icon btn-edit"
                            @click="ui.open('managePartition', { disk: 'data', partitionId: partition.partitionId })"
                        >✏️</button>
                        <button
                            class="btn-icon btn-delete"
                            @click="handleDeleteClick(partition)"
                        >🗑️</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>