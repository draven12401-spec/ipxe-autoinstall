<!-- pages/kickstart/PartitionPage.vue -->
<script setup>
import { onMounted, watch } from 'vue'
import { useTemplateStore } from '@/stores/templateStore'
import { usePartitionStore } from '@/stores/partitionStore'

import TemplateList from '@/features/kickstart/template/components/TemplateList.vue'
import TemplateEditor from '@/features/kickstart/template/components/TemplateEditor.vue'
import CurrentTemplateLabel from '@/features/kickstart/template/components/CurrentTemplateLabel.vue'
import KsCodePreview from '@/features/kickstart/template/components/KsCodePreview.vue'

import VolumeGroupSection from '@/features/kickstart/partition/components/VolumeGroupSection.vue'
import OsDiskSection from '@/features/kickstart/partition/components/OsDiskSection.vue'
import DataDiskSection from '@/features/kickstart/partition/components/DataDiskSection.vue'

import ManagePartitionModal from '@/features/kickstart/partition/modals/ManagePartitionModal.vue'
import ManageVgModal from '@/features/kickstart/partition/modals/ManageVgModal.vue'

const templateStore = useTemplateStore()
const partitionStore = usePartitionStore()

onMounted(async () => {
    templateStore.setPreviewSection('partition')
    await templateStore.fetchItems()
    const firstTemplate = templateStore.items[0]

    if (!firstTemplate) {
        partitionStore.reset()
        return
    }

    await templateStore.selectTemplate(firstTemplate.templateId)
    partitionStore.loadFromTemplate(templateStore.currentTemplate)
})

watch(
    () => templateStore.currentId,
    () => { 
        if (templateStore.currentTemplate) {
            partitionStore.loadFromTemplate(templateStore.currentTemplate)
        } else {
            partitionStore.reset()
        }
    }
)
</script>

<template>
    <div style="padding:24px">
        <main class="container">
            <div class="page-title animate-in">
                <a href="/kickstart" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); text-decoration: none; margin-bottom: 1rem; transition: color 0.3s ease;" onmouseover="this.style.color='var(--accent-primary)'" onmouseout="this.style.color='var(--text-secondary)'">← KickStart 메뉴로 돌아가기</a>
                <h1>Kickstart Partition </h1>
                <p>Kickstart 파티션 코드를 작성합니다.</p>
            </div>

            <div class="main-grid">
                <TemplateList />
                <TemplateEditor>
                    <template #templateMeta>
                    </template>
                    <template #partitionTip>
                        <div class="tip-box">
                            💡 <strong>Tip:</strong> 파티션 추가 시 <strong>Standard</strong> 또는 <strong>VG에 할당</strong>을 선택하세요. 
                            VG에 할당하면 LVM으로 구성되며, PV는 자동 생성됩니다.
                        </div>
                    </template>
                    <template #VolumeGroupSection>
                        <VolumeGroupSection />
                    </template>
                    <template #osDiskSection>
                        <OsDiskSection />
                    </template>
                    <template #dataDiskSection>
                        <DataDiskSection />
                    </template>
                    <template #ksCodePreview>
                        <KsCodePreview />
                    </template>
                </TemplateEditor>
            </div>
        </main>
    </div>

    <ManageVgModal />
    <ManagePartitionModal />
</template>