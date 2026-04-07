import { createRouter, createWebHistory } from 'vue-router'
import MainMenu from '../pages/MainMenu.vue'
import KickstartMenu from '../pages/kickstart/KickstartMenu.vue'
import PartitionPage from '../pages/kickstart/PartitionPage.vue'
import PackagesPage from '../pages/kickstart/PackagesPage.vue'
import { useUiStore } from '@/stores/uiStore'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', component: MainMenu },
        { path: '/kickstart', component: KickstartMenu },
        { path: '/kickstart/partition', component: PartitionPage },
        { path: '/kickstart/packages', component: PackagesPage },
    ],
})

router.beforeEach((to, from, next) => {
    const uiStore = useUiStore()
    uiStore.canEditTemplateMeta = (to.path === '/kickstart')
    next()
})

export default router