<!-- resources/js/components/layout/AppHeader.vue -->
<template>
  <header class="header">
    <div class="header-content">
      <div class="logo">
        <div class="logo-icon">🐧</div>
        <span class="logo-text">Linux Auto Install Manager</span>
      </div>

      <div class="header-status">
        <span class="status-dot"></span>
        <CurrentTemplateLabel />
      </div>
    </div>
  </header>
</template>

<script setup>
import CurrentTemplateLabel from '@/features/kickstart/template/components/CurrentTemplateLabel.vue'
</script>

<style scoped>
.header-status :deep(.current-template-label) {
  padding: 0;
  gap: 0.5rem;
}
.header-status :deep(.current-template-text) {
  font-size: 0.875rem;
}
.header-status :deep(.current-template-text strong) {
  color: var(--accent-primary, #0d9488);
  font-weight: 600;
}
</style>