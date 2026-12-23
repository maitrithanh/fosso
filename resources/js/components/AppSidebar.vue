<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, Gauge, History, KeyRound, LayoutGrid, LogOut, ScrollText, ShieldCheck, UserRound, Users } from '@lucide/vue';
import { computed } from 'vue';
import Logo from '@/components/Logo.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
// Lúc đăng xuất, trang đổi sang khách trước khi thanh bên bị gỡ.
const user = computed(() => page.props.auth ?? { name: '', email: '', isAdmin: false });

const groups = computed(() => [
    {
        title: 'Tài khoản',
        items: [
            { label: 'Ứng dụng', href: '/', icon: LayoutGrid },
            { label: 'Hồ sơ', href: '/profile', icon: UserRound },
            { label: 'Bảo mật', href: '/security', icon: ShieldCheck },
            { label: 'Hoạt động', href: '/activity', icon: History },
        ],
    },
    ...(user.value.isAdmin
        ? [
              {
                  title: 'Quản trị',
                  items: [
                      { label: 'Tổng quan', href: '/admin', icon: Gauge },
                      { label: 'Người dùng', href: '/admin/users', icon: Users },
                      { label: 'Ứng dụng kết nối', href: '/admin/clients', icon: KeyRound },
                      { label: 'Nhật ký', href: '/admin/audit', icon: ScrollText },
                  ],
              },
          ]
        : []),
]);

const path = computed(() => page.url.split('?')[0]);
const isActive = (href: string) => path.value === href || (!['/', '/admin'].includes(href) && path.value.startsWith(`${href}/`));

</script>

<template>
    <div class="flex h-full flex-col gap-6 p-4">
        <Logo class="px-2 py-1" />
        <nav class="flex-1 space-y-6 overflow-y-auto" aria-label="Điều hướng chính">
            <div v-for="group in groups" :key="group.title">
                <p class="px-2 pb-1 text-sm text-muted-foreground">{{ group.title }}</p>
                <Link
                    v-for="item in group.items"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-10 items-center gap-3 rounded-md px-2 text-sm font-medium outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50"
                    :class="isActive(item.href) ? 'bg-secondary text-secondary-foreground' : 'text-muted-foreground'"
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                >
                    <component :is="item.icon" class="size-4 shrink-0" />{{ item.label }}
                </Link>
            </div>
        </nav>
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <button class="flex items-center gap-3 rounded-md p-2 text-left outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink text-sm font-semibold text-white">{{ user.name.trim().split(/\s+/).at(-1)?.[0]?.toUpperCase() }}</span>
                    <span class="min-w-0 flex-1 text-sm">
                        <span class="block truncate font-medium">{{ user.name }}</span>
                        <span class="block truncate text-muted-foreground">{{ user.email }}</span>
                    </span>
                    <ChevronsUpDown class="size-4 text-muted-foreground" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" class="w-60">
                <DropdownMenuItem @select="router.post('/logout')"><LogOut />Đăng xuất</DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>
