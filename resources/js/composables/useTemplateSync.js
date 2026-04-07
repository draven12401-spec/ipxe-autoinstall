/**
 * Template Store 동기화 Composable
 * 
 * 여러 Store의 데이터를 템플릿에 병합하고 dirty 플래그를 관리합니다.
 * 새로운 Store가 추가되면 이 파일만 수정하면 됩니다.
 */

import { usePartitionStore } from '@/stores/partitionStore'
import { usePackageStore } from '@/stores/packageStore'
// import { useNetworkStore } from '@/stores/networkStore'

export function useTemplateSync() {
    /**
     * 여러 Store의 데이터를 템플릿에 병합하여 PUT /api/kickstart/templates/:id 요청용 payload 생성
     * 서버 관리 필드(templateId, createdAt, modifiedAt)는 제외하고, 백엔드 UpdateTemplateRequest가 허용하는 필드만 포함
     *
     * @param {Object} template - 병합할 기본 템플릿 객체
     * @returns {Object} 수정 API 요청 body (name, tag, hostname, rootPwd, partitions, packages, network 만)
     */
    function mergeStoreData(template) {
        const partitionStore = usePartitionStore()
        const packageStore = usePackageStore()

        const partitions =
            partitionStore.templateId === template.templateId
                ? partitionStore.items
                : (template.partitions ?? [])

        // 기본 payload (template 원본 기준)
        const payload = {
            name: template.name ?? '',
            tag: template.tag ?? 'web',
            hostname: template.hostname ?? null,
            rootPwd: template.rootPwd ?? null,
            partitions,
            packages: template.packages ?? null,
            network: template.network ?? null,
        }

        // packagesStore에서 현재 템플릿에 대한 선택 상태가 있으면 그것을 우선 사용
        if (packageStore.templateId === template.templateId) {
            payload.packages = {
                selectedEnvironmentId: packageStore.selectedEnvironmentId,
                selectedGroupIds: [...packageStore.selectedGroupIds],
                selectedPackageIds: [...packageStore.selectedPackageIds],
            }
        }
        // const networkStore = useNetworkStore()
        // if (networkStore.templateId === template.templateId) {
        //     payload.network = networkStore.config
        // }

        return payload
    }
    
    /**
     * 모든 관련 Store의 dirty 플래그를 초기화
     */
    function clearAllDirtyFlags() {
        const partitionStore = usePartitionStore()
        const packageStore = usePackageStore()

        partitionStore.dirty = false
        packageStore.dirty = false
        
        // const networkStore = useNetworkStore()
        // networkStore.dirty = false
    }
    
    /**
     * 모든 관련 Store에 변경사항이 있는지 확인
     * 
     * @param {Object} templateStore - 템플릿 스토어 인스턴스
     * @returns {boolean} 변경사항이 있으면 true
     */
    function hasAnyChanges(templateStore) {
        const partitionStore = usePartitionStore()
        const packageStore = usePackageStore()
        
        return templateStore.dirty 
            || partitionStore.dirty
            || packageStore.dirty
    }
    
    return {
        mergeStoreData,
        clearAllDirtyFlags,
        hasAnyChanges
    }
}
