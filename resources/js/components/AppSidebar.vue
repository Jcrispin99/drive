<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AccountPlanBadge from '@/components/AccountPlanBadge.vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
} from '@/components/ui/sidebar';
import { index as adminAccounts } from '@/routes/admin/accounts';
import drive from '@/routes/drive';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Mi Drive', href: drive.index().url },
    { title: 'Compartido conmigo', href: drive.shared.index().url },
    { title: 'Recientes', href: drive.recent.index().url },
    { title: 'Favoritos', href: drive.starred.index().url },
    { title: 'Papelera', href: drive.trash.index().url },
];

const page = usePage();
const navItems = computed<NavItem[]>(() =>
    page.props.auth.user?.is_admin
        ? [...mainNavItems, { title: 'Cuentas', href: adminAccounts().url }]
        : mainNavItems,
);
</script>

<template>
    <Sidebar collapsible="offcanvas" class="group-data-[side=left]:border-r-0">
        <SidebarHeader class="px-5 pt-5 pb-4">
            <Link
                :href="drive.index()"
                class="w-fit rounded-xl focus-visible:ring-[3px] focus-visible:ring-cobalt/50 focus-visible:outline-none"
            >
                <AppLogo />
                <span class="sr-only">Ir a Mi Drive</span>
            </Link>
        </SidebarHeader>

        <SidebarContent class="px-3">
            <NavMain :items="navItems" />
        </SidebarContent>

        <SidebarFooter class="gap-3 p-3">
            <AccountPlanBadge />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
