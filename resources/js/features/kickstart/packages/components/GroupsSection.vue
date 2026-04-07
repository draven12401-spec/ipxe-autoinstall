<script setup>
import { computed } from 'vue'
import { usePackageStore } from '@/stores/packageStore'

const packageStore = usePackageStore()

// 현재 선택된 환경에 맞는 그룹만 필터링
const visibleGroups = computed(() => {
    if (!packageStore.selectedEnvironmentId) {
        return []
    }
    return packageStore.groups.filter(
        g => g.environmentId === packageStore.selectedEnvironmentId
    )
})

function handleToggleGroup(id) {
    packageStore.toggleGroup(id)
}
</script>

<template>
    <div class="disk-section">
        <div class="section-title">
            <h3>
                <span>📚</span>
                패키지 그룹 (Groups)
            </h3>
        </div>

        <div class="unified-tree" id="groupsTreePreview">
            <template v-if="!packageStore.selectedEnvironmentId">
                <div class="tree-line empty-state">
                    <span class="tree-icon">💭</span>
                    <span class="tree-empty">먼저 설치 환경을 선택해 주세요.</span>
                </div>
            </template>
            <template v-else-if="visibleGroups.length === 0">
                <div class="tree-line empty-state">
                    <span class="tree-icon">📦</span>
                    <span class="tree-empty">선택한 환경에 연결된 그룹이 없습니다 (더미 데이터).</span>
                </div>
            </template>
            <template v-else>
                <div
                    v-for="group in visibleGroups"
                    :key="group.id"
                    class="tree-line"
                >
                    <label class="checkbox-inline" style="width: 100%;">
                        <input
                            type="checkbox"
                            :checked="packageStore.selectedGroupIds.includes(group.id)"
                            @change="handleToggleGroup(group.id)"
                        >
                        <span class="tree-icon">📦</span>
                        <span class="tree-mount">{{ group.label }}</span>
                        <span
                            v-if="packageStore.selectedGroupIds.includes(group.id)"
                            class="grow-badge"
                        >
                            선택됨
                        </span>
                    </label>
                </div>
            </template>
        </div>
    </div>
</template>

