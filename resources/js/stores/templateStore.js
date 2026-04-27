// resources/js/stores/templateStore.js
import { defineStore } from 'pinia'
import { useTemplateSync } from '@/composables/useTemplateSync'
import { usePartitionStore } from '@/stores/partitionStore'

export const useTemplateStore = defineStore('templates', {
    state: () => ({
        items: [],
        currentId: null,
        dirty: false, 
        loading: false,
        error: null, 
        previewSection: 'all', // onMounted -> setPreviewSection
        preview: {
            templateId: null,
            bySection: {
                all:       { code: null, loading: false, error: null },
                partition: { code: null, loading: false, error: null },
                network:   { code: null, loading: false, error: null },
                packages:  { code: null, loading: false, error: null },
            },
        },
    }),

    getters: {
        currentTemplate(state) {
            return state.items.find(
                item => item.templateId === state.currentId
            ) ?? null
        },

        previewForSection: (state) => (sectionKey) => {
            const sectionState = state.preview.bySection[sectionKey]
            if (!sectionState) return { code: null, loading: false, error: null }

            if (state.preview.templateId !== state.currentId) {
                return { code: null, loading: sectionState.loading, error: sectionState.error }
            }

            return sectionState
        },

        currentPreview(state) {
            const sectionKey = state.previewSection
            const sectionState = state.preview.bySection[sectionKey]
            if (!sectionState) return null
            if (state.preview.templateId !== state.currentId) return null

            return sectionState.code
        },

        /** 현재 previewSection의 { code, loading, error } (KsCodePreview 등에서 사용) */
        currentPreviewState(state) {
            const sectionKey = state.previewSection
            const sectionState = state.preview.bySection[sectionKey]
            if (!sectionState) return { code: null, loading: false, error: null }
            if (state.preview.templateId !== state.currentId) {
                return { code: null, loading: sectionState.loading, error: sectionState.error }
            }
            return sectionState
        },

        hasChanges() {
            const { hasAnyChanges } = useTemplateSync()
            return hasAnyChanges(this)
        }
    },

    actions: {
        setCurrentId(id) {
            this.currentId = id
        },

        setPreviewSection(sectionKey) {
            const allowedSectionKeys = ['all', 'partition', 'network', 'packages']
            this.previewSection = allowedSectionKeys.includes(sectionKey) ? sectionKey : 'all'
        },

        // changes : items[index] 변경사항 (item의 부분 객체)
        updateLocalTemplate(templateId, changes) {
            const index = this.items.findIndex(item => item.templateId === templateId)
            if (index !== -1) {
                this.items[index] = { ...this.items[index], ...changes }
                this.dirty = true
            }
        }, // updateLocalTemplate

        async fetchItems() {
            this.loading = true
            this.error = null
            try {
                const result = await fetch(`/api/kickstart/templates`)
                const json = await result.json()

                const arr = json.data ?? json 
                this.items = Array.isArray(arr) ? arr : []
                // this.currentId = this.items.length > 0 ? this.items[0].templateId : null
            } catch (e) {
                this.error = e?.message ?? String(e)
            } finally {
                this.loading = false // fetchItems Finished 
            }
        }, // fetchItems

        /** @param {string} [sectionKey] - PreviewCodeService와 동일: 'all' | 'partition' | 'network' | 'packages'. 생략 시 previewSection 사용 */
        async fetchPreview(templateId = this.currentId, sectionKey = this.previewSection) {
            if (!templateId) return

            const allowedSectionKeys = ['all', 'partition', 'network', 'packages']
            if (!allowedSectionKeys.includes(sectionKey)) {
                sectionKey = 'all'
            }

            const sectionState = this.preview.bySection[sectionKey]
            if (!sectionState) return

            sectionState.loading = true
            sectionState.error = null
            sectionState.code = null
            this.preview.templateId = templateId

            try {
                let url = `/api/kickstart/templates/${templateId}/preview`
                if (sectionKey !== 'all') {
                    url += `?section=${encodeURIComponent(sectionKey)}`
                }
                const result = await fetch(url)
                sectionState.code = await result.text()
            } catch (e) {
                sectionState.error = e?.message ?? String(e)
                sectionState.code = null
            } finally {
                sectionState.loading = false
            }
        }, // async fetchPreview

        async createTemplate(payload) {
            const body = {
                name: payload.name?.trim() ?? '',
                tag: payload.tag ?? 'web',
                hostname: payload.hostname ?? null,
                rootPwd: payload.rootPwd ?? null,
                partitions: payload.partitions ?? [],
            }

            this.loading = true
            this.error = null
            
            try {
                const result = await fetch(`/api/kickstart/templates`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                })

                const json = await result.json()
                const data = json.data ?? json 

                if (!result.ok) {
                    const msg = data?.message ?? '생성에 실패했습니다.'
                    throw new Error(msg)
                }

                const template = data.template ?? data
                this.items.push(template)
                this.setCurrentId(template.templateId)
                await this.fetchPreview(template.templateId)

                return template
            } catch (e) {
                this.error = e?.message ?? String(e)
                throw e
            } finally {
                this.loading = false 
            }
        }, // async createTemplate

        async selectTemplate(templateId) {
            this.setCurrentId(templateId) 
            await this.fetchPreview(templateId)
        }, // async selectTemplate

        async updateTemplate(templateId = this.currentId) {
            const template = this.items.find(item => item.templateId === templateId)
            if (!template) throw new Error('Template not found')

            // Composable을 사용하여 모든 관련 store 데이터 병합
            const { mergeStoreData, clearAllDirtyFlags } = useTemplateSync()
            const payload = mergeStoreData(template)

            this.loading = true
            this.error = null 

            try {
                const result = await fetch(`/api/kickstart/templates/${templateId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                })

                if (!result.ok) throw new Error('Update failed')

                const response = await result.json()
                // 백엔드 TemplateUpdateResponseResource는 { success, message, template } 반환
                const updatedTemplate = response.template ?? response.data ?? response
                const index = this.items.findIndex(item => item.templateId === templateId)
                this.items[index] = updatedTemplate
                this.dirty = false
                clearAllDirtyFlags()

                // 현재 선택된 템플릿이면 partitionStore도 서버가 반환한 partitions로 동기화
                const partitionStore = usePartitionStore()
                if (partitionStore.templateId === templateId) {
                    partitionStore.loadFromTemplate(updatedTemplate)
                }

                return response
            } catch (e) {
                this.error = e?.message ?? String(e)
                throw e
            } finally {
                this.loading = false
            }
        }, // async updateTemplate

        async deleteTemplate(templateId = this.currentId) {
            const template = this.items.find(item => item.templateId === templateId)
            if (!template) throw new Error('Template not found')

            const name = template.name ?? template.templateId
            this.loading = true
            this.error = null

            try {
                const result = await fetch(
                    `/api/kickstart/templates?name=${encodeURIComponent(name)}`,
                    { method: 'DELETE' }
                )
                const json = await result.json()

                if (!result.ok) {
                    const msg = json?.error ?? json?.message ?? '삭제에 실패했습니다.'
                    throw new Error(msg)
                }

                const index = this.items.findIndex(item => item.templateId === templateId)
                if (index !== -1) this.items.splice(index, 1)

                if (this.currentId === templateId) {
                    this.currentId = this.items.length > 0 ? this.items[0].templateId : null
                    this.preview.templateId = null
                }

                return json
            } catch (e) {
                this.error = e?.message ?? String(e)
                throw e
            } finally {
                this.loading = false
            }
        }, // async deleteTemplate
    }, // actions
})