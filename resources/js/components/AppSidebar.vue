<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CircleDollarSign,
    FolderKanban,
    Inbox,
    Lightbulb,
    Settings,
    Sun,
    Target,
    Activity,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Today', href: '/today', icon: Sun },
    { title: 'Projects', href: '/projects', icon: FolderKanban },
    { title: 'Waiting', href: '/waiting', icon: Inbox },
    { title: 'Money', href: '/money', icon: CircleDollarSign },
    { title: 'Goals', href: '/goals', icon: Target },
    { title: 'Ideas', href: '/ideas', icon: Lightbulb },
    { title: 'Activity', href: '/activity', icon: Activity },
    { title: 'Settings', href: '/settings/profile', icon: Settings },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/today">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
