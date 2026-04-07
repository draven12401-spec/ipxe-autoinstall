import { ref } from 'vue'

export function useToastConfirmDelete({ onConfirm, buildMessage, ui, timeout = 4000 }) {
    const pendingKey = ref(null)
    let timer = null

    function requestDelete(key, context) {
        // 두 번째 클릭: 실제 삭제
        if (pendingKey.value === key) {
            pendingKey.value = null
            if (timer) {
                clearTimeout(timer)
                timer = null
            }

            onConfirm(context)

            if (buildMessage) {
                const doneMsg = buildMessage('confirmed', context)
                if (doneMsg) {
                    ui.showToast(doneMsg.text, {
                        type: doneMsg.type ?? 'success',
                        icon: doneMsg.icon ?? '🗑️',
                        duration: doneMsg.duration ?? 3000,
                    })
                }
            }
            return
        }

        // 첫 번째 클릭: 토스트로 확인 요청
        pendingKey.value = key
        if (timer) {
            clearTimeout(timer)
        }
        timer = setTimeout(() => {
            pendingKey.value = null
            timer = null
        }, timeout)

        if (buildMessage) {
            const pendingMsg = buildMessage('pending', context)
            if (pendingMsg) {
                ui.showToast(pendingMsg.text, {
                    type: pendingMsg.type ?? 'info',
                    icon: pendingMsg.icon ?? '⚠️',
                    duration: pendingMsg.duration ?? timeout,
                })
            }
        }
    }

    return {
        requestDelete,
        pendingKey,
    }
}

