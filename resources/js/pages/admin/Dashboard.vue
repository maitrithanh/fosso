<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import LogList from '@/components/LogList.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import type { Log } from '@/types';

const props = defineProps<{ stats: Record<'users' | 'activeUsers' | 'clients' | 'failedLogins' | 'withoutTwoFactor' | 'locked', number>; logs: Log[] }>();

const items = [
    { label: 'Người dùng', value: props.stats.users, href: '/admin/users' },
    { label: 'Đang đăng nhập', value: props.stats.activeUsers, href: '/admin/users' },
    { label: 'Ứng dụng', value: props.stats.clients, href: '/admin/clients' },
    { label: 'Đăng nhập lỗi trong 24 giờ', value: props.stats.failedLogins, href: '/admin/audit?event=login_failed' },
    { label: 'Chưa bật 2 bước', value: props.stats.withoutTwoFactor, href: '/admin/users?status=no2fa' },
    { label: 'Đang bị khoá', value: props.stats.locked, href: '/admin/users?status=locked' },
];
</script>

<template>
    <PageHeader title="Tổng quan" />
    <!-- Khe 1px trên nền màu viền tạo đường kẻ, không phụ thuộc số cột. -->
    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border bg-border sm:grid-cols-3">
        <Link v-for="item in items" :key="item.label" :href="item.href" class="flex flex-col-reverse justify-end gap-1 bg-card p-4 outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset sm:p-5">
            <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
            <dd class="text-2xl font-semibold tabular-nums">{{ item.value.toLocaleString('vi-VN') }}</dd>
        </Link>
    </dl>
    <div class="mt-10 mb-4 flex items-center justify-between">
        <h2 class="font-semibold">Hoạt động gần đây</h2>
        <Button as-child variant="link" class="px-0"><Link href="/admin/audit">Xem nhật ký</Link></Button>
    </div>
    <LogList :logs="logs" show-user />
</template>
