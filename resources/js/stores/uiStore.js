import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', {
    state: () => ({
        modals: {
            newTemplate: false,
            deleteTemplate: false,
            manageVg: false,
            managePartition: false,
        },  

        modalContext: null,

        toast: {
            visible: false,
            message: '',
            icon: '✅',
            type: 'success', // success | error | info
        },

        toastTimer: null,
        canEditTemplateMeta: false,
    }),

    actions: {
        open(modalName, context = null) {
            if(!(modalName in this.modals)) {
                console.warn(`[uiStore] modal ${modalName} not found`)
                return
            }
            this.modals[modalName] = true
            this.modalContext = context
        },

        close(modalName) {
            this.modals[modalName] = false
            this.modalContext = null
        },

        showToast(message, opts= []) {
            if (this.toastTimer) clearTimeout(this.toastTimer)
            
            this.toast.message = message
            this.toast.icon = opts.icon ?? '✅'
            this.toast.type = opts.type ?? 'success'
            this.toast.visible = true

            const duration = opts.duration ?? 3000
            this.toastTimer = setTimeout(() => {
                this.toast.visible = false
                this.toastTimer = null
            }, duration)
        },

        hideToast() {
            if (this.toastTimer) clearTimeout(this.toastTimer)
                this.toast.visible = false
                this.toastTimer = null 
        },
    },
})