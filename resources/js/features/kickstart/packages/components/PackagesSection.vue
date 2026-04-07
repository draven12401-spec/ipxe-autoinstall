<script setup>
</script>

<template>
    <div class="disk-section">
        <div class="section-title">
            <h3>
                <span>📦</span>
                개별 패키지 (Packages)
            </h3>
        </div>

        <div class="unified-tree" id="packagesPlaceholder">
            <div class="tree-line">
                <span class="tree-icon">⏳</span>
                <span class="tree-empty">
                    개별 패키지 선택 기능은 <strong>준비 중</strong>입니다.
                </span>
            </div>
            <div class="tree-line indent-1">
                <label class="checkbox-inline" style="width: 100%; opacity: 0.5; cursor: not-allowed;">
                    <input type="checkbox" disabled>
                    <span class="tree-icon">📦</span>
                    <span class="tree-mount">예시: httpd, mariadb-server, git ...</span>
                </label>
            </div>
        </div>
    </div>
</template>

