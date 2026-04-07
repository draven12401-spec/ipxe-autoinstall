import { useUiStore } from '@/stores/uiStore'

/**
 * 템플릿 생성/수정/삭제 결과를 토스트로 보여주는 helper
 * 
 * 사용 예:
 * const { showCreateSuccess, showUpdateSuccess, showDeleteSuccess, showError } = useToastTemplateResult()
 */
export function useToastTemplateResult() {
    const ui = useUiStore()

    function showCreateSuccess(template) {
        const name = template?.name ?? template?.templateId ?? '템플릿'
        ui.showToast(`"${name}" 템플릿을 생성했습니다.`, {
            type: 'success',
            icon: '📝',
        })
    }

    function showUpdateSuccess(template) {
        const name = template?.name ?? template?.templateId ?? '템플릿'
        ui.showToast(`"${name}" 템플릿을 저장했습니다.`, {
            type: 'success',
            icon: '💾',
        })
    }

    function showDeleteSuccess(template) {
        const name = template?.name ?? template?.templateId ?? '템플릿'
        ui.showToast(`"${name}" 템플릿을 삭제했습니다.`, {
            type: 'success',
            icon: '🗑️',
        })
    }

    function showError(message, fallback = '작업 중 오류가 발생했습니다.') {
        ui.showToast(message || fallback, {
            type: 'error',
            icon: '⚠️',
        })
    }

    return {
        showCreateSuccess,
        showUpdateSuccess,
        showDeleteSuccess,
        showError,
    }
}

