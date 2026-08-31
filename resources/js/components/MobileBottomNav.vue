<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    CircleDollarSign,
    FolderKanban,
    Inbox,
    Lightbulb,
    MoreHorizontal,
    Plus,
    Sun,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { isCurrentUrl } = useCurrentUrl();
const moreOpen = ref(false);
const addOpen = ref(false);

const page = usePage();
const wipWarning = computed(
    () => page.props.flash?.wip_warning as string | undefined,
);

const items = [
    { title: 'Today', href: '/today', icon: Sun },
    { title: 'Projects', href: '/projects', icon: FolderKanban },
];

const moreItems = [
    { title: 'Money', href: '/money', icon: CircleDollarSign },
    { title: 'Goals', href: '/goals', icon: Inbox },
    { title: 'Ideas', href: '/ideas', icon: Lightbulb },
    { title: 'Activity', href: '/activity', icon: Inbox },
    { title: 'Settings', href: '/settings/profile', icon: Inbox },
];
</script>

<template>
    <nav
        class="bg-background/95 supports-backdrop-filter:bg-background/80 fixed inset-x-0 bottom-0 z-40 border-t backdrop-blur md:hidden"
        style="padding-bottom: env(safe-area-inset-bottom)"
    >
        <div
            v-if="wipWarning"
            class="border-b border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
        >
            {{ wipWarning }}
        </div>
        <div class="grid grid-cols-5 items-center px-2 py-2">
            <Link
                v-for="item in items"
                :key="item.title"
                :href="item.href"
                class="flex flex-col items-center gap-1 text-[11px]"
                :class="
                    isCurrentUrl(item.href)
                        ? 'text-foreground'
                        : 'text-muted-foreground'
                "
            >
                <component :is="item.icon" class="size-5" />
                {{ item.title }}
            </Link>
            <button
                type="button"
                class="bg-primary text-primary-foreground mx-auto flex size-12 -translate-y-2 items-center justify-center rounded-full shadow"
                @click="addOpen = true"
            >
                <Plus class="size-6" />
                <span class="sr-only">Add</span>
            </button>
            <Link
                href="/waiting"
                class="flex flex-col items-center gap-1 text-[11px]"
                :class="
                    isCurrentUrl('/waiting')
                        ? 'text-foreground'
                        : 'text-muted-foreground'
                "
            >
                <Inbox class="size-5" />
                Waiting
            </Link>
            <button
                type="button"
                class="text-muted-foreground flex flex-col items-center gap-1 text-[11px]"
                @click="moreOpen = true"
            >
                <MoreHorizontal class="size-5" />
                More
            </button>
        </div>
    </nav>

    <Sheet :open="moreOpen" @update:open="moreOpen = $event">
        <SheetContent side="bottom" class="md:hidden">
            <SheetHeader>
                <SheetTitle>More</SheetTitle>
            </SheetHeader>
            <div class="grid gap-2 p-4">
                <Button
                    v-for="item in moreItems"
                    :key="item.title"
                    variant="outline"
                    class="justify-start"
                    as-child
                >
                    <Link :href="item.href" @click="moreOpen = false">
                        {{ item.title }}
                    </Link>
                </Button>
            </div>
        </SheetContent>
    </Sheet>

    <Sheet :open="addOpen" @update:open="addOpen = $event">
        <SheetContent side="bottom" class="md:hidden">
            <SheetHeader>
                <SheetTitle>Tambah</SheetTitle>
            </SheetHeader>
            <div class="grid gap-2 p-4">
                <Button variant="outline" class="justify-start" as-child>
                    <Link href="/projects" @click="addOpen = false">
                        Project baru
                    </Link>
                </Button>
                <Button variant="outline" class="justify-start" as-child>
                    <Link href="/waiting" @click="addOpen = false">
                        Waiting
                    </Link>
                </Button>
                <Button variant="outline" class="justify-start" as-child>
                    <Link href="/ideas" @click="addOpen = false">Ide</Link>
                </Button>
                <Button variant="outline" class="justify-start" as-child>
                    <Link href="/money" @click="addOpen = false">
                        Receivable
                    </Link>
                </Button>
                <Button
                    variant="ghost"
                    class="justify-start"
                    @click="
                        addOpen = false;
                        router.visit('/today');
                    "
                >
                    Kembali ke Today
                </Button>
            </div>
        </SheetContent>
    </Sheet>
</template>
