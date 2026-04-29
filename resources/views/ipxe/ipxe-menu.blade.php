{{ '#!ipxe' }}

# ============================================
# PXE Boot Server - Main Menu
# ============================================
{{-- 기대 변수: $versions[['id'=>'rocky9_3','version'=>'9.3'],...], $templates (문자열 배열), $ipxeServerUrl, $menuTimeout (선택, 기본 30000) --}}

# 서버 설정
set server {{ $ipxeServerUrl }}

# ============================================
# UI/그래픽 콘솔 설정
# ============================================
set ui-x 1024
set ui-y 768
set ui-left 180
set ui-right 180
set ui-top 150
set ui-bottom 148
set bg-image ${server}/assets/ipxe/menu-bg.png

# 배경 이미지 + 마진 기반 텍스트 렌더링 영역
console --x ${ui-x} --y ${ui-y} --picture ${bg-image} --keep --left ${ui-left} --right ${ui-right} --top ${ui-top} --bottom ${ui-bottom} || goto text_mode
goto start

:text_mode
echo Graphical console unavailable. Falling back to plain text mode.

# 메뉴 타임아웃 설정 (리터럴 사용: 변수 확장 이슈 회피)

# 메인 메뉴 시작
:start
menu PXE Boot Server - Main Menu
menu
item --gap --             Rocky Linux Versions
@foreach ($versions as $version)
item {{ $version['id'] }}_menu         Rocky Linux {{ $version['version'] }} Install
@endforeach
item --gap --             Utilities
item localboot            Boot from Local Disk
item shell                iPXE Shell
item reboot               Reboot
item exit                 Exit to BIOS
choose --timeout 30000 --default {{ $versions[0]['id'] }}_menu selected
goto {{ '${selected}' }}

@foreach ($versions as $version)
@php
    $menuId = $version['id'] . '_menu';
    $manualMenuId = $version['id'] . '_manual';
    $firstTemplateId = $version['id'] . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($templates[0]));
    $submenuDefault = !empty($templates) ? $firstTemplateId : $manualMenuId;
@endphp
# Rocky Linux {{ $version['version'] }} 서브메뉴
:{{ $menuId }}
menu Rocky Linux {{ $version['version'] }} - Template Selection
menu
item --gap --             Templates
@foreach ($templates as $template)
@php
    $displayName = preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $template);
    $templateMenuId = $version['id'] . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($template));
@endphp
item {{ $templateMenuId }}         Auto Install - {{ $displayName }}
@endforeach
item {{ $manualMenuId }}         Graphical Install (Manual)
item back_to_main         Back to Main Menu
choose --timeout 30000 --default {{ $submenuDefault }} selected
goto {{ '${selected}' }}


@endforeach
@foreach ($versions as $version)
@foreach ($templates as $template)
@php
    $displayName = preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $template);
    $templateMenuId = $version['id'] . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($template));
@endphp
# Rocky Linux {{ $version['version'] }} 자동 설치 - {{ $displayName }}
:{{ $templateMenuId }}
echo
echo ============================================
echo   Rocky Linux {{ $version['version'] }} - Kickstart Auto Install 
echo   Template: {{ $displayName }}
echo ============================================
echo
echo Loading kernel and initrd...
imgfree
kernel {{ '${server}' }}/{{ $version['id'] }}/images/pxeboot/vmlinuz inst.stage2={{ '${server}' }}/{{ $version['id'] }} inst.repo={{ '${server}' }}/{{ $version['id'] }} inst.ks={{ '${server}' }}/ks/base-ks.cfg inst.ks.template={{ $template }} ip=dhcp inst.text
initrd {{ '${server}' }}/{{ $version['id'] }}/images/pxeboot/initrd.img
boot

@endforeach
@php
    $manualMenuId = $version['id'] . '_manual';
@endphp
# Rocky Linux {{ $version['version'] }} 수동 설치 (Graphical/Anaconda)
:{{ $manualMenuId }}
echo
echo ============================================
echo   Rocky Linux {{ $version['version'] }} - Graphical Install
echo ============================================
echo
echo Loading kernel and initrd...
imgfree
kernel {{ '${server}' }}/{{ $version['id'] }}/images/pxeboot/vmlinuz inst.stage2={{ '${server}' }}/{{ $version['id'] }} inst.repo={{ '${server}' }}/{{ $version['id'] }} ip=dhcp
initrd {{ '${server}' }}/{{ $version['id'] }}/images/pxeboot/initrd.img
boot

@endforeach
# 메인 메뉴로 돌아가기
:back_to_main
goto start

# 로컬 디스크 부팅
:localboot
echo Booting from local disk...
exit 1

# iPXE 쉘
:shell
echo Type 'exit' to return to menu
shell
goto start

# 재부팅
:reboot
reboot

# BIOS로 종료
:exit
exit