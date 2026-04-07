<script setup>
import { computed } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { usePartitionStore } from '@/stores/partitionStore'

const ui = useUiStore()
const partitionStore = usePartitionStore()

// VG별로 LV(파티션)를 그룹화
const volumeGroups = computed(() => {
    const vgMap = new Map()
    
    // 모든 VG 초기화 (LV가 없는 VG도 표시)
    partitionStore.allVgNames.forEach(vgName => {
        vgMap.set(vgName, [])
    })
    
    // 각 파티션을 해당 VG에 추가
    partitionStore.items.forEach(partition => {
        if (partition.vgName && partition.lvName) {
            const lvs = vgMap.get(partition.vgName) || []
            lvs.push(partition)
            vgMap.set(partition.vgName, lvs)
        }
    })
    
    // Map을 배열로 변환
    return Array.from(vgMap.entries()).map(([vgName, lvs]) => ({
        vgName,
        lvs: lvs.sort((a, b) => {
            // 마운트 포인트로 정렬 (swap은 맨 앞으로)
            if (a.fileSystem === 'swap') return -1
            if (b.fileSystem === 'swap') return 1
            return (a.mountPoint || '').localeCompare(b.mountPoint || '')
        })
    }))
})

// 총 VG 개수와 LV 개수
const vgCount = computed(() => partitionStore.allVgNames.length)
const lvCount = computed(() => {
    return partitionStore.items.filter(p => p.vgName && p.lvName).length
})
</script>

<template>
    <div class="disk-section">
        <div class="section-title">
            <h3>
                <span>📦</span>
                볼륨 그룹 (VG)
            </h3>
            <div class="section-actions">
                <button class="btn btn-secondary btn-xs" @click="ui.open('manageVg')">📦 VG 관리</button>
            </div>
        </div>

        <!-- Tree Preview -->
        <div class="unified-tree" id="vgTreePreview">
            <template v-if="volumeGroups.length === 0">
                <div class="tree-line empty-state">
                    <span class="tree-icon">💭</span>
                    <span class="tree-empty">VG가 없습니다. </span>
                </div>
            </template>
            
            <template v-for="(vg, vgIndex) in volumeGroups" :key="vg.vgName">
                <!-- VG 라인 -->
                <div class="tree-line vg-line">
                    <span class="tree-icon">📦</span>
                    <span class="tree-vg-name">{{ vg.vgName }}</span>
                </div>
                
                <!-- LV 라인들 -->
                <div v-for="(lv, lvIndex) in vg.lvs"
                    :key="lv.partitionId"
                    class="tree-line indent-1">
                    <span class="tree-connector">
                        {{ lvIndex === vg.lvs.length - 1 ? '└─' : '├─' }}
                    </span>
                    <span class="tree-icon">💿</span>
                    <span class="tree-lv-name">{{ lv.lvName }}</span>
                    <span class="tree-mount">{{ lv.mountPoint || '(미할당)' }}</span>
                    <span class="tree-size">
                        ({{ lv.isGrow ? '--grow' : `${lv.size} MB` }}, {{ lv.fileSystem }})
                    </span>
                </div>
            </template>
        </div>

        <!-- LV Table (VG별로 구분) -->
        <template v-if="lvCount > 0">
            <div v-for="vg in volumeGroups.filter(v => v.lvs.length > 0)" 
                :key="vg.vgName"
                class="vg-group">
                
                <div class="vg-group-header">
                    <span class="vg-icon">📦</span>
                    <span class="vg-name">{{ vg.vgName }}</span>
                </div>

                <div class="partition-header vg-header-grid">
                    <span></span>
                    <span>LV 이름</span>
                    <span>마운트</span>
                    <span>크기 (MB)</span>
                    <span>파일시스템</span>
                    <span>디스크</span>
                </div>

                <div class="partition-list">
                    <div v-for="lv in vg.lvs"
                        :key="lv.partitionId"
                        class="partition-row vg-row-grid">
                        <span class="partition-icon">💿</span>
                        <span class="partition-lv-name">{{ lv.lvName }}</span>
                        <span class="partition-mount">{{ lv.mountPoint || '-' }}</span>
                        <span class="partition-size" :class="{ 'grow-badge': lv.isGrow }">
                            {{ lv.isGrow ? '--grow' : lv.size }}
                        </span>
                        <span class="partition-fs">{{ lv.fileSystem }}</span>
                        <span class="partition-disk">{{ lv.onDisk }}</span>
                    </div>
                </div>
            </div>
        </template>
    </div>      
</template>
