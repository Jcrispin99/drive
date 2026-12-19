<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Download,
    MoreVertical,
    Pencil,
    Share2,
    ShoppingBasket,
    Star,
    Trash2,
} from 'lucide-vue-next';
import { computed } from 'vue';
import StickerCheckbox from '@/components/drive/StickerCheckbox.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatBytes } from '@/lib/utils';
import drive from '@/routes/drive';

const props = defineProps<{
    file: {
        id: number;
        name: string;
        extension: string | null;
        mime_type: string;
        size: number;
        starred: boolean;
    };
    selected: boolean;
    inBasket: boolean;
}>();

const emit = defineEmits<{
    rename: [file: { id: number; name: string }];
    preview: [file: { id: number; name: string; mime_type: string }];
    share: [file: { id: number; name: string; type: 'file' }];
    select: [extendRange: boolean];
    toggleBasket: [];
    dragstart: [event: DragEvent];
}>();

const isImage = computed(() => props.file.mime_type.startsWith('image/'));
const isPreviewable = computed(
    () => isImage.value || props.file.mime_type === 'application/pdf',
);

const tag = computed(() =>
    (props.file.extension || 'arch').slice(0, 4).toUpperCase(),
);

const tint = computed(() => {
    const mime = props.file.mime_type;

    if (mime.startsWith('image/')) {
        return 'bg-[#8fa3ff]';
    }

    if (mime === 'application/pdf') {
        return 'bg-[#ff9f5a]';
    }

    if (mime.startsWith('video/') || mime.startsWith('audio/')) {
        return 'bg-lemon';
    }

    return 'bg-[#dadad2]';
});

function toggleStar() {
    router.post(
        drive.star.toggle.url({ type: 'file', id: props.file.id }),
        {},
        { preserveScroll: true },
    );
}

function destroy() {
    if (!confirm(`¿Mover "${props.file.name}" a la papelera?`)) {
        return;
    }

    router.delete(drive.files.destroy.url({ file: props.file.id }), {
        preserveScroll: true,
    });
}

function download() {
    window.location.href = drive.files.download.url({ file: props.file.id });
}

function onClick() {
    if (isPreviewable.value) {
        emit('preview', {
            id: props.file.id,
            name: props.file.name,
            mime_type: props.file.mime_type,
        });
    } else {
        download();
    }
}
</script>

<template>
    <div
        class="flex cursor-grab items-center gap-2.5 rounded-2xl sticker py-1.5 pr-1.5 pl-1.5 transition-transform motion-safe:hover:-translate-x-0.5 motion-safe:hover:-translate-y-0.5"
        :class="selected ? 'bg-lemon-soft' : 'bg-card'"
        draggable="true"
        @dragstart="emit('dragstart', $event)"
    >
        <StickerCheckbox
            :checked="selected"
            :label="`Seleccionar ${file.name}`"
            @toggle="(extendRange) => emit('select', extendRange)"
        />
        <span
            class="flex h-8 w-12 shrink-0 items-center justify-center rounded-lg border-2 border-ink text-xs font-bold text-[#121212]"
            :class="tint"
            >{{ tag }}</span
        >
        <button
            type="button"
            class="min-w-0 flex-1 truncate text-left text-[15px] font-bold hover:underline"
            @click="onClick"
        >
            {{ file.name }}
        </button>
        <span
            v-if="inBasket"
            class="shrink-0 rounded-full bg-cobalt px-2 py-1 text-xs font-bold whitespace-nowrap text-cobalt-foreground"
            >En canasta</span
        >
        <Star
            v-if="file.starred"
            class="size-4 shrink-0 fill-lemon-deep text-lemon-deep"
            aria-label="Favorito"
        />
        <span
            class="min-w-16 shrink-0 text-right text-sm whitespace-nowrap text-muted-foreground"
        >
            {{ formatBytes(file.size) }}
        </span>

        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <button
                    type="button"
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl hover:bg-accent"
                    :aria-label="`Más acciones para ${file.name}`"
                >
                    <MoreVertical class="size-5" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem @click="download">
                    <Download class="size-4" /> Descargar
                </DropdownMenuItem>
                <DropdownMenuItem @click="emit('toggleBasket')">
                    <ShoppingBasket class="size-4" />
                    {{
                        inBasket
                            ? 'Quitar de la canasta'
                            : 'Añadir a la canasta'
                    }}
                </DropdownMenuItem>
                <DropdownMenuItem
                    @click="emit('rename', { id: file.id, name: file.name })"
                >
                    <Pencil class="size-4" /> Renombrar
                </DropdownMenuItem>
                <DropdownMenuItem
                    @click="
                        emit('share', {
                            id: file.id,
                            name: file.name,
                            type: 'file',
                        })
                    "
                >
                    <Share2 class="size-4" /> Compartir
                </DropdownMenuItem>
                <DropdownMenuItem @click="toggleStar">
                    <Star class="size-4" />
                    {{ file.starred ? 'Quitar favorito' : 'Marcar favorito' }}
                </DropdownMenuItem>
                <DropdownMenuItem variant="destructive" @click="destroy">
                    <Trash2 class="size-4" /> Eliminar
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>
