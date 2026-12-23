<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import LogList from '@/components/LogList.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { eventLabel } from '@/lib/events';
import type { Log, Page } from '@/types';

const props = defineProps<{ logs: Page<Log>; events: string[]; filters: { event: string | null; search: string | null } }>();
const search = ref(props.filters.search ?? '');
const event = ref(props.filters.event ?? 'all');

const apply = () => router.get('/admin/audit', { ...(search.value && { search: search.value }), ...(event.value !== 'all' && { event: event.value }) }, { preserveState: true, replace: true });
</script>

<template>
    <PageHeader title="Nhật ký" description="Mọi việc liên quan tới đăng nhập, tài khoản và ứng dụng." />
    <form class="mb-4 flex flex-wrap gap-2" role="search" @submit.prevent="apply">
        <Input v-model="search" type="search" class="h-10 min-w-0 flex-1 basis-56 bg-card" placeholder="Tên, email hoặc địa chỉ IP" aria-label="Tìm trong nhật ký" />
        <Select v-model="event" @update:model-value="apply">
            <SelectTrigger class="w-full bg-card data-[size=default]:h-10 sm:w-72" aria-label="Loại sự kiện"><SelectValue /></SelectTrigger>
            <SelectContent>
                <SelectItem value="all">Mọi sự kiện</SelectItem>
                <SelectItem v-for="name in events" :key="name" :value="name">{{ eventLabel(name) }}</SelectItem>
            </SelectContent>
        </Select>
        <Button type="submit" variant="outline" class="h-10"><Search />Tìm</Button>
    </form>
    <LogList :logs="logs.data" show-user />
    <Pager :page="logs" />
</template>
