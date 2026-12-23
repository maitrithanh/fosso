<script setup lang="ts">
import { ArrowUpRight } from '@lucide/vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';

defineProps<{ apps: { id: string; name: string; homeUrl: string | null; connected: boolean }[] }>();
</script>

<template>
    <PageHeader title="Ứng dụng" description="Mở ứng dụng mà không cần đăng nhập lại." />
    <p v-if="!apps.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">Chưa có ứng dụng nào. Ứng dụng sẽ hiện ở đây khi quản trị viên thêm vào hoặc khi bạn đăng nhập lần đầu.</p>
    <ul v-else class="divide-y rounded-lg border bg-card">
        <li v-for="app in apps" :key="app.id" class="flex flex-wrap items-center gap-4 p-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-secondary text-lg font-semibold text-secondary-foreground" aria-hidden="true">{{ app.name[0].toUpperCase() }}</span>
            <div class="min-w-0 flex-1 basis-40">
                <p class="truncate font-medium">{{ app.name }}</p>
                <p class="text-sm text-muted-foreground">{{ app.connected ? 'Đã kết nối với tài khoản' : 'Chưa dùng lần nào' }}</p>
            </div>
            <div class="flex gap-2">
                <ConfirmButton
                    v-if="app.connected"
                    variant="ghost"
                    :title="`Ngắt ${app.name}?`"
                    description="Ứng dụng này không còn đọc được thông tin tài khoản của bạn. Lần sau vào lại sẽ kết nối lại."
                    action="Ngắt kết nối"
                    method="delete"
                    :url="`/apps/${app.id}`"
                >
                    Ngắt kết nối
                </ConfirmButton>
                <Button v-if="app.homeUrl" as-child variant="outline"><a :href="app.homeUrl">Mở<ArrowUpRight /></a></Button>
            </div>
        </li>
    </ul>
</template>
