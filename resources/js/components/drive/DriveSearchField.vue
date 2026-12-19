<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import drive from '@/routes/drive';

const SEARCH_PAGE = 'drive/Search';
const LIVE_DELAY_MS = 250;

const page = usePage();
const onSearchPage = computed(() => page.component === SEARCH_PAGE);
const query = ref(currentQuery());
let liveTimer: ReturnType<typeof setTimeout> | undefined;

function currentQuery(): string {
    const q = page.props.q;

    return onSearchPage.value && typeof q === 'string' ? q : '';
}

function search(replace: boolean): void {
    clearTimeout(liveTimer);
    router.get(
        drive.search.index.url(),
        { q: query.value.trim() },
        { preserveState: true, replace },
    );
}

// On the search page results follow the typing; elsewhere Enter starts a search.
watch(query, () => {
    if (!onSearchPage.value) {
        return;
    }

    clearTimeout(liveTimer);
    liveTimer = setTimeout(() => search(true), LIVE_DELAY_MS);
});

watch(onSearchPage, () => {
    query.value = currentQuery();
});
</script>

<template>
    <form role="search" @submit.prevent="search(onSearchPage)">
        <label
            class="flex min-h-12 items-center gap-2.5 rounded-full border-[2.5px] border-ink bg-card px-[18px] focus-within:ring-[3px] focus-within:ring-cobalt/50"
        >
            <Search class="size-[18px] shrink-0" :stroke-width="2.6" />
            <input
                v-model="query"
                type="search"
                name="q"
                placeholder="Busca lo que sea…"
                aria-label="Buscar en tu Drive"
                class="min-w-0 flex-1 bg-transparent text-[15px] outline-none placeholder:text-current placeholder:opacity-60"
            />
        </label>
    </form>
</template>
