// resources/js/stores/templateStore.js
import { defineStore } from 'pinia'
import { useTemplateSync } from '@/composables/useTemplateSync'
import { usePartitionStore } from '@/stores/partitionStore'

export const useTemplateStore = defineStore('templates', {
    state: () => ({
        items: [], // 현재 페이지 행만 보관
        pagination: {
            current_page: 1,
            last_page: 1,
            per_page: 5,
            total: 0,
            from: null,
            to: null,
            links: { first: null, last: null, prev: null, next: null },
        },
        activeTemplate: null, // 현재 작업용 상세 DTO (partitionStore, packageStore 등에서 사용)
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
            if (state.activeTemplate?.templateId === state.currentId) {
                return state.activeTemplate
            }
            return state.items.find(item => item.templateId === state.currentId) ?? null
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

        async fetchItems({ page = 1, perPage = null } = {}) {
            const prevItems = this.items
            const prevPagination = { ...this.pagination }
            this.loading = true
            this.error = null

            const effectivePerPage = perPage ?? this.pagination.per_page ?? 5

            try {
                const queryString = new URLSearchParams({
                    page: String(page),
                    per_page: String(effectivePerPage),
                })

                const result = await fetch(`/api/kickstart/templates/page?${queryString}`)
                const json = await result.json()
                if (!result.ok) throw new Error (json?.message ?? 'Failed to fetch templates ')

                const rows = Array.isArray(json.data) ? json.data : []
                const meta = json.meta ?? {}
                const total = meta.total ?? 0

                // 삭제 등으로 현재 페이지가 비었을 때 마지막 페이지로 한 번 폴백
                if (
                    rows.length === 0 &&
                    total > 0 &&
                    (meta.last_page ?? 1) >= 1 &&
                    page !== meta.last_page
                ) {
                    await this.fetchItems({
                        page: meta.last_page,
                        perPage: meta.per_page ?? effectivePerPage,
                    })
                    return
                }
                
                this.items = rows
                this.pagination = {
                    current_page: meta.current_page ?? page,
                    last_page: meta.last_page ?? 1,
                    per_page: meta.per_page ?? effectivePerPage, 
                    total,
                    from: meta.from ?? null, 
                    to: meta.to ?? null, 
                    links: json.links ?? { first: null, last: null, prev: null, next: null },
                }
            } catch (e) {
                this.error = e?.message ?? String(e)
                this.items = prevItems
                this.pagination = prevPagination
            } finally {
                this.loading = false // fetchItems Finished 
            }
        }, // fetchItems

        async fetchTemplateById(templateId) {
            if (!templateId) {
                this.activeTemplate = null
                return null 
            }

            const result = await fetch(`/api/kickstart/templates/${encodeURIComponent(templateId)}`)
            const json = await result.json()
            if (!result.ok) throw new Error(json?.message ?? '템플릿을 불러오지 못했습니다.')

            const data = json.data ?? json
            this.activeTemplate = data.template ?? data
            return this.activeTemplate
        },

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
                this.setCurrentId(template.templateId)
                await this.fetchItems({
                    page: 1,
                    perPage: this.pagination.per_page ?? 5,
                })
                await this.selectTemplate(template.templateId)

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
            await this.fetchTemplateById(templateId)
            await this.fetchPreview(templateId)
        }, // async selectTemplate

        async updateTemplate(templateId = this.currentId) {
            const id = templateId
            let template = this.activeTemplate?.templateId === id
                ? this.activeTemplate
                : null
            if (!template) {
                template = await this.fetchTemplateById(id)
            }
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
                this.activeTemplate = updatedTemplate

                await this.fetchItems({
                    page: this.pagination.current_page ?? 1,
                    perPage: this.pagination.per_page ?? 5,
                })
                await this.fetchTemplateById(id)

                this.dirty = false
                clearAllDirtyFlags()

                // 현재 선택된 템플릿이면 partitionStore도 서버가 반환한 partitions로 동기화
                const partitionStore = usePartitionStore()
                if (partitionStore.templateId === id) {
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
            const template = this.activeTemplate?.templateId === templateId
                ? this.activeTemplate
                : (this.items.find(item => item.templateId === templateId) ?? null)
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

                const requestedPage = this.pagination.current_page ?? 1
                await this.fetchItems({
                    page: requestedPage,
                    perPage: this.pagination.per_page ?? 5,
                })

                if (this.currentId === templateId) {
                    const nextTemplateId = this.items[0]?.templateId ?? null
                    this.currentId = nextTemplateId
                    this.activeTemplate = null
                    this.preview.templateId = null

                    if (nextTemplateId) {
                        await this.selectTemplate(nextTemplateId)
                    }
                }

                return json
            } catch (e) {
                this.error = e?.message ?? String(e)
                throw e
            } finally {
                this.loading = false
            }
        }, // async deleteTemplate

        async bootstrapKickstart({ page = 1, perPage = null } = {}) {
            await this.fetchItems({ page, perPage })
            const firstTemplateId = this.items[0]?.templateId
            if (firstTemplateId) {
                await this.selectTemplate(firstTemplateId)
            } else {
                this.currentId = null
                this.activeTemplate = null
                this.preview.templateId = null
            }
        }, // async bootstrapKickstart
    }, // actions
})