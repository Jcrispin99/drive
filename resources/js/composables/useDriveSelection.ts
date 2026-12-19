import { computed, ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { DriveItem, DriveItemRef } from '@/types';

export function itemKey(item: DriveItemRef): string {
    return `${item.type}:${item.id}`;
}

/**
 * Which of the listed items are checked: one by one, all at once, or a
 * Shift + click range counted from the last item touched.
 */
export function useDriveSelection(items: Ref<DriveItem[]>) {
    const selected = ref(new Set<string>());
    let anchor: string | null = null;

    const keys = computed(() => items.value.map(itemKey));
    const selectedItems = computed(() =>
        items.value.filter((item) => selected.value.has(itemKey(item))),
    );
    const count = computed(() => selectedItems.value.length);
    const allSelected = computed(
        () => keys.value.length > 0 && count.value === keys.value.length,
    );
    const someSelected = computed(() => count.value > 0 && !allSelected.value);

    watch(keys, (visible) => {
        selected.value = new Set(
            visible.filter((key) => selected.value.has(key)),
        );
    });

    function isSelected(item: DriveItemRef): boolean {
        return selected.value.has(itemKey(item));
    }

    function toggle(item: DriveItemRef, extendRange = false): void {
        const key = itemKey(item);
        const next = new Set(selected.value);
        const from = anchor === null ? -1 : keys.value.indexOf(anchor);

        if (extendRange && from !== -1) {
            const to = keys.value.indexOf(key);
            keys.value
                .slice(Math.min(from, to), Math.max(from, to) + 1)
                .forEach((rangeKey) => next.add(rangeKey));
        } else if (next.has(key)) {
            next.delete(key);
        } else {
            next.add(key);
        }

        anchor = key;
        selected.value = next;
    }

    function toggleAll(): void {
        selected.value = allSelected.value ? new Set() : new Set(keys.value);
    }

    function clear(): void {
        selected.value = new Set();
        anchor = null;
    }

    return {
        selectedItems,
        count,
        allSelected,
        someSelected,
        isSelected,
        toggle,
        toggleAll,
        clear,
    };
}
