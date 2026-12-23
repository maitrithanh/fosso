<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ago, dateTime, device } from '@/lib/format';
import { eventLabel, eventTone } from '@/lib/events';
import type { Log } from '@/types';

defineProps<{ logs: Log[]; showUser?: boolean }>();

const tones = { ok: 'bg-success', info: 'bg-muted-foreground/50', warn: 'bg-warning', bad: 'bg-destructive' };
</script>

<template>
    <p v-if="!logs.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">Chưa có hoạt động nào.</p>
    <ul v-else class="divide-y rounded-lg border bg-card">
        <li v-for="log in logs" :key="log.id" class="flex items-start gap-3 px-4 py-3">
            <span class="mt-2 size-2 shrink-0 rounded-full" :class="tones[eventTone(log.event)]" />
            <div class="min-w-0 flex-1">
                <p class="font-medium">
                    {{ eventLabel(log.event) }}<template v-if="log.client">: {{ log.client.name }}</template>
                </p>
                <p class="text-sm break-words text-muted-foreground">
                    <template v-if="showUser">
                        <Link v-if="log.user" :href="`/admin/users/${log.user.id}`" class="text-foreground underline-offset-4 hover:underline">{{ log.user.email }}</Link>
                        <span v-else-if="log.meta?.email">{{ log.meta.email }}</span>
                        <template v-if="log.user || log.meta?.email">, </template>
                    </template>
                    {{ device(log.userAgent) }}<template v-if="log.ip">, IP {{ log.ip }}</template>
                </p>
                <p v-if="log.meta?.from" class="text-sm text-muted-foreground">Từ {{ log.meta.from }} sang {{ log.meta.to }}</p>
                <p v-if="log.actor" class="text-sm text-muted-foreground">Thực hiện bởi {{ showUser ? log.actor.email : 'quản trị viên' }}</p>
            </div>
            <time :datetime="log.createdAt" :title="dateTime(log.createdAt)" class="shrink-0 pt-0.5 text-sm text-muted-foreground">{{ ago(log.createdAt) }}</time>
        </li>
    </ul>
</template>
