<script setup>
import { useUiStore } from '@/stores/uiStore'
const ui = useUiStore()
</script>

<template>
  <div
    class="toast"
    :class="[{ show: ui.toast.visible }, ui.toast.type]"
    role="status"
    aria-live="polite"
    @click="ui.hideToast"
  >
    <span class="toast-icon">{{ ui.toast.icon }}</span>
    <span class="toast-message">{{ ui.toast.message }}</span>
  </div>
</template>