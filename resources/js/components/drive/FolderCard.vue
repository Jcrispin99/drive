<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Download,
    Folder as FolderIcon,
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
import drive from '@/routes/drive';

const props = defineProps<{
    folder: {
        id: number;
        name: string;
        starred: boolean;
    };
    selected: boolean;
    inBasket: boolean;
}>();

const emit = defineEmits<{
    rename: [folder: { id: number; name: string }];
    share: [folder: { id: number; name: string; type: 'folder' }];
    select: [extendRange: boolean];
    download: [];
    toggleBasket: [];
    dragstart: [event: DragEvent];
}>();

const tints = ['bg-lemon', 'bg-[#8fa3ff]', 'bg-[#dadad2]', 'bg-[#ff9f5a]'];
const tint = computed(() => tints[props.folder.id % tints.length]);

function toggleStar() {
    router.post(
        drive.star.toggle.url({ type: 'folder', id: props.folder.id }),
        {},
        { preserveScroll: true },
    );
}

function destroy() {
    if (!confirm(`¿Mover "${props.folder.name}" a la papelera?`)) {
        return;
    }

    router.delete(drive.folders.destroy.url({ folder: props.folder.id }), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div
        class="flex cursor-grab flex-col gap-2 rounded-2xl sticker p-2.5 pl-3.5 transition-transform motion-safe:hover:-translate-x-0.5 motion-safe:hover:-translate-y-0.5"
        :class="selected ? 'bg-lemon-soft' : 'bg-card'"
        draggable="true"
        @dragstart="emit('dragstart', $event)"
    >
        <div class="flex items-start justify-between">
            <span
                class="mt-1 flex size-12 items-center justify-center rounded-full border-[2.5px] border-ink"
                :class="tint"
            >
                <FolderIcon class="size-6 text-[#121212]" aria-hidden="true" />
            </span>
            <div class="flex items-center">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            class="flex size-11 items-center justify-center rounded-xl hover:bg-accent"
                            :aria-label="`Más acciones para ${folder.name}`"
                        >
                            <MoreVertical class="size-5" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="emit('toggleBasket')">
                            <ShoppingBasket class="size-4" />
                            {{
                                inBasket
                                    ? 'Quitar de la canasta'
                                    : 'Añadir a la canasta'
                            }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            @click="
                                emit('rename', {
                                    id: folder.id,
                                    name: folder.name,
                                })
                            "
                        >
                            <Pencil class="size-4" /> Renombrar
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            @click="
                                emit('share', {
                                    id: folder.id,
                                    name: folder.name,
                                    type: 'folder',
                                })
                            "
                        >
                            <Share2 class="size-4" /> Compartir
                        </DropdownMenuItem>
                        <DropdownMenuItem @click="toggleStar">
                            <Star class="size-4" />
                            {{
                                folder.starred
                                    ? 'Quitar favorito'
                                    : 'Marcar favorito'
                            }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            variant="destructive"
                            @click="destroy"
                        >
                            <Trash2 class="size-4" /> Eliminar
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <StickerCheckbox
                    :checked="selected"
                    :label="`Seleccionar ${folder.name}`"
                    @toggle="(extendRange) => emit('select', extendRange)"
                />
            </div>
        </div>

        <Link
            :href="drive.folders.show.url({ folder: folder.id })"
            class="min-h-12 text-base leading-tight font-bold break-words hover:underline"
        >
            {{ folder.name }}
        </Link>

        <div class="flex min-h-11 items-center justify-between gap-1.5">
            <span
                v-if="inBasket"
                class="rounded-full bg-cobalt px-2 py-1 text-xs font-bold text-cobalt-foreground"
                >En canasta</span
            >
            <span
                v-else
                class="flex items-center gap-1 text-xs font-bold text-muted-foreground"
            >
                Carpeta
                <Star
                    v-if="folder.starred"
                    class="size-3.5 fill-lemon-deep text-lemon-deep"
                    aria-label="Favorito"
                />
            </span>
            <button
                type="button"
                class="flex size-11 shrink-0 items-center justify-center rounded-xl sticker-flat bg-card hover:bg-lemon"
                :aria-label="`Descargar la carpeta ${folder.name} como .zip`"
                @click="emit('download')"
            >
                <Download class="size-5 stroke-[2.5]" />
            </button>
        </div>
    </div>
</template>
