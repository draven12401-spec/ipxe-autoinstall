// stores/partitionStore.js
import { isEmpty } from 'lodash'
import { defineStore } from 'pinia'
import { toRaw } from 'vue'

export const usePartitionStore = defineStore('partitions', {
    state: () => ({
        items: [],
        vgNames: [],
        templateId: null, 
        dirty: false, 
    }),

    getters: {
        osPartitions(state) {
            return state.items.filter(
                p => p.onDisk === '__OS_DISK__'
            )
        },

        dataPartitions(state) {
            return state.items.filter(
                p => p.onDisk === '__DATA_DISK__'
            )
        },

        // 명시적으로 추가한 VG + 파티션에서 사용 중인 VG (중복 제거)
        allVgNames(state) {
            return [...new Set([
                ...state.vgNames,  // 미리 추가한 VG
                ...state.items
                    .map(partition => partition.vgName)
                    .filter(Boolean)  // 실제 사용 중인 VG
            ])]
        },

        // 모달에서 사용할 VG 목록 (사용 횟수 포함)
        vgNamesInModal(state) {
            return this.allVgNames.map(name => ({
                name,
                usageCount: state.items.filter(partition => partition.vgName === name).length  
            }))
        },

        maxPartitionId(state) {
            const nums = state.items
                .map(partition => Number(partition.partitionId))
                .filter(number =>Number.isFinite(number))

            return nums.length ? Math.max(...nums) : 0
        },
    },

    actions: {
        loadFromTemplate(template) {
            this.templateId = template.templateId ?? null
            const raw = toRaw(template)
            this.items = structuredClone(raw?.partitions ?? [])

            // 템플릿에 vgNames가 있으면 사용, 없으면 파티션에서 추출
            if (raw?.vgNames && Array.isArray(raw.vgNames)) {
                this.vgNames = structuredClone(raw.vgNames)
            } else {
                this.vgNames = [...new Set(
                    this.items
                        .map(partition => partition.vgName)
                        .filter(Boolean)
                )]
            }

            this.dirty = false
        },

        reset() {
            this.templateId = null
            this.items = []
            this.vgNames = []
            this.dirty = false
        },

        addVolumeGroup(vgName) {
            if (!this.allVgNames.includes(vgName)) {
                this.vgNames.push(vgName)
                this.dirty = true
            }
        },

        removeVolumeGroup(vgName) {
            // 1. state.vgNames에서 제거
            const index = this.vgNames.indexOf(vgName)
            if (index > -1) {
                this.vgNames.splice(index, 1)
            }

            // 2. 해당 VG를 사용하는 파티션의 vgName, lvName을 null로 초기화
            this.items.forEach((item, idx) => {
                if (item.vgName === vgName) {
                    this.items[idx] = { 
                        ...item, 
                        vgName: null, 
                        lvName: null 
                    }
                }
            })

            this.dirty = true
        },

        addPartition(partition) {
            const nextId = String(this.maxPartitionId + 1)
            this.items.push({
                 partitionId: nextId,
                 ...partition,
             })

            this.dirty = true
        },

        updatePartition(index, patch) {
            this.items[index] = { ...this.items[index], ...patch }
            this.dirty = true
        },

        removePartition(index) {
            this.items = this.items.filter(
                item => item.partitionId !== index 
            )
            this.dirty = true
        },
    },
})