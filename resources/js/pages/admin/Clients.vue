<script setup lang="ts">
import { appName } from '@/lib/app';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Plus } from '@lucide/vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import type { Client } from '@/types';

defineProps<{ clients: (Client & { activeUsers: number })[] }>();
</script>

<template>
    <PageHeader title="Ứng dụng kết nối" :description="`Những ứng dụng được phép đăng nhập qua ${appName}.`">
        <Button as-child><Link href="/admin/clients/create"><Plus />Thêm ứng dụng</Link></Button>
    </PageHeader>
    <p v-if="!clients.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">Chưa có ứng dụng nào. Thêm ứng dụng để lấy client ID và secret.</p>
    <ul v-else class="divide-y overflow-hidden rounded-lg border bg-card">
        <li v-for="client in clients" :key="client.id">
            <Link :href="`/admin/clients/${client.id}`" class="flex items-center gap-4 p-4 outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset">
                <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-secondary text-lg font-semibold text-secondary-foreground" aria-hidden="true">{{ client.name[0].toUpperCase() }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium">{{ client.name }}</span>
                    <span class="block truncate text-sm text-muted-foreground">{{ client.homeUrl ?? client.redirectUris[0] }}</span>
                </span>
                <span class="hidden text-sm text-muted-foreground sm:block">{{ client.activeUsers }} người đang dùng</span>
                <ChevronRight class="size-4 shrink-0 text-muted-foreground" />
            </Link>
        </li>
    </ul>
</template>
