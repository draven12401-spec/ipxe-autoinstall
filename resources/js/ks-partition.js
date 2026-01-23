/* ============================================
   RockyLinux Kickstart Partition Template Manager - Application Logic
   ============================================
   
   참조하는 Blade 파일:
   - resources/views/kickstart/partition.blade.php (라인 376)
   ============================================ */

// ============================================
// API Configuration
// ============================================
const API_URL = '/api/kickstart/templates';

// ============================================
// Template List Management
// ============================================
let templates = [];

let currentTemplateId = null;

// ============================================
// State Management (Current Template)
// ============================================
const state = {
    // Volume Groups (VG 관리)
    volumeGroups: [
        {
            id: 'vg-os',
            name: 'vg-os',
            disk: 'os',
            lvs: [
                { id: 'lv-home', name: 'home', mount: '/home', fs: 'xfs', size: 1024, grow: false },
                { id: 'lv-root', name: 'root', mount: '/', fs: 'xfs', size: 0, grow: true }
            ]
        },
        {
            id: 'vg-data',
            name: 'vg-data',
            disk: 'data',
            lvs: [
                { id: 'lv-data', name: 'data', mount: '/data', fs: 'xfs', size: 0, grow: true }
            ]
        }
    ],
    
    // OS Disk Partitions
    osPartitions: [
        { id: 'boot-efi', mount: '/boot/efi', fs: 'efi', size: 1024, type: 'required', locked: true, grow: false, vgId: null },
        { id: 'boot', mount: '/boot', fs: 'xfs', size: 1024, type: 'required', locked: true, grow: false, vgId: null },
        { id: 'swap', mount: 'swap', fs: 'swap', size: 4096, type: 'standard', locked: false, grow: false, vgId: null }
    ],
    
    // Data Disk
    dataEnabled: true,
    dataPartitions: []
};

// Current modal context
let currentAddPartitionDisk = 'os';
let currentVgModalDisk = 'os';
let editingPartition = null; // { disk: 'os'|'data', type: 'standard'|'lv', index: number, vgId?: string }
let pendingDeleteAction = null; // { type: 'osPartition'|'dataPartition'|'lv', index: number, vgId?: string }

// ============================================
// Initialize
// ============================================
document.addEventListener('DOMContentLoaded', async function() {
    await loadTemplatesFromServer();
    initDataDiskToggle();
    renderAll();
});

// ============================================
// DTO Conversion Functions (Backend ↔ Frontend)
// ============================================

/**
 * UI State → Backend DTO 변환
 * 
 * 프론트엔드의 중첩 구조를 백엔드 DTO의 flat 배열로 변환
 */
function convertStateToDto(templateName, templateTag, templateId = null) {
    const partitions = [];
    
    // 1. OS 디스크 - Standard 파티션 (vgId가 없는 것들)
    state.osPartitions.filter(p => !p.vgId).forEach(part => {
        partitions.push({
            partitionId: part.partitionId || null,  // 기존 partitionId 유지
            onDisk: '__OS_DISK__',
            mountPoint: part.mount,
            size: part.grow ? 0 : part.size,
            isGrow: part.grow,
            fileSystem: part.fs === 'efi' ? 'xfs' : part.fs,  // efi는 xfs로 매핑
            vgName: null,
            lvName: null,
        });
    });
    
    // 2. OS 디스크 - LVM (VG별로 처리)
    getVgsForDisk('os').forEach(vg => {
        vg.lvs.forEach(lv => {
            partitions.push({
                partitionId: lv.partitionId || null,  // 기존 partitionId 유지
                onDisk: '__OS_DISK__',
                mountPoint: lv.mount,
                size: lv.grow ? 0 : lv.size,
                isGrow: lv.grow,
                fileSystem: lv.fs,
                vgName: vg.name,
                lvName: lv.name,
            });
        });
    });
    
    // 3. Data 디스크 활성화된 경우만
    if (state.dataEnabled) {
        // Data 디스크 - Standard 파티션
        state.dataPartitions.filter(p => !p.vgId).forEach(part => {
            partitions.push({
                partitionId: part.partitionId || null,  // 기존 partitionId 유지
                onDisk: '__DATA_DISK__',
                mountPoint: part.mount,
                size: part.grow ? 0 : part.size,
                isGrow: part.grow,
                fileSystem: part.fs,
                vgName: null,
                lvName: null,
            });
        });
        
        // Data 디스크 - LVM
        getVgsForDisk('data').forEach(vg => {
            vg.lvs.forEach(lv => {
                partitions.push({
                    partitionId: lv.partitionId || null,  // 기존 partitionId 유지
                    onDisk: '__DATA_DISK__',
                    mountPoint: lv.mount,
                    size: lv.grow ? 0 : lv.size,
                    isGrow: lv.grow,
                    fileSystem: lv.fs,
                    vgName: vg.name,
                    lvName: lv.name,
                });
            });
        });
    }
    
    return {
        templateId: templateId,  // 수정 시 기존 templateId 전달 (null이면 신규)
        name: templateName,
        tag: templateTag,  // type → tag
        partitions: partitions,
        // kickstartCode는 서버에서 생성하므로 전송하지 않음
    };
}

/**
 * Backend DTO → UI State 변환
 * 
 * 백엔드 DTO의 flat 배열을 프론트엔드의 중첩 구조로 역변환
 */
function convertDtoToState(dto) {
    const volumeGroups = [];
    const osPartitions = [];
    const dataPartitions = [];
    let dataEnabled = false;
    
    // VG 이름으로 그룹화하기 위한 맵
    const vgMap = new Map();  // vgName+disk → { vg 객체 }
    
    if (!dto.partitions || !Array.isArray(dto.partitions)) {
        return { volumeGroups, osPartitions, dataPartitions, dataEnabled };
    }
    
    dto.partitions.forEach((part, index) => {
        const isOsDisk = part.onDisk === '__OS_DISK__';
        const diskType = isOsDisk ? 'os' : 'data';
        
        if (!isOsDisk) {
            dataEnabled = true;
        }
        
        // LVM 파티션인 경우 (vgName이 있음)
        if (part.vgName) {
            const vgKey = `${part.vgName}-${diskType}`;
            
            if (!vgMap.has(vgKey)) {
                const newVg = {
                    id: `vg-${part.vgName}-${Date.now()}-${index}`,
                    name: part.vgName,
                    disk: diskType,
                    lvs: []
                };
                vgMap.set(vgKey, newVg);
                volumeGroups.push(newVg);
            }
            
            const vg = vgMap.get(vgKey);
            vg.lvs.push({
                id: `lv-${part.lvName || 'unknown'}-${Date.now()}-${index}`,
                partitionId: part.partitionId || null,  // 백엔드 partitionId 보존
                name: part.lvName || 'unknown',
                mount: part.mountPoint,
                fs: part.fileSystem,
                size: part.isGrow ? 0 : part.size,
                grow: part.isGrow,
            });
        }
        // Standard 파티션인 경우
        else {
            const partObj = {
                id: `part-${index}-${Date.now()}`,
                partitionId: part.partitionId || null,  // 백엔드 partitionId 보존
                mount: part.mountPoint,
                fs: part.fileSystem,
                size: part.isGrow ? 0 : part.size,
                type: isRequiredPartition(part.mountPoint) ? 'required' : 'standard',
                locked: isRequiredPartition(part.mountPoint),
                grow: part.isGrow,
                vgId: null,
            };
            
            if (isOsDisk) {
                osPartitions.push(partObj);
            } else {
                dataPartitions.push(partObj);
            }
        }
    });
    
    return { volumeGroups, osPartitions, dataPartitions, dataEnabled };
}

/**
 * 필수 파티션 여부 확인 (잠금 처리용)
 */
function isRequiredPartition(mountPoint) {
    return ['/boot', '/boot/efi'].includes(mountPoint);
}

/**
 * 서버 응답(TemplateResource)을 로컬 템플릿 객체로 변환
 */
function convertServerResponseToTemplate(serverData) {
    console.log('convertServerResponseToTemplate - 서버 데이터:', serverData);
    console.log('convertServerResponseToTemplate - templateId:', serverData.templateId);
    
    const stateData = convertDtoToState(serverData);
    
    const converted = {
        id: serverData.name,  // UI 식별자 (name 사용)
        templateId: serverData.templateId || null,  // 백엔드 시퀀스 ID (수정 시 필수)
        name: serverData.name,
        type: serverData.tag,  // tag → type (UI용)
        createdAt: serverData.createdAt || new Date().toISOString().slice(0, 16).replace('T', ' '),
        modifiedAt: serverData.modifiedAt || new Date().toISOString().slice(0, 16).replace('T', ' '),
        volumeGroups: stateData.volumeGroups,
        osPartitions: stateData.osPartitions,
        dataEnabled: stateData.dataEnabled,
        dataPartitions: stateData.dataPartitions,
    };
    
    console.log('convertServerResponseToTemplate - 변환된 객체:', converted);
    return converted;
}

// ============================================
// API Functions
// ============================================
async function loadTemplatesFromServer() {
    try {
        const response = await fetch(API_URL);
        if (response.ok) {
            const result = await response.json();
            
            // 서버 응답 형식 처리 (data 배열 또는 직접 배열)
            const dataArray = result.data || result;
            
            if (Array.isArray(dataArray) && dataArray.length > 0) {
                // 서버 DTO → 로컬 UI 구조로 변환
                templates = dataArray.map(dto => {
                    const converted = convertServerResponseToTemplate(dto);
                    console.log('템플릿 변환:', { 
                        name: converted.name, 
                        templateId: converted.templateId,
                        id: converted.id 
                    });
                    return converted;
                });
                currentTemplateId = templates[0].id;
                console.log('템플릿 로드 완료. 첫 번째 템플릿 templateId:', templates[0].templateId);
            } else {
                templates = [];
                currentTemplateId = null;
            }
        }
    } catch (error) {
        console.error('템플릿 로드 실패:', error);
        templates = [];
        currentTemplateId = null;
    }
    renderTemplateList();
    if (currentTemplateId) {
        loadCurrentTemplate();
    }
}

/**
 * 템플릿 신규 생성
 * POST /api/kickstart/templates
 */
async function createTemplateToServer(templateName, templateTag) {
    try {
        // UI State → Backend DTO 변환 (templateId는 명시적으로 null)
        const dto = convertStateToDto(templateName, templateTag, null);
        delete dto.templateId;
        
        console.log('=== createTemplateToServer 호출됨 ===');
        console.log('Creating new template - DTO (변환 전):', dto);
        console.log('DTO.templateId (변환 전):', dto.templateId);
        
        // templateId를 명시적으로 제거 (신규 생성이므로)
        delete dto.templateId;
        
        console.log('Creating new template - DTO (변환 후):', dto);
        console.log('DTO.templateId (변환 후):', dto.templateId);
        
        const response = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(dto)
        });
        
        if (response.ok) {
            const result = await response.json();
            console.log('Server response:', result);
            return { success: true, data: result };
        } else {
            const errorData = await response.json().catch(() => ({}));
            console.error('Server error:', errorData);
            return { success: false, error: errorData };
        }
    } catch (error) {
        console.error('템플릿 생성 실패:', error);
        return { success: false, error: error.message };
    }
}

/**
 * 템플릿 수정
 * PUT /api/kickstart/templates/{templateId}
 */
async function updateTemplateToServer(templateName, templateTag, templateId) {
    try {
        console.log('updateTemplateToServer 호출됨:', { templateName, templateTag, templateId });
        
        if (!templateId) {
            console.error('Template ID가 없습니다!');
            return { success: false, error: { message: 'Template ID is required for update' } };
        }
        
        // UI State → Backend DTO 변환 (templateId 포함)
        const dto = convertStateToDto(templateName, templateTag, templateId);
        delete dto.templateId;
        
        const requestUrl = `${API_URL}/${templateId}`;
        console.log('PUT 요청 URL:', requestUrl);
        console.log('PUT 요청 DTO:', dto);
        
        const response = await fetch(requestUrl, {
            method: 'PUT',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
             },
            body: JSON.stringify(dto)
        });

        console.log('[PUT] status:', response.status);
        console.log('[PUT] content-type:', response.headers.get('content-type'));

        // const raw = await response.text();
        // console.log('[PUT] raw(head):', raw.slice(0, 300));
        
        if (response.ok) {
            const result = await response.json();
            console.log('Server response:', result);
            return { success: true, data: result };
        } else {
            const errorData = await response.json().catch(() => ({}));
            console.error('Server error:', errorData);
            return { success: false, error: errorData };
        }
    } catch (error) {
        console.error('템플릿 수정 실패:', error);
        return { success: false, error: error.message };
    }
}

async function deleteTemplateFromServer(name) {
    try {
        const response = await fetch(`${API_URL}?name=${encodeURIComponent(name)}`, {
            method: 'DELETE'
        });
        return response.ok;
    } catch (error) {
        console.error('템플릿 삭제 실패:', error);
        return false;
    }
}

async function updatePxeMenu() {
    try {
        const response = await fetch('/api/kickstart/ipxe-menu/update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        return result.success;
    } catch (error) {
        console.error('PXE 메뉴 업데이트 실패:', error);
        return false;
    }
}

// ============================================
// Template List Rendering
// ============================================
function renderTemplateList() {
    const container = document.getElementById('templateList');
    const countBadge = document.getElementById('templateCountBadge');
    
    if (!container) return;
    
    if (countBadge) {
        countBadge.textContent = templates.length;
    }
    
    let html = '';
    templates.forEach(tpl => {
        const isActive = tpl.id === currentTemplateId;
        const badgeClass = `badge-${tpl.type}`;
        const typeLabel = tpl.type.toUpperCase();
        
        html += `
            <div class="template-item ${isActive ? 'active' : ''}" onclick="selectTemplate('${tpl.id}')">
                <div class="template-header">
                    <span class="template-name">${tpl.name}</span>
                    <div class="template-actions">
                        <span class="template-badge ${badgeClass}">${typeLabel}</span>
                        <button class="btn-icon btn-delete btn-template-delete" onclick="event.stopPropagation(); deleteTemplate('${tpl.id}')" title="템플릿 삭제">🗑️</button>
                    </div>
                </div>
                <div class="template-meta">
                    <span>📅 생성: ${tpl.createdAt}</span>
                </div>
                <div class="template-meta">
                    <span>✏️ 수정: ${tpl.modifiedAt}</span>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function selectTemplate(templateId) {
    currentTemplateId = templateId;
    renderTemplateList();
    
    // Load template data
    const template = templates.find(t => t.id === templateId);
    console.log('selectTemplate - 선택된 템플릿:', {
        id: templateId,
        template: template,
        templateId: template?.templateId
    });
    
    if (template) {
        // Load name and type
        const nameInput = document.getElementById('editTemplateName');
        const typeSelect = document.getElementById('editTemplateType');
        
        if (nameInput) {
            nameInput.value = template.name;
        }
        if (typeSelect) {
            typeSelect.value = template.type;
        }
        
        // Load partition data into state (deep copy to avoid reference issues)
        state.volumeGroups = JSON.parse(JSON.stringify(template.volumeGroups || []));
        state.osPartitions = JSON.parse(JSON.stringify(template.osPartitions || []));
        state.dataEnabled = template.dataEnabled !== undefined ? template.dataEnabled : false;
        state.dataPartitions = JSON.parse(JSON.stringify(template.dataPartitions || []));
        
        // Update data disk toggle UI
        const toggle = document.getElementById('useDataDisk');
        if (toggle) {
            toggle.checked = state.dataEnabled;
            updateDataDiskVisibility(state.dataEnabled);
        }
        
        // Re-render all
        renderAll();
    }
}

// Load current template on page load
function loadCurrentTemplate() {
    const template = templates.find(t => t.id === currentTemplateId);
    if (template) {
        // Load name and type
        const nameInput = document.getElementById('editTemplateName');
        const typeSelect = document.getElementById('editTemplateType');
        
        if (nameInput) {
            nameInput.value = template.name;
        }
        if (typeSelect) {
            typeSelect.value = template.type;
        }
        
        // Load partition data into state (deep copy)
        state.volumeGroups = JSON.parse(JSON.stringify(template.volumeGroups || []));
        state.osPartitions = JSON.parse(JSON.stringify(template.osPartitions || []));
        state.dataEnabled = template.dataEnabled !== undefined ? template.dataEnabled : false;
        state.dataPartitions = JSON.parse(JSON.stringify(template.dataPartitions || []));
        
        // Update data disk toggle UI
        const toggle = document.getElementById('useDataDisk');
        if (toggle) {
            toggle.checked = state.dataEnabled;
        }
    }
}

// ============================================
// Delete Template
// ============================================
function deleteTemplate(templateId) {
    const template = templates.find(t => t.id === templateId);
    if (!template) return;
    
    // Can't delete the last template
    if (templates.length <= 1) {
        alert('마지막 템플릿은 삭제할 수 없습니다.');
        return;
    }
    
    openConfirmModal(
        `"${template.name}" 템플릿을 삭제하시겠습니까?`,
        { type: 'template', templateId: templateId }
    );
}

// ============================================
// New Template Modal
// ============================================
function openNewTemplateModal() {
    const overlay = document.getElementById('newTemplateModalOverlay');
    
    // Reset form
    document.getElementById('newTemplateName').value = '';
    document.getElementById('newTemplateType').value = 'db';
    
    if (overlay) {
        overlay.classList.add('active');
        document.getElementById('newTemplateName').focus();
    }
}

function closeNewTemplateModal() {
    const overlay = document.getElementById('newTemplateModalOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

function createNewTemplate() {
    const name = document.getElementById('newTemplateName').value.trim();
    const type = document.getElementById('newTemplateType').value;
    
    if (!name) {
        alert('템플릿 이름을 입력하세요.');
        return;
    }
    
    // Check for duplicate name
    if (templates.some(t => t.name === name)) {
        alert('이미 존재하는 템플릿 이름입니다.');
        return;
    }
    
    const now = new Date();
    const timestamp = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    
    // Default partition data for new template
    const defaultVolumeGroups = [
        {
            id: 'vg-os-' + Date.now(),
            name: 'vg-os',
            disk: 'os',
            lvs: []
        }
    ];
    
    const defaultOsPartitions = [
        { id: 'boot-efi-' + Date.now(), mount: '/boot/efi', fs: 'efi', size: 1024, type: 'required', locked: true, grow: false, vgId: null },
        { id: 'boot-' + Date.now(), mount: '/boot', fs: 'xfs', size: 1024, type: 'required', locked: true, grow: false, vgId: null }
    ];
    
    // Load default data into state first (서버 저장 전에 state 설정)
    state.volumeGroups = JSON.parse(JSON.stringify(defaultVolumeGroups));
    state.osPartitions = JSON.parse(JSON.stringify(defaultOsPartitions));
    state.dataEnabled = false;
    state.dataPartitions = [];
    
    // 로컬 템플릿 객체 생성 (UI용)
    const newTemplate = {
        id: name,
        templateId: null,  // 서버에서 할당 받을 ID
        name: name,
        type: type,
        createdAt: timestamp,
        modifiedAt: timestamp,
        volumeGroups: defaultVolumeGroups,
        osPartitions: defaultOsPartitions,
        dataEnabled: false,
        dataPartitions: [],
    };
    
    templates.unshift(newTemplate);
    currentTemplateId = newTemplate.id;
    
    // 서버에 저장 (DTO 형식으로 변환하여 전송) - 새 템플릿이므로 POST 사용
    createTemplateToServer(name, type).then(result => {
        if (result.success) {
            // 서버 응답에서 templateId 업데이트
            const serverTemplate = result.data?.data?.template || result.data?.template;
            if (serverTemplate) {
                newTemplate.templateId = serverTemplate.templateId;
                newTemplate.name = serverTemplate.name;
                newTemplate.id = serverTemplate.name;
                currentTemplateId = serverTemplate.name;
                console.log('New template created with templateId:', serverTemplate.templateId);
            }
            
            showToast('✅ 새 템플릿이 생성되었습니다');
            renderTemplateList();
            
            // PXE 메뉴 업데이트
            setTimeout(() => {
                updatePxeMenu().then(menuUpdated => {
                    if (menuUpdated) {
                        showToast('📋 PXE 메뉴가 업데이트되었습니다');
                    } else {
                        showToast('⚠️ PXE 메뉴 업데이트 실패');
                    }
                });
            }, 500);
        } else {
            showToast('⚠️ 서버 저장 실패: ' + (result.error?.message || '알 수 없는 오류'));
        }
    });
    
    // Update data disk toggle
    const toggle = document.getElementById('useDataDisk');
    if (toggle) {
        toggle.checked = false;
        updateDataDiskVisibility(false);
    }
    
    closeNewTemplateModal();
    renderTemplateList();
    
    // Update editor UI
    const nameInput = document.getElementById('editTemplateName');
    const typeSelect = document.getElementById('editTemplateType');
    if (nameInput) nameInput.value = name;
    if (typeSelect) typeSelect.value = type;
    
    renderAll();
}

// ============================================
// Data Disk Toggle
// ============================================
function initDataDiskToggle() {
    const toggle = document.getElementById('useDataDisk');
    if (toggle) {
        updateDataDiskVisibility(toggle.checked);
        
        toggle.addEventListener('change', function() {
            state.dataEnabled = this.checked;
            updateDataDiskVisibility(this.checked);
            renderAll();
        });
    }
}

function updateDataDiskVisibility(enabled) {
    const content = document.getElementById('dataDiskContent');
    const actions = document.getElementById('dataDiskActions');
    const section = document.getElementById('dataDiskSection');
    
    if (content) {
        content.style.display = enabled ? 'block' : 'none';
    }
    if (actions) {
        actions.style.display = enabled ? 'flex' : 'none';
    }
    if (section) {
        if (enabled) {
            section.classList.remove('disabled');
        } else {
            section.classList.add('disabled');
        }
    }
}

// ============================================
// Render All
// ============================================
function renderAll() {
    renderOsPartitionTable();
    renderOsTree();
    renderDataPartitionTable();
    renderDataTree();
    renderCodePreview();
}

// ============================================
// Helper Functions
// ============================================

// PV 이름 자동 생성
function generatePvName(vgName) {
    const suffix = vgName.startsWith('vg-') ? vgName.slice(3) : vgName;
    return `pv.${suffix}`;
}

// Get VG by ID
function getVgById(vgId) {
    return state.volumeGroups.find(vg => vg.id === vgId);
}

// Get VGs for a specific disk
function getVgsForDisk(disk) {
    return state.volumeGroups.filter(vg => vg.disk === disk);
}

// Get assignment label
function getAssignmentLabel(part) {
    if (part.vgId) {
        const vg = getVgById(part.vgId);
        return vg ? vg.name : 'Unknown VG';
    }
    return part.type === 'required' ? '필수' : 'Standard';
}

// Get assignment class
function getAssignmentClass(part) {
    if (part.vgId) return 'lvm';
    return part.type === 'required' ? 'required' : 'standard';
}

// ============================================
// OS Partition Table Rendering
// ============================================
function renderOsPartitionTable() {
    const container = document.getElementById('osPartitionList');
    if (!container) return;
    
    let html = '';
    
    // Standard/Required partitions
    state.osPartitions.forEach((part, index) => {
        const isLocked = part.locked;
        const assignLabel = getAssignmentLabel(part);
        const assignClass = getAssignmentClass(part);
        
        let sizeHtml = part.grow ? 
            '<span class="grow-badge">--grow</span>' : 
            `<span>${part.size}</span>`;
        
        html += `
            <div class="partition-row" data-index="${index}">
                <span>📁</span>
                <span>${part.mount}</span>
                <span class="row-type ${assignClass}">${assignLabel}</span>
                ${sizeHtml}
                <span>${part.fs}</span>
                <div class="row-actions">
                    ${!isLocked ? `
                        <button class="btn-icon btn-edit" onclick="openEditPartitionModal('os', 'standard', ${index})" title="편집">✏️</button>
                        <button class="btn-icon btn-delete" onclick="removeOsPartition(${index})" title="삭제">🗑️</button>
                    ` : '<span></span>'}
                </div>
            </div>
        `;
    });
    
    // LV rows for OS disk VGs
    const osVgs = getVgsForDisk('os');
    osVgs.forEach(vg => {
        vg.lvs.forEach((lv, lvIndex) => {
            let sizeHtml = lv.grow ? 
                '<span class="grow-badge">--grow</span>' : 
                `<span>${lv.size}</span>`;
            
            html += `
                <div class="partition-row" data-vg="${vg.id}" data-lv-index="${lvIndex}">
                    <span>📁</span>
                    <span>${lv.mount}</span>
                    <span class="row-type lvm">${vg.name}</span>
                    ${sizeHtml}
                    <span>${lv.fs}</span>
                    <div class="row-actions">
                        <button class="btn-icon btn-edit" onclick="openEditPartitionModal('os', 'lv', ${lvIndex}, '${vg.id}')" title="편집">✏️</button>
                        <button class="btn-icon btn-delete" onclick="removeLv('${vg.id}', ${lvIndex})" title="삭제">🗑️</button>
                    </div>
                </div>
            `;
        });
    });
    
    container.innerHTML = html;
}

// ============================================
// Data Partition Table Rendering
// ============================================
function renderDataPartitionTable() {
    const container = document.getElementById('dataPartitionList');
    if (!container) return;
    
    let html = '';
    
    // Standard partitions
    state.dataPartitions.forEach((part, index) => {
        const assignLabel = part.vgId ? getVgById(part.vgId)?.name || 'Unknown' : 'Standard';
        const assignClass = part.vgId ? 'lvm' : 'standard';
        
        let sizeHtml = part.grow ? 
            '<span class="grow-badge">--grow</span>' : 
            `<span>${part.size}</span>`;
        
        html += `
            <div class="partition-row" data-index="${index}">
                <span>📁</span>
                <span>${part.mount}</span>
                <span class="row-type ${assignClass}">${assignLabel}</span>
                ${sizeHtml}
                <span>${part.fs}</span>
                <div class="row-actions">
                    <button class="btn-icon btn-edit" onclick="openEditPartitionModal('data', 'standard', ${index})" title="편집">✏️</button>
                    <button class="btn-icon btn-delete" onclick="removeDataPartition(${index})" title="삭제">🗑️</button>
                </div>
            </div>
        `;
    });
    
    // LV rows for Data disk VGs
    const dataVgs = getVgsForDisk('data');
    dataVgs.forEach(vg => {
        vg.lvs.forEach((lv, lvIndex) => {
            let sizeHtml = lv.grow ? 
                '<span class="grow-badge">--grow</span>' : 
                `<span>${lv.size}</span>`;
            
            html += `
                <div class="partition-row" data-vg="${vg.id}" data-lv-index="${lvIndex}">
                    <span>📁</span>
                    <span>${lv.mount}</span>
                    <span class="row-type lvm">${vg.name}</span>
                    ${sizeHtml}
                    <span>${lv.fs}</span>
                    <div class="row-actions">
                        <button class="btn-icon btn-edit" onclick="openEditPartitionModal('data', 'lv', ${lvIndex}, '${vg.id}')" title="편집">✏️</button>
                        <button class="btn-icon btn-delete" onclick="removeLv('${vg.id}', ${lvIndex})" title="삭제">🗑️</button>
                    </div>
                </div>
            `;
        });
    });
    
    container.innerHTML = html;
}

// ============================================
// OS Tree Rendering
// ============================================
function renderOsTree() {
    const container = document.getElementById('osTreePreview');
    if (!container) return;
    
    const osVgs = getVgsForDisk('os');
    
    let html = `
        <div class="tree-line">
            <span class="tree-icon">💾</span>
            <span class="tree-var">__OS_DISK__</span>
        </div>
    `;
    
    // Standard/Required partitions
    const standardParts = state.osPartitions.filter(p => !p.vgId);
    
    standardParts.forEach((part, index) => {
        const isLast = index === standardParts.length - 1 && osVgs.length === 0;
        const connector = isLast ? '└─' : '├─';
        const fsInfo = part.fs === 'swap' ? '' : `, ${part.fs}`;
        const sizeInfo = part.grow ? '--grow' : `${part.size} MB`;
        
        html += `
            <div class="tree-line indent-1">
                <span class="tree-connector">${connector}</span>
                <span class="tree-icon">📁</span>
                <span class="tree-mount">${part.mount}</span>
                <span class="tree-size">(${sizeInfo}${fsInfo})</span>
            </div>
        `;
    });
    
    // VGs with their LVs
    osVgs.forEach((vg, vgIndex) => {
        const isLastVg = vgIndex === osVgs.length - 1;
        const pvName = generatePvName(vg.name);
        
        html += `
            <div class="tree-line indent-1">
                <span class="tree-connector">${isLastVg ? '└─' : '├─'}</span>
                <span class="tree-icon">🗄️</span>
                <span class="tree-pv">${pvName}</span>
                <span class="tree-size">(--grow)</span>
                <span class="tree-connector">──►</span>
                <span class="tree-icon">📦</span>
                <span class="tree-vg">${vg.name}</span>
            </div>
        `;
        
        vg.lvs.forEach((lv, lvIndex) => {
            const isLastLv = lvIndex === vg.lvs.length - 1;
            const lvConnector = isLastLv ? '└─' : '├─';
            const sizeInfo = lv.grow ? '--grow' : `${lv.size} MB`;
            
            html += `
                <div class="tree-line indent-2">
                    <span class="tree-connector">${lvConnector}</span>
                    <span class="tree-icon">📁</span>
                    <span class="tree-lv">${lv.name}</span>
                    <span>→</span>
                    <span class="tree-mount">${lv.mount}</span>
                    <span class="tree-size">(${sizeInfo})</span>
                </div>
            `;
        });
    });
    
    container.innerHTML = html;
}

// ============================================
// Data Tree Rendering
// ============================================
function renderDataTree() {
    const container = document.getElementById('dataTreePreview');
    if (!container) return;
    
    const dataVgs = getVgsForDisk('data');
    
    let html = `
        <div class="tree-line">
            <span class="tree-icon">📦</span>
            <span class="tree-var">__DATA_DISK__</span>
        </div>
    `;
    
    // Standard partitions
    const standardParts = state.dataPartitions.filter(p => !p.vgId);
    
    standardParts.forEach((part, index) => {
        const isLast = index === standardParts.length - 1 && dataVgs.length === 0;
        const connector = isLast ? '└─' : '├─';
        const sizeInfo = part.grow ? '--grow' : `${part.size} MB`;
        
        html += `
            <div class="tree-line indent-1">
                <span class="tree-connector">${connector}</span>
                <span class="tree-icon">📁</span>
                <span class="tree-mount">${part.mount}</span>
                <span class="tree-size">(${sizeInfo}, ${part.fs})</span>
            </div>
        `;
    });
    
    // VGs with their LVs
    dataVgs.forEach((vg, vgIndex) => {
        const isLastVg = vgIndex === dataVgs.length - 1;
        const pvName = generatePvName(vg.name);
        
        html += `
            <div class="tree-line indent-1">
                <span class="tree-connector">${isLastVg ? '└─' : '├─'}</span>
                <span class="tree-icon">🗄️</span>
                <span class="tree-pv">${pvName}</span>
                <span class="tree-size">(--grow)</span>
                <span class="tree-connector">──►</span>
                <span class="tree-icon">📦</span>
                <span class="tree-vg">${vg.name}</span>
            </div>
        `;
        
        vg.lvs.forEach((lv, lvIndex) => {
            const isLastLv = lvIndex === vg.lvs.length - 1;
            const lvConnector = isLastLv ? '└─' : '├─';
            const sizeInfo = lv.grow ? '--grow' : `${lv.size} MB`;
            
            html += `
                <div class="tree-line indent-2">
                    <span class="tree-connector">${lvConnector}</span>
                    <span class="tree-icon">📁</span>
                    <span class="tree-lv">${lv.name}</span>
                    <span>→</span>
                    <span class="tree-mount">${lv.mount}</span>
                    <span class="tree-size">(${sizeInfo})</span>
                </div>
            `;
        });
    });
    
    container.innerHTML = html;
}

// ============================================
// Kickstart Code Generation (순수 텍스트)
// ============================================
function generateKickstartCode() {
    let lines = [];
    
    // 헤더 주석
    lines.push('# 자동 생성된 파티션 설정');
    lines.push('#');
    lines.push('# 사용 전 변수 치환 필요:');
    lines.push('#   __OS_DISK__   → 실제 OS 디스크 경로 (예: /dev/disk/by-id/...)');
    lines.push('#   __DATA_DISK__ → 실제 Data 디스크 경로');
    lines.push('');
    
    // ignoredisk 설정
    let diskList = '__OS_DISK__';
    if (state.dataEnabled) {
        diskList += ',__DATA_DISK__';
    }
    lines.push(`ignoredisk --only-use=${diskList}`);
    lines.push('clearpart --all --initlabel');
    lines.push('bootloader --boot-drive=__OS_DISK__');
    lines.push('');
    
    // OS 디스크 - Standard 파티션
    lines.push('# OS 디스크 - Standard 파티션');
    state.osPartitions.filter(p => !p.vgId).forEach(part => {
        const sizeOption = part.grow ? '--size=1024 --grow' : `--size=${part.size}`;
        lines.push(`part ${part.mount} --fstype="${part.fs}" --ondisk=__OS_DISK__ ${sizeOption}`);
    });
    
    // OS 디스크 - LVM (각 VG)
    const osVgs = getVgsForDisk('os');
    osVgs.forEach(vg => {
        if (vg.lvs.length > 0) {
            const pvName = generatePvName(vg.name);
            lines.push('');
            lines.push(`# OS 디스크 - LVM (${vg.name})`);
            lines.push(`part ${pvName} --fstype="lvmpv" --ondisk=__OS_DISK__ --size=1024 --grow`);
            lines.push(`volgroup ${vg.name} --pesize=4096 ${pvName}`);
            
            // 고정 크기 LV 먼저
            vg.lvs.filter(lv => !lv.grow).forEach(lv => {
                lines.push(`logvol ${lv.mount} --fstype="${lv.fs}" --size=${lv.size} --name=${lv.name} --vgname=${vg.name}`);
            });
            
            // grow LV 나중에
            vg.lvs.filter(lv => lv.grow).forEach(lv => {
                lines.push(`logvol ${lv.mount} --fstype="${lv.fs}" --size=1024 --grow --name=${lv.name} --vgname=${vg.name}`);
            });
        }
    });
    
    // Data 디스크
    if (state.dataEnabled) {
        // Data 디스크 - Standard 파티션
        const dataStandardParts = state.dataPartitions.filter(p => !p.vgId);
        if (dataStandardParts.length > 0) {
            lines.push('');
            lines.push('# Data 디스크 - Standard 파티션');
            dataStandardParts.forEach(part => {
                const sizeOption = part.grow ? '--size=1024 --grow' : `--size=${part.size}`;
                lines.push(`part ${part.mount} --fstype="${part.fs}" --ondisk=__DATA_DISK__ ${sizeOption}`);
            });
        }
        
        // Data 디스크 - LVM
        const dataVgs = getVgsForDisk('data');
        dataVgs.forEach(vg => {
            if (vg.lvs.length > 0) {
                const pvName = generatePvName(vg.name);
                lines.push('');
                lines.push(`# Data 디스크 - LVM (${vg.name})`);
                lines.push(`part ${pvName} --fstype="lvmpv" --ondisk=__DATA_DISK__ --size=1024 --grow`);
                lines.push(`volgroup ${vg.name} --pesize=4096 ${pvName}`);
                
                vg.lvs.filter(lv => !lv.grow).forEach(lv => {
                    lines.push(`logvol ${lv.mount} --fstype="${lv.fs}" --size=${lv.size} --name=${lv.name} --vgname=${vg.name}`);
                });
                
                vg.lvs.filter(lv => lv.grow).forEach(lv => {
                    lines.push(`logvol ${lv.mount} --fstype="${lv.fs}" --size=1024 --grow --name=${lv.name} --vgname=${vg.name}`);
                });
            }
        });
    }
    
    return lines.join('\n');
}

// ============================================
// Code Preview Rendering (HTML용)
// ============================================
function renderCodePreview() {
    const container = document.getElementById('codeContent');
    if (!container) return;
    
    let diskList = '__OS_DISK__';
    if (state.dataEnabled) {
        diskList += ',__DATA_DISK__';
    }
    
    let code = `<span class="comment"># 자동 생성된 파티션 설정</span>

<span class="keyword">ignoredisk</span> --only-use=<span class="var">${diskList}</span>
<span class="keyword">clearpart</span> --all --initlabel
<span class="keyword">bootloader</span> --boot-drive=<span class="var">__OS_DISK__</span>

<span class="comment"># OS 디스크 - Standard 파티션</span>`;
    
    // OS Standard partitions
    state.osPartitions.filter(p => !p.vgId).forEach(part => {
        const sizeOption = part.grow ? '--size=1024 --grow' : `--size=${part.size}`;
        code += `\n<span class="keyword">part</span> ${part.mount} --fstype="${part.fs}" --ondisk=<span class="var">__OS_DISK__</span> ${sizeOption}`;
    });
    
    // OS LVM (each VG)
    const osVgs = getVgsForDisk('os');
    osVgs.forEach(vg => {
        if (vg.lvs.length > 0) {
            const pvName = generatePvName(vg.name);
            code += `\n\n<span class="comment"># OS 디스크 - LVM (${vg.name})</span>`;
            code += `\n<span class="lvm-keyword">part</span> ${pvName} --fstype="lvmpv" --ondisk=<span class="var">__OS_DISK__</span> --size=1024 --grow`;
            code += `\n<span class="lvm-keyword">volgroup</span> ${vg.name} --pesize=4096 ${pvName}`;
            
            vg.lvs.filter(lv => !lv.grow).forEach(lv => {
                code += `\n<span class="lvm-keyword">logvol</span> ${lv.mount} --fstype="${lv.fs}" --size=${lv.size} --name=${lv.name} --vgname=${vg.name}`;
            });
            
            vg.lvs.filter(lv => lv.grow).forEach(lv => {
                code += `\n<span class="lvm-keyword">logvol</span> ${lv.mount} --fstype="${lv.fs}" --size=8192 --grow --name=${lv.name} --vgname=${vg.name}`;
            });
        }
    });
    
    // Data disk
    if (state.dataEnabled) {
        const dataStandardParts = state.dataPartitions.filter(p => !p.vgId);
        if (dataStandardParts.length > 0) {
            code += `\n\n<span class="comment"># Data 디스크 - Standard 파티션</span>`;
            dataStandardParts.forEach(part => {
                const sizeOption = part.grow ? '--size=1024 --grow' : `--size=${part.size}`;
                code += `\n<span class="keyword">part</span> ${part.mount} --fstype="${part.fs}" --ondisk=<span class="var">__DATA_DISK__</span> ${sizeOption}`;
            });
        }
        
        const dataVgs = getVgsForDisk('data');
        dataVgs.forEach(vg => {
            if (vg.lvs.length > 0) {
                const pvName = generatePvName(vg.name);
                code += `\n\n<span class="comment"># Data 디스크 - LVM (${vg.name})</span>`;
                code += `\n<span class="lvm-keyword">part</span> ${pvName} --fstype="lvmpv" --ondisk=<span class="var">__DATA_DISK__</span> --size=1024 --grow`;
                code += `\n<span class="lvm-keyword">volgroup</span> ${vg.name} --pesize=4096 ${pvName}`;
                
                vg.lvs.filter(lv => !lv.grow).forEach(lv => {
                    code += `\n<span class="lvm-keyword">logvol</span> ${lv.mount} --fstype="${lv.fs}" --size=${lv.size} --name=${lv.name} --vgname=${vg.name}`;
                });
                
                vg.lvs.filter(lv => lv.grow).forEach(lv => {
                    code += `\n<span class="lvm-keyword">logvol</span> ${lv.mount} --fstype="${lv.fs}" --size=1024 --grow --name=${lv.name} --vgname=${vg.name}`;
                });
            }
        });
    }
    
    container.innerHTML = code;
}

// ============================================
// VG Modal Functions
// ============================================
function openVgModal(disk) {
    currentVgModalDisk = disk;
    const overlay = document.getElementById('vgModalOverlay');
    const titleEl = document.getElementById('vgModalTitle');
    
    if (titleEl) {
        titleEl.textContent = disk === 'os' ? '📦 OS 디스크 VG 관리' : '📦 Data 디스크 VG 관리';
    }
    
    if (overlay) {
        overlay.classList.add('active');
        renderVgList();
    }
}

function closeVgModal() {
    const overlay = document.getElementById('vgModalOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

function renderVgList() {
    const container = document.getElementById('vgList');
    if (!container) return;
    
    const vgsForDisk = getVgsForDisk(currentVgModalDisk);
    
    if (vgsForDisk.length === 0) {
        container.innerHTML = '<div class="vg-list-empty">등록된 Volume Group이 없습니다.</div>';
        return;
    }
    
    let html = '';
    vgsForDisk.forEach(vg => {
        const pvName = generatePvName(vg.name);
        const lvCount = vg.lvs.length;
        
        html += `
            <div class="vg-list-item">
                <span class="vg-list-item-icon">📦</span>
                <div class="vg-list-item-info">
                    <div class="vg-list-item-name">${vg.name}</div>
                    <div class="vg-list-item-meta">
                        <span class="vg-list-item-pv">PV: ${pvName}</span>
                        <span>LV: ${lvCount}개</span>
                    </div>
                </div>
                <button class="btn btn-danger btn-xs" onclick="removeVolumeGroup('${vg.id}')">🗑️ 삭제</button>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function addVolumeGroup() {
    const nameInput = document.getElementById('newVgName');
    
    if (!nameInput) return;
    
    const name = nameInput.value.trim();
    
    if (!name) {
        alert('VG 이름을 입력하세요.');
        return;
    }
    
    if (state.volumeGroups.some(vg => vg.name === name)) {
        alert('이미 존재하는 VG 이름입니다.');
        return;
    }
    
    const newVg = {
        id: 'vg-' + Date.now(),
        name: name,
        disk: currentVgModalDisk,
        lvs: []
    };
    
    state.volumeGroups.push(newVg);
    nameInput.value = '';
    
    renderVgList();
    renderAll();
}

function removeVolumeGroup(vgId) {
    const vg = getVgById(vgId);
    if (!vg) return;
    
    if (vg.lvs.length > 0) {
        if (!confirm(`"${vg.name}"에 ${vg.lvs.length}개의 LV가 있습니다. 삭제하시겠습니까?`)) {
            return;
        }
    }
    
    state.volumeGroups = state.volumeGroups.filter(v => v.id !== vgId);
    
    renderVgList();
    renderAll();
}

// ============================================
// Partition Modal Functions
// ============================================
function openAddPartitionModal(disk) {
    currentAddPartitionDisk = disk;
    editingPartition = null;
    
    const overlay = document.getElementById('partitionModalOverlay');
    const titleEl = document.getElementById('partitionModalTitle');
    const submitBtn = document.getElementById('partitionModalSubmit');
    const assignSelect = document.getElementById('newPartAssign');
    
    if (titleEl) {
        titleEl.textContent = disk === 'os' ? '📁 OS 디스크 파티션 추가' : '📁 Data 디스크 파티션 추가';
    }
    
    if (submitBtn) {
        submitBtn.textContent = '추가';
        submitBtn.onclick = confirmAddPartition;
    }
    
    // Populate VG options
    if (assignSelect) {
        const vgs = getVgsForDisk(disk);
        let options = '<option value="standard">Standard (일반 파티션)</option>';
        
        vgs.forEach(vg => {
            options += `<option value="${vg.id}">${vg.name} (LV로 추가)</option>`;
        });
        
        assignSelect.innerHTML = options;
    }
    
    // Reset form
    document.getElementById('newPartMountSelect').value = '';
    document.getElementById('newPartMount').value = '';
    document.getElementById('newPartMount').classList.add('show'); // Show input by default
    document.getElementById('newPartLvName').value = '';
    document.getElementById('newPartSize').value = '1024';
    document.getElementById('newPartGrow').checked = false;
    document.getElementById('newPartFs').value = 'xfs';
    document.getElementById('lvNameGroup').style.display = 'none';
    
    if (overlay) {
        overlay.classList.add('active');
    }
}

function openEditPartitionModal(disk, type, index, vgId) {
    currentAddPartitionDisk = disk;
    editingPartition = { disk, type, index, vgId };
    
    const overlay = document.getElementById('partitionModalOverlay');
    const titleEl = document.getElementById('partitionModalTitle');
    const submitBtn = document.getElementById('partitionModalSubmit');
    const assignSelect = document.getElementById('newPartAssign');
    
    let partData;
    
    if (type === 'standard') {
        partData = disk === 'os' ? state.osPartitions[index] : state.dataPartitions[index];
    } else if (type === 'lv' && vgId) {
        const vg = getVgById(vgId);
        if (vg) {
            partData = vg.lvs[index];
        }
    }
    
    if (!partData) return;
    
    if (titleEl) {
        titleEl.textContent = '📁 파티션 편집';
    }
    
    if (submitBtn) {
        submitBtn.textContent = '저장';
        submitBtn.onclick = confirmEditPartition;
    }
    
    // Populate VG options
    if (assignSelect) {
        const vgs = getVgsForDisk(disk);
        let options = '<option value="standard">Standard (일반 파티션)</option>';
        
        vgs.forEach(vg => {
            options += `<option value="${vg.id}">${vg.name} (LV로 추가)</option>`;
        });
        
        assignSelect.innerHTML = options;
        
        // Set current value
        if (type === 'lv' && vgId) {
            assignSelect.value = vgId;
            document.getElementById('lvNameGroup').style.display = 'block';
            document.getElementById('newPartLvName').value = partData.name || '';
        } else {
            assignSelect.value = 'standard';
            document.getElementById('lvNameGroup').style.display = 'none';
        }
    }
    
    // Fill form with existing data
    const mountSelect = document.getElementById('newPartMountSelect');
    const mountInput = document.getElementById('newPartMount');
    const existingMount = partData.mount || '';
    
    // Check if mount point is in the dropdown
    const mountOptions = ['/', '/boot', '/boot/efi', '/home', '/var', '/var/log', '/tmp', '/opt', '/srv', '/data', 'swap'];
    if (mountOptions.includes(existingMount)) {
        mountSelect.value = existingMount;
        mountInput.value = existingMount;
        mountInput.classList.remove('show');
    } else {
        mountSelect.value = 'custom';
        mountInput.value = existingMount;
        mountInput.classList.add('show');
    }
    
    document.getElementById('newPartSize').value = partData.size || 1024;
    document.getElementById('newPartGrow').checked = partData.grow || false;
    document.getElementById('newPartFs').value = partData.fs || 'xfs';
    
    if (overlay) {
        overlay.classList.add('active');
    }
}

function closePartitionModal() {
    const overlay = document.getElementById('partitionModalOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
    editingPartition = null;
}

function onPartitionAssignChange() {
    const assignSelect = document.getElementById('newPartAssign');
    const lvNameGroup = document.getElementById('lvNameGroup');
    
    if (assignSelect && lvNameGroup) {
        lvNameGroup.style.display = assignSelect.value !== 'standard' ? 'block' : 'none';
    }
}

function onMountSelectChange() {
    const mountSelect = document.getElementById('newPartMountSelect');
    const mountInput = document.getElementById('newPartMount');
    const fsSelect = document.getElementById('newPartFs');
    
    if (!mountSelect || !mountInput) return;
    
    const value = mountSelect.value;
    
    if (value === 'custom' || value === '') {
        // Show custom input
        mountInput.classList.add('show');
        mountInput.value = '';
        mountInput.focus();
    } else {
        // Hide custom input and use selected value
        mountInput.classList.remove('show');
        mountInput.value = value;
        
        // Auto-select filesystem based on mount point
        if (fsSelect) {
            if (value === 'swap') {
                fsSelect.value = 'swap';
            } else if (value === '/boot/efi') {
                // EFI needs special handling, but we don't have efi in the add modal
                fsSelect.value = 'xfs';
            } else {
                fsSelect.value = 'xfs';
            }
        }
    }
}

function getMountPointValue() {
    const mountSelect = document.getElementById('newPartMountSelect');
    const mountInput = document.getElementById('newPartMount');
    
    if (!mountSelect || !mountInput) return '';
    
    // If custom input is shown, use its value
    if (mountInput.classList.contains('show')) {
        return mountInput.value.trim();
    }
    
    // Otherwise use the input value (which was set by select)
    return mountInput.value.trim();
}

function confirmAddPartition() {
    const mount = getMountPointValue();
    const assign = document.getElementById('newPartAssign').value;
    const lvName = document.getElementById('newPartLvName').value.trim();
    const size = parseInt(document.getElementById('newPartSize').value) || 1024;
    const grow = document.getElementById('newPartGrow').checked;
    const fs = document.getElementById('newPartFs').value;
    
    if (!mount) {
        alert('마운트 포인트를 선택하거나 입력하세요.');
        return;
    }
    
    if (assign !== 'standard') {
        // Adding as LV
        if (!lvName) {
            alert('LV 이름을 입력하세요.');
            return;
        }
        
        const vg = getVgById(assign);
        if (!vg) {
            alert('VG를 찾을 수 없습니다.');
            return;
        }
        
        const newLv = {
            id: 'lv-' + Date.now(),
            name: lvName,
            mount: mount,
            fs: fs,
            size: grow ? 0 : size,
            grow: grow
        };
        
        vg.lvs.push(newLv);
    } else {
        // Adding as Standard partition
        const newPart = {
            id: 'part-' + Date.now(),
            mount: mount,
            fs: fs,
            size: grow ? 0 : size,
            type: 'standard',
            locked: false,
            grow: grow,
            vgId: null
        };
        
        if (currentAddPartitionDisk === 'os') {
            state.osPartitions.push(newPart);
        } else {
            state.dataPartitions.push(newPart);
        }
    }
    
    closePartitionModal();
    renderAll();
}

function confirmEditPartition() {
    if (!editingPartition) return;
    
    const mount = getMountPointValue();
    const size = parseInt(document.getElementById('newPartSize').value) || 1024;
    const grow = document.getElementById('newPartGrow').checked;
    const fs = document.getElementById('newPartFs').value;
    
    if (!mount) {
        alert('마운트 포인트를 선택하거나 입력하세요.');
        return;
    }
    
    const { disk, type, index, vgId } = editingPartition;
    
    if (type === 'standard') {
        const parts = disk === 'os' ? state.osPartitions : state.dataPartitions;
        if (parts[index]) {
            parts[index].mount = mount;
            parts[index].size = grow ? 0 : size;
            parts[index].grow = grow;
            parts[index].fs = fs;
        }
    } else if (type === 'lv' && vgId) {
        const vg = getVgById(vgId);
        if (vg && vg.lvs[index]) {
            const lvName = document.getElementById('newPartLvName').value.trim();
            vg.lvs[index].name = lvName || vg.lvs[index].name;
            vg.lvs[index].mount = mount;
            vg.lvs[index].size = grow ? 0 : size;
            vg.lvs[index].grow = grow;
            vg.lvs[index].fs = fs;
        }
    }
    
    closePartitionModal();
    renderAll();
}

// ============================================
// Confirmation Modal Functions
// ============================================
function openConfirmModal(message, deleteAction) {
    pendingDeleteAction = deleteAction;
    
    const overlay = document.getElementById('confirmModalOverlay');
    const messageEl = document.getElementById('confirmMessage');
    
    if (messageEl) {
        messageEl.textContent = message;
    }
    
    if (overlay) {
        overlay.classList.add('active');
    }
}

function closeConfirmModal() {
    const overlay = document.getElementById('confirmModalOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
    pendingDeleteAction = null;
}

function confirmDelete() {
    if (!pendingDeleteAction) return;
    
    const { type, index, vgId, templateId } = pendingDeleteAction;
    
    switch (type) {
        case 'osPartition':
            if (state.osPartitions[index] && !state.osPartitions[index].locked) {
                state.osPartitions.splice(index, 1);
            }
            break;
        case 'dataPartition':
            state.dataPartitions.splice(index, 1);
            break;
        case 'lv':
            const vg = getVgById(vgId);
            if (vg && vg.lvs[index]) {
                vg.lvs.splice(index, 1);
            }
            break;
        case 'template':
            const templateIndex = templates.findIndex(t => t.id === templateId);
            if (templateIndex !== -1) {
                const templateName = templates[templateIndex].name;
                templates.splice(templateIndex, 1);
                
                // 서버에서도 삭제
                deleteTemplateFromServer(templateName).then(success => {
                    if (success) {
                        showToast('🗑️ 템플릿이 삭제되었습니다');
                        // PXE 메뉴 업데이트
                        setTimeout(() => {
                            updatePxeMenu().then(menuUpdated => {
                                if (menuUpdated) {
                                    showToast('📋 PXE 메뉴가 업데이트되었습니다');
                                } else {
                                    showToast('⚠️ PXE 메뉴 업데이트 실패');
                                }
                            });
                        }, 500);
                    } else {
                        showToast('⚠️ 서버 삭제 실패');
                    }
                });
                
                // If deleted template was currently selected, select another one
                if (currentTemplateId === templateId) {
                    currentTemplateId = templates[0]?.id || null;
                    loadCurrentTemplate();
                }
                
                renderTemplateList();
            }
            closeConfirmModal();
            return; // Early return to avoid renderAll
    }
    
    closeConfirmModal();
    renderAll();
}

// ============================================
// Partition Remove Functions
// ============================================
function removeOsPartition(index) {
    if (state.osPartitions[index] && !state.osPartitions[index].locked) {
        const part = state.osPartitions[index];
        openConfirmModal(
            `"${part.mount}" 파티션을 삭제하시겠습니까?`,
            { type: 'osPartition', index }
        );
    }
}

function removeDataPartition(index) {
    const part = state.dataPartitions[index];
    if (part) {
        openConfirmModal(
            `"${part.mount}" 파티션을 삭제하시겠습니까?`,
            { type: 'dataPartition', index }
        );
    }
}

function removeLv(vgId, lvIndex) {
    const vg = getVgById(vgId);
    if (vg && vg.lvs[lvIndex]) {
        const lv = vg.lvs[lvIndex];
        openConfirmModal(
            `"${lv.mount}" (${lv.name}) LV를 삭제하시겠습니까?`,
            { type: 'lv', index: lvIndex, vgId }
        );
    }
}

// ============================================
// Save Handler
// ============================================
function saveTemplate() {
    const template = templates.find(t => t.id === currentTemplateId);
    console.log('[SAVE] currentTemplateId=', currentTemplateId);
    console.log('[SAVE] templates ids=', templates.map(t => t.id));
    console.log('[SAVE] found template?', !!template, template?.templateId);


    if (template) {
        // Get edited values
        const nameInput = document.getElementById('editTemplateName');
        const typeSelect = document.getElementById('editTemplateType');
        
        const newName = nameInput ? nameInput.value.trim() : '';
        const newType = typeSelect ? typeSelect.value : 'db';
        
        // Validate name
        if (!newName) {
            alert('템플릿 이름을 입력하세요.');
            return;
        }
        
        // Check for duplicate name (excluding current template)
        if (templates.some(t => t.id !== currentTemplateId && t.name === newName)) {
            alert('이미 존재하는 템플릿 이름입니다.');
            return;
        }
        
        // Save partition data (deep copy to avoid reference issues)
        template.volumeGroups = JSON.parse(JSON.stringify(state.volumeGroups));
        template.osPartitions = JSON.parse(JSON.stringify(state.osPartitions));
        template.dataEnabled = state.dataEnabled;
        template.dataPartitions = JSON.parse(JSON.stringify(state.dataPartitions));
        
        // 서버에 저장 (DTO 형식으로 변환하여 전송)
        console.log('=== saveTemplate 시작 ===');
        console.log('saveTemplate - template object:', template);
        console.log('saveTemplate - template.templateId:', template.templateId);
        console.log('saveTemplate - template.templateId type:', typeof template.templateId);
        console.log('saveTemplate - template.templateId truthy?', !!template.templateId);
        console.log('saveTemplate - currentTemplateId:', currentTemplateId);
        console.log('saveTemplate - templates 배열:', templates.map(t => ({ id: t.id, name: t.name, templateId: t.templateId })));
        
        // templateId가 있으면 PUT (수정), 없으면 POST (신규 생성)
        // templateId는 문자열이거나 숫자일 수 있으므로 명시적으로 확인
        const hasTemplateId = template.templateId !== null && template.templateId !== undefined && template.templateId !== '';
        
        let savePromise;
        console.log('[SAVE] hasTemplateId?', hasTemplateId, 'templateId=', template.templateId, 'type=', typeof template.templateId);
        if (hasTemplateId) {
            // 기존 템플릿 수정 - PUT 사용
            console.log('✅ PUT 요청 전송 - templateId:', template.templateId);
            savePromise = updateTemplateToServer(newName, newType, template.templateId);
        } else {
            // 신규 템플릿 생성 - POST 사용
            console.log('✅ POST 요청 전송 - 신규 템플릿 생성 (templateId 없음)');
            console.log('⚠️ template.templateId 값:', template.templateId);
            savePromise = createTemplateToServer(newName, newType);
        }
        
        savePromise.then(result => {
            if (result.success) {
                // 서버 응답에서 templateId 업데이트
                const serverTemplate = result.data?.data?.template || result.data?.template;
                if (serverTemplate) {
                    template.templateId = serverTemplate.templateId;
                    template.name = serverTemplate.name;
                    template.type = serverTemplate.tag;
                    template.modifiedAt = serverTemplate.modifiedAt;
                    // UI id도 새 이름으로 업데이트
                    template.id = serverTemplate.name;
                    currentTemplateId = serverTemplate.name;
                }
                
                showToast('✅ 템플릿이 서버에 저장되었습니다');
                renderTemplateList();
                
                // PXE 메뉴 업데이트
                setTimeout(() => {
                    updatePxeMenu().then(menuUpdated => {
                        if (menuUpdated) {
                            showToast('📋 PXE 메뉴가 업데이트되었습니다');
                        } else {
                            showToast('⚠️ PXE 메뉴 업데이트 실패');
                        }
                    });
                }, 500);
            } else {
                const errorMsg = result.error?.message || JSON.stringify(result.error) || '알 수 없는 오류';
                showToast('⚠️ 서버 저장 실패: ' + errorMsg);
                console.error('Save failed:', result.error);
            }
        });
    }
}

function showToast(message) {
    const toast = document.getElementById('toast');
    if (toast) {
        const msgEl = toast.querySelector('.toast-message');
        if (msgEl) {
            msgEl.textContent = message;
        }
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
}

// ============================================
// Reset Handler
// ============================================
function resetTemplate() {
    if (confirm('템플릿을 초기화하시겠습니까?')) {
        state.volumeGroups = [
            {
                id: 'vg-os',
                name: 'vg-os',
                disk: 'os',
                lvs: [
                    { id: 'lv-home', name: 'home', mount: '/home', fs: 'xfs', size: 1024, grow: false },
                    { id: 'lv-root', name: 'root', mount: '/', fs: 'xfs', size: 0, grow: true }
                ]
            },
            {
                id: 'vg-data',
                name: 'vg-data',
                disk: 'data',
                lvs: [
                    { id: 'lv-data', name: 'data', mount: '/data', fs: 'xfs', size: 0, grow: true }
                ]
            }
        ];
        
        state.osPartitions = [
            { id: 'boot-efi', mount: '/boot/efi', fs: 'efi', size: 1024, type: 'required', locked: true, grow: false, vgId: null },
            { id: 'boot', mount: '/boot', fs: 'xfs', size: 1024, type: 'required', locked: true, grow: false, vgId: null },
            { id: 'swap', mount: 'swap', fs: 'swap', size: 4096, type: 'standard', locked: false, grow: false, vgId: null }
        ];
        
        state.dataEnabled = true;
        state.dataPartitions = [];
        
        const toggle = document.getElementById('useDataDisk');
        if (toggle) toggle.checked = true;
        updateDataDiskVisibility(true);
        
        renderAll();
    }
}

// ============================================
// Global Scope Export (for onclick handlers)
// ============================================
// Vite가 ES 모듈로 번들링할 때 전역 스코프에 노출하기 위해
window.selectTemplate = selectTemplate;
window.deleteTemplate = deleteTemplate;
window.openNewTemplateModal = openNewTemplateModal;
window.closeNewTemplateModal = closeNewTemplateModal;
window.createNewTemplate = createNewTemplate;
window.saveTemplate = saveTemplate;
window.resetTemplate = resetTemplate;
window.openVgModal = openVgModal;
window.closeVgModal = closeVgModal;
window.addVolumeGroup = addVolumeGroup;
window.removeVolumeGroup = removeVolumeGroup;
window.openAddPartitionModal = openAddPartitionModal;
window.openEditPartitionModal = openEditPartitionModal;
window.closePartitionModal = closePartitionModal;
window.onPartitionAssignChange = onPartitionAssignChange;
window.onMountSelectChange = onMountSelectChange;
window.confirmAddPartition = confirmAddPartition;
window.confirmEditPartition = confirmEditPartition;
window.removeOsPartition = removeOsPartition;
window.removeDataPartition = removeDataPartition;
window.removeLv = removeLv;
window.confirmDelete = confirmDelete;
window.closeConfirmModal = closeConfirmModal;

