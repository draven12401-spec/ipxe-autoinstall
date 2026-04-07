<script setup>
import { computed } from 'vue'
import { usePackageStore } from '@/stores/packageStore'

const packageStore = usePackageStore()

const environments = computed(() => packageStore.environments)

function handleToggleEnvironment(id) {
    // 항상 1개만 선택되도록 store 액션 사용
    packageStore.setEnvironment(id)
}
</script>

<template>
    <div class="disk-section">
        <div class="section-title">
            <h3>
                <span>🌐</span>
                설치 환경 (Environment)
            </h3>
        </div>

        <div class="unified-tree" id="environmentList">
            <div
                v-for="env in environments"
                :key="env.id"
                class="tree-line"
            >
                <label class="checkbox-inline" style="width: 100%;">
                    <input
                        type="checkbox"
                        :checked="packageStore.selectedEnvironmentId === env.id"
                        @change="handleToggleEnvironment(env.id)"
                    >
                    <span class="tree-icon">🖥️</span>
                    <span class="tree-mount">{{ env.label }}</span>
                    <span
                        v-if="packageStore.selectedEnvironmentId === env.id"
                        class="grow-badge"
                    >
                        선택됨
                    </span>
                </label>
            </div>
        </div>
    </div>
</template>

