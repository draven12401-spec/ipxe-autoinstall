<script setup>
import { computed } from 'vue'
import { useTemplateStore } from '@/stores/templateStore'

const templateStore = useTemplateStore()

const displayName = computed(() => {
    const t = templateStore.currentTemplate
    return t?.name ?? '(템플릿 없음)'
})
</script>

<template>
    <div class="current-template-label">
        <span class="current-template-text"><strong>{{ displayName }}</strong></span>
    </div>
</template>

<style scoped>
.current-template-label {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem 1rem;
    padding: 0.5rem 0;
}
.current-template-text {
    color: var(--text-secondary, #64748b);
    font-size: 0.95rem;
}
.current-template-text strong {
    color: var(--text-primary, #0f172a);
}
.current-template-link {
    color: var(--accent-primary, #0d9488);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
}
.current-template-link:hover {
    text-decoration: underline;
}
</style>