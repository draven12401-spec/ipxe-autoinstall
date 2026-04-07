<template>
    <div class="app-shell">
        <AppHeader />
        <main class="container">
            <router-view />
        </main>

        <!-- Global toast -->
        <Toast />
    </div>
</template>

<script setup>
import AppHeader from './components/layout/AppHeader.vue'
import Toast from './components/ui/Toast.vue'
</script> 