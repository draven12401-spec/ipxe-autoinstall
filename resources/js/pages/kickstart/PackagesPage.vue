<!-- pages/kickstart/PackagesPage.vue -->
<script setup>
import { onMounted } from 'vue'
import { useTemplateStore } from '@/stores/templateStore'
import { usePackageStore } from '@/stores/packageStore'

import TemplateList from '@/features/kickstart/template/components/TemplateList.vue'
import TemplateEditor from '@/features/kickstart/template/components/TemplateEditor.vue'
import KsCodePreview from '@/features/kickstart/template/components/KsCodePreview.vue'

import EnvironmentSection from '@/features/kickstart/packages/components/EnvironmentSection.vue'
import GroupsSection from '@/features/kickstart/packages/components/GroupsSection.vue'
import PackagesSection from '@/features/kickstart/packages/components/PackagesSection.vue'

const templateStore = useTemplateStore()
const packageStore = usePackageStore()

onMounted(async () => {
    templateStore.setPreviewSection('packages')
    await templateStore.fetchItems()
    const firstTemplate = templateStore.items[0]

    if (!firstTemplate) {
        packageStore.reset()
        return
    }

    await templateStore.selectTemplate(firstTemplate.templateId)
    packageStore.loadFromTemplate(templateStore.currentTemplate)
})
</script>

<template>
    <div style="padding:24px">
        <main class="container">
            <div class="page-title animate-in">
                <a href="/kickstart" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); text-decoration: none; margin-bottom: 1rem; transition: color 0.3s ease;" onmouseover="this.style.color='var(--accent-primary)'" onmouseout="this.style.color='var(--text-secondary)'">← KickStart 메뉴로 돌아가기</a>
                <h1>Kickstart Packages</h1>
                <p>패키지 그룹 및 환경을 설정합니다.</p>
            </div>

            <div class="main-grid">
                <TemplateList />
                <TemplateEditor>
                    <template #EnvironmentSection>
                        <EnvironmentSection />
                    </template>
                    <template #GroupsSection>
                        <GroupsSection />
                    </template>
                    <template #PackagesSection>
                        <PackagesSection />
                    </template>
                    <template #ksCodePreview>
                        <KsCodePreview />
                    </template>
                </TemplateEditor>
            </div>
        </main>
    </div>
</template>
