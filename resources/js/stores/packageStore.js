// stores/packageStore.js
import { defineStore } from 'pinia'
import { toRaw } from 'vue'

/**
 * Kickstart Packages 설정 전용 Store
 *
 * - 템플릿별 선택된 환경 / 그룹 / 패키지 ID를 관리
 * - 나중에 백엔드 TemplateDto.packages 구조와 맞춰 직렬화할 예정
 */
export const usePackageStore = defineStore('packages', {
    state: () => ({
        templateId: null,
        dirty: false,

        // 선택 상태 (ID 기반)
        selectedEnvironmentId: null,
        selectedGroupIds: [],
        selectedPackageIds: [],

        // 목업용 더미 목록 (추후 API 연동 예정)
        environments: [
            { id: 'minimal',  label: 'Minimal Environment' },
            { id: 'server',   label: 'Server Environment' },
            { id: 'desktop',  label: 'Desktop Environment' },
        ],
        groups: [
            { id: 'core',      label: '@core (필수)',       environmentId: 'minimal' },
            { id: 'base',      label: '@base',              environmentId: 'server' },
            { id: 'web-server',label: '@web-server',        environmentId: 'server' },
            { id: 'workstation', label: '@workstation',     environmentId: 'desktop' },
            { id: 'graphical-admin', label: '@graphical-admin-tools', environmentId: 'desktop' },
        ],
        // 개별 패키지는 아직 미정이라 TODO, 비워둠
        packages: [],
    }),

    getters: {
        /** 선택된 환경 객체 */
        currentEnvironment(state) {
            return state.environments.find(e => e.id === state.selectedEnvironmentId) ?? null
        },

        /** 선택된 그룹 객체 배열 */
        currentGroups(state) {
            return state.groups.filter(g => state.selectedGroupIds.includes(g.id))
        },
    },

    actions: {
        /**
         * 템플릿에서 packages 설정을 불러와 state에 반영
         * 
         * @param {Object} template - TemplateDto 형태 객체
         *   template.packages 예시 (추후 백엔드와 조율):
         *   {
         *     selectedEnvironmentId: string | null,
         *     selectedGroupIds: string[],
         *     selectedPackageIds: string[]
         *   }
         */
        loadFromTemplate(template) {
            const raw = toRaw(template)

            this.templateId = raw.templateId ?? null

            const pkg = raw.packages ?? null

            this.selectedEnvironmentId = pkg?.selectedEnvironmentId ?? null
            this.selectedGroupIds = Array.isArray(pkg?.selectedGroupIds) ? [...pkg.selectedGroupIds] : []
            this.selectedPackageIds = Array.isArray(pkg?.selectedPackageIds) ? [...pkg.selectedPackageIds] : []

            this.dirty = false
        },

        /** 템플릿과의 연결/선택 상태를 초기화 */
        reset() {
            this.templateId = null
            this.selectedEnvironmentId = null
            this.selectedGroupIds = []
            this.selectedPackageIds = []
            this.dirty = false
        },

        /** 환경 선택 시 그룹/패키지도 초기화 */
        setEnvironment(envId) {
            if (this.selectedEnvironmentId === envId) return
            this.selectedEnvironmentId = envId
            this.selectedGroupIds = []
            this.selectedPackageIds = []
            this.dirty = true
        },

        /** 그룹 선택 토글 */
        toggleGroup(groupId) {
            const idx = this.selectedGroupIds.indexOf(groupId)
            if (idx === -1) {
                this.selectedGroupIds.push(groupId)
            } else {
                this.selectedGroupIds.splice(idx, 1)
            }
            this.dirty = true
        },

        /** 개별 패키지 선택 토글 (미래 확장용) */
        togglePackage(pkgId) {
            const idx = this.selectedPackageIds.indexOf(pkgId)
            if (idx === -1) {
                this.selectedPackageIds.push(pkgId)
            } else {
                this.selectedPackageIds.splice(idx, 1)
            }
            this.dirty = true
        },
    },
})

