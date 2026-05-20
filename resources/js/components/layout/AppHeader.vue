<!-- resources/js/components/layout/AppHeader.vue -->
<template>
  <header class="header">
    <div class="header-content">
      <div class="logo">
        <div class="logo-icon">🐧</div>
        <span class="logo-text">Linux Auto Install Manager</span>
      </div>

      <div class="header-end">
        <div class="header-status">
          <span class="status-dot"></span>
          <CurrentTemplateLabel />
        </div>

        <button
          type="button"
          class="logout-btn"
          :disabled="loggingOut"
          aria-label="로그아웃"
          @click="submitLogout"
        >
          <svg
            class="logout-icon"
            xmlns="http://www.w3.org/2000/svg"
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
          <span>로그아웃</span>
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref } from 'vue'
import CurrentTemplateLabel from '@/features/kickstart/template/components/CurrentTemplateLabel.vue'

const loggingOut = ref(false)

function submitLogout() {
  if (loggingOut.value) return

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
  if (!token) {
    console.error('CSRF token not found')
    return
  }

  loggingOut.value = true

  const form = document.createElement('form')
  form.method = 'POST'
  form.action = '/logout'

  const input = document.createElement('input')
  input.type = 'hidden'
  input.name = '_token'
  input.value = token
  form.appendChild(input)

  document.body.appendChild(form)
  form.submit()
}
</script>

<style scoped>
.header-end {
  display: flex;
  align-items: center;
  gap: 1rem;
}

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

.logout-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.875rem;
  background: #1a1f2e;
  border: 1px solid #2a3548;
  border-radius: 4px;
  color: #f1f5f9;
  font-family: inherit;
  font-size: 0.875rem;
  font-weight: 500;
  line-height: 1;
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.logout-btn:hover:not(:disabled) {
  background: #232b3d;
  border-color: #3a4a63;
}

.logout-btn:disabled {
  opacity: 0.6;
  cursor: wait;
}

.logout-icon {
  flex-shrink: 0;
}
</style>
