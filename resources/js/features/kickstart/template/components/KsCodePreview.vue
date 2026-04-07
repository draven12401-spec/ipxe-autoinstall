<script setup>
import { computed } from 'vue'
import { useUiStore } from '@/stores/uiStore'
import { useTemplateStore } from '@/stores/templateStore'

const ui = useUiStore()
const templateStore = useTemplateStore()

async function selectTemplate(item) {
    await templateStore.selectTemplate(item.templateId)
}

// Kickstart 명령어 상수
const KICKSTART_KEYWORDS = [
    'ignoredisk',
    'clearpart',
    'bootloader',
    'part',
    'logvol',
    'volgroup',
    'network',
    'timezone',
    'keyboard',
    'lang',
    'rootpw',
    'authconfig',
    'selinux',
    'firewall',
    'repo',
    'zerombr',
    'reboot'
]

// 정규식 미리 컴파일
const KEYWORD_REGEX = new RegExp(`\\b(${KICKSTART_KEYWORDS.join('|')})\\b`, 'g')
const VARIABLE_REGEX = /__(?:OS|DATA)_DISK__/g

function highlightKickstart(code) {
    if (!code) return ''
    return code
        .replace(/^#.*$/gm, '<span class="comment">$&</span>')
        .replace(KEYWORD_REGEX, '<span class="keyword">$1</span>')
        .replace(VARIABLE_REGEX, '<span class="var">$&</span>')
}

const highlightedPreview = computed(() => {
    return highlightKickstart(templateStore.currentPreview)
})
</script>

<template>
    <div class="section-title" style="margin-top: 1rem;">
        <h3>
            <span>📄</span>
            생성될 Kickstart 코드
        </h3>
    </div>
    
    <div class="tip-box tip-box-info">
        ℹ️ <strong>참고:</strong> <code>__OS_DISK__</code>, <code>__DATA_DISK__</code> 변수는 
        Kickstart <code>%pre</code> section에서 실제 디스크 경로(<code>/dev/disk/by-id/...</code>)로 대체됩니다.
    </div>
    <div class="code-preview" id="codePreview">
        <pre v-if="templateStore.currentPreviewState.loading">Loading Preview Code...</pre>

        <pre v-else-if="templateStore.currentPreviewState.error"
            v-text="templateStore.currentPreviewState.error"></pre>

        <pre v-else-if="templateStore.currentPreview"
            v-html="highlightedPreview"></pre>
    </div>
</template>
