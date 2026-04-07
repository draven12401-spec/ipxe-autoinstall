// utils/partitionUi.js

export const REQUIRED_MOUNTS = ['/boot', '/boot/efi']

export function setType(partition) {
    if (REQUIRED_MOUNTS.includes(partition.mountPoint)) return 'required'
    if (partition.vgName) return 'lvm'
    return 'standard'
}

export function setLabel(partition) {
    if (REQUIRED_MOUNTS.includes(partition.mountPoint)) return 'Required'
    if (partition.vgName) return partition.vgName
    return 'Standard'
}

