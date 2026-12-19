import { useStorage } from '@vueuse/core';
import { computed } from 'vue';
import { itemKey } from '@/composables/useDriveSelection';
import type { DriveItem, DriveItemRef } from '@/types';

// Kept in the browser so it survives moving between folders and reloads.
const items = useStorage<DriveItem[]>('drive.download-basket', []);

/** Drag-and-drop format for items dragged from the file browser into the basket. */
export const BASKET_DRAG_TYPE = 'application/x-drive-items';

function isDriveItem(value: unknown): value is DriveItem {
    const item = value as Partial<DriveItem> | null;

    return (
        typeof item === 'object' &&
        item !== null &&
        (item.type === 'folder' || item.type === 'file') &&
        Number.isInteger(item.id) &&
        typeof item.name === 'string' &&
        (item.size === null || typeof item.size === 'number') &&
        (item.from === null || typeof item.from === 'string')
    );
}

/** Reads what was dropped, keeping only well-formed items. */
export function parseDroppedItems(payload: string): DriveItem[] {
    try {
        const parsed: unknown = JSON.parse(payload);

        return Array.isArray(parsed) ? parsed.filter(isDriveItem) : [];
    } catch {
        return [];
    }
}

/**
 * Items gathered from any folder to download together later.
 */
export function useDownloadBasket() {
    const keys = computed(() => new Set(items.value.map(itemKey)));
    const fileBytes = computed(() =>
        items.value.reduce((sum, item) => sum + (item.size ?? 0), 0),
    );
    const folderCount = computed(
        () => items.value.filter((item) => item.type === 'folder').length,
    );

    function has(item: DriveItemRef): boolean {
        return keys.value.has(itemKey(item));
    }

    function add(incoming: DriveItem[]): void {
        const fresh = incoming.filter((item) => !has(item));

        if (fresh.length > 0) {
            items.value = [...items.value, ...fresh];
        }
    }

    function remove(item: DriveItemRef): void {
        items.value = items.value.filter(
            (kept) => itemKey(kept) !== itemKey(item),
        );
    }

    function clear(): void {
        items.value = [];
    }

    return { items, fileBytes, folderCount, has, add, remove, clear };
}
