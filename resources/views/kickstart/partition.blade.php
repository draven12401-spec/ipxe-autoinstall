<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RockyLinux Kickstart Partition Template Manager</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    @vite(['resources/css/app.css'])
</head>
<body>
    <!-- ============================================
         Header
         ============================================ -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">🐧</div>
                <span class="logo-text">RockyLinux Kickstart Partition Template Manager</span>
            </div>
            <div class="header-status">
                <span class="status-dot"></span>
                <span>PXE Server Online</span>
            </div>
        </div>
    </header>

    <!-- ============================================
         Main Content
         ============================================ -->
    <main class="container">
        <div class="page-title animate-in">
            <a href="/kickstart" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); text-decoration: none; margin-bottom: 1rem; transition: color 0.3s ease;" onmouseover="this.style.color='var(--accent-primary)'" onmouseout="this.style.color='var(--text-secondary)'">← KickStart 메뉴로 돌아가기</a>
            <h1>RockyLinux Kickstart Partition Template Manager</h1>
            <p>서버 설치를 위한 파티션 템플릿을 관리하고 배포합니다</p>
        </div>

        <div class="main-grid">
            <!-- ==========================================
                 Templates List (Left Sidebar)
                 ========================================== -->
            <div class="card animate-in delay-1">
                <div class="card-header">
                    <h2 class="card-title">
                        <span>📁</span>
                        템플릿 목록
                        <span class="count-badge" id="templateCountBadge">0</span>
                    </h2>
                    <button class="btn btn-primary btn-sm" onclick="openNewTemplateModal()">+ 새 템플릿</button>
                </div>
                <div class="card-body">
                    <div class="template-list" id="templateList">
                        <!-- Rendered by JavaScript -->
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 Template Editor (Main Area)
                 ========================================== -->
            <div class="card animate-in delay-2">
                <div class="card-header">
                    <h2 class="card-title">
                        <span>✏️</span>
                        템플릿 편집
                    </h2>
                </div>
                <div class="card-body">
                    <!-- Basic Info -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">템플릿 이름</label>
                            <input type="text" class="form-input" id="editTemplateName" value="" placeholder="예: 2025-12-31-DB#1">
                        </div>
                        <div class="form-group">
                            <label class="form-label">서버 유형 (태그)</label>
                            <select class="form-input form-select" id="editTemplateType">
                                <option value="db">Database</option>
                                <option value="web">Web Server</option>
                                <option value="app">Application</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="tip-box">
                        💡 <strong>Tip:</strong> 파티션 추가 시 <strong>Standard</strong> 또는 <strong>VG에 할당</strong>을 선택하세요. 
                        VG에 할당하면 LVM으로 구성되며, PV는 자동 생성됩니다.
                    </div>

                    <!-- ==========================================
                         OS Disk Section
                         ========================================== -->
                    <div class="disk-section">
                        <div class="section-title">
                            <h3>
                                <span>💾</span>
                                OS 디스크
                                <span class="disk-var">${OS_DISK}</span>
                            </h3>
                            <div class="section-actions">
                                <button class="btn btn-secondary btn-xs" onclick="openVgModal('os')">📦 VG 관리</button>
                                <button class="btn btn-secondary btn-xs" onclick="openAddPartitionModal('os')">+ 파티션 추가</button>
                            </div>
                        </div>

                        <!-- Tree Preview -->
                        <div class="unified-tree" id="osTreePreview">
                            <!-- Rendered by JavaScript -->
                        </div>

                        <!-- Partitions Table -->
                        <div class="partition-header">
                            <span></span>
                            <span>마운트</span>
                            <span>할당</span>
                            <span>크기 (MB)</span>
                            <span>파일시스템</span>
                            <span>작업</span>
                        </div>
                        <div id="osPartitionList">
                            <!-- Rendered by JavaScript -->
                        </div>
                    </div>

                    <!-- ==========================================
                         Data Disk Section
                         ========================================== -->
                    <div class="disk-section" id="dataDiskSection">
                        <div class="section-title">
                            <h3>
                                <label class="checkbox-toggle">
                                    <input type="checkbox" id="useDataDisk" checked>
                                    <span class="toggle-track"></span>
                                </label>
                                <span>📦</span>
                                Data 디스크
                                <span class="disk-var">${DATA_DISK}</span>
                            </h3>
                            <div class="section-actions" id="dataDiskActions">
                                <button class="btn btn-secondary btn-xs" onclick="openVgModal('data')">📦 VG 관리</button>
                                <button class="btn btn-secondary btn-xs" onclick="openAddPartitionModal('data')">+ 파티션 추가</button>
                            </div>
                        </div>

                        <!-- 토글 가능한 콘텐츠 영역 -->
                        <div id="dataDiskContent">
                            <!-- Tree Preview -->
                            <div class="unified-tree" id="dataTreePreview">
                                <!-- Rendered by JavaScript -->
                            </div>

                            <!-- Partitions Table -->
                            <div class="partition-header">
                                <span></span>
                                <span>마운트</span>
                                <span>할당</span>
                                <span>크기 (MB)</span>
                                <span>파일시스템</span>
                                <span>작업</span>
                            </div>
                            <div id="dataPartitionList">
                                <!-- Rendered by JavaScript -->
                            </div>
                        </div>
                    </div>

                    <!-- ==========================================
                         Code Preview
                         ========================================== -->
                    <div class="section-title" style="margin-top: 1rem;">
                        <h3>
                            <span>📄</span>
                            생성될 Kickstart 코드
                        </h3>
                    </div>
                    
                    <div class="tip-box tip-box-info">
                        ℹ️ <strong>참고:</strong> <code>${OS_DISK}</code>, <code>${DATA_DISK}</code> 변수는 
                        Kickstart <code>%pre</code> section에서 실제 디스크 경로(<code>/dev/disk/by-id/...</code>)로 대체됩니다.
                    </div>
                    
                    <div class="code-preview" id="codePreview">
                        <pre id="codeContent">
                            <!-- Rendered by JavaScript -->
                        </pre>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-row">
                        <button class="btn btn-secondary" onclick="resetTemplate()">
                            <span>🔄</span> 초기화
                        </button>
                        <button class="btn btn-primary" onclick="saveTemplate()">
                            <span>💾</span> 템플릿 저장
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- ============================================
         VG Management Modal
         ============================================ -->
    <div class="modal-overlay" id="vgModalOverlay">
        <div class="modal">
            <div class="modal-header">
                <h3 id="vgModalTitle">📦 Volume Group 관리</h3>
                <button class="modal-close" onclick="closeVgModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-description">VG를 추가하면 파티션 할당 시 선택할 수 있습니다. PV는 VG 이름 기반으로 자동 생성됩니다.</p>
                
                <!-- Add VG Form -->
                <div class="vg-add-form">
                    <input type="text" class="form-input" id="newVgName" placeholder="VG 이름 (예: vg-app)">
                    <button class="btn btn-primary btn-sm" onclick="addVolumeGroup()">추가</button>
                </div>

                <!-- VG List -->
                <div class="vg-list" id="vgList">
                    <!-- Rendered by JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeVgModal()">닫기</button>
            </div>
        </div>
    </div>

    <!-- ============================================
         Add/Edit Partition Modal
         ============================================ -->
    <div class="modal-overlay" id="partitionModalOverlay">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 id="partitionModalTitle">📁 파티션 추가</h3>
                <button class="modal-close" onclick="closePartitionModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">마운트 포인트</label>
                    <div class="mount-input-group">
                        <select class="form-input form-select" id="newPartMountSelect" onchange="onMountSelectChange()">
                            <option value="">-- 선택 또는 직접 입력 --</option>
                            <option value="/">/</option>
                            <option value="/boot">/boot</option>
                            <option value="/boot/efi">/boot/efi</option>
                            <option value="/home">/home</option>
                            <option value="/var">/var</option>
                            <option value="/var/log">/var/log</option>
                            <option value="/tmp">/tmp</option>
                            <option value="/opt">/opt</option>
                            <option value="/srv">/srv</option>
                            <option value="/data">/data</option>
                            <option value="swap">swap</option>
                            <option value="custom">✏️ 직접 입력...</option>
                        </select>
                        <input type="text" class="form-input" id="newPartMount" placeholder="예: /mydata, /app">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">할당 방식</label>
                    <select class="form-input form-select" id="newPartAssign" onchange="onPartitionAssignChange()">
                        <option value="standard">Standard (일반 파티션)</option>
                        <!-- VG options rendered by JavaScript -->
                    </select>
                </div>

                <div class="form-group" id="lvNameGroup" style="display: none;">
                    <label class="form-label">LV 이름</label>
                    <input type="text" class="form-input" id="newPartLvName" placeholder="예: home, var">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">크기</label>
                        <div class="size-input-modal">
                            <input type="number" class="form-input" id="newPartSize" placeholder="1024" value="1024">
                            <span class="size-unit">MB</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <label class="checkbox-inline">
                            <input type="checkbox" id="newPartGrow"> 나머지 전부 (--grow)
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">파일시스템</label>
                    <select class="form-input form-select" id="newPartFs">
                        <option value="xfs">xfs</option>
                        <option value="ext4">ext4</option>
                        <option value="swap">swap</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closePartitionModal()">취소</button>
                <button class="btn btn-primary" id="partitionModalSubmit" onclick="confirmAddPartition()">추가</button>
            </div>
        </div>
    </div>

    <!-- ============================================
         New Template Modal
         ============================================ -->
    <div class="modal-overlay" id="newTemplateModalOverlay">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3>📝 새 템플릿 생성</h3>
                <button class="modal-close" onclick="closeNewTemplateModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">템플릿 이름</label>
                    <input type="text" class="form-input" id="newTemplateName" placeholder="예: 2025-01-02-DB#1">
                </div>
                <div class="form-group">
                    <label class="form-label">서버 유형 (태그)</label>
                    <select class="form-input form-select" id="newTemplateType">
                        <option value="db">Database</option>
                        <option value="web">Web Server</option>
                        <option value="app">Application</option>
                    </select>
                </div>
                <div class="tip-box">
                    💡 <strong>Tip:</strong> 템플릿 생성 후 파티션을 추가하고 저장하세요.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeNewTemplateModal()">취소</button>
                <button class="btn btn-primary" onclick="createNewTemplate()">생성</button>
            </div>
        </div>
    </div>

    <!-- ============================================
         Confirm Delete Modal
         ============================================ -->
    <div class="modal-overlay" id="confirmModalOverlay">
        <div class="modal modal-confirm">
            <div class="modal-header modal-header-danger">
                <h3>⚠️ 삭제 확인</h3>
                <button class="modal-close" onclick="closeConfirmModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="confirm-content">
                    <div class="confirm-icon">🗑️</div>
                    <p class="confirm-message" id="confirmMessage">이 파티션을 삭제하시겠습니까?</p>
                    <p class="confirm-warning">이 작업은 되돌릴 수 없습니다.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeConfirmModal()">취소</button>
                <button class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDelete()">삭제</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <span class="toast-icon">✅</span>
        <span class="toast-message">템플릿이 성공적으로 저장되었습니다</span>
    </div>

    <!-- Application Script -->
    @vite(['resources/js/ks-partition.js'])
</body>
</html>

