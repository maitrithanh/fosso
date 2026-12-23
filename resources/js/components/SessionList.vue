<script setup lang="ts">
import { appName } from '@/lib/app';
import { Monitor, Smartphone } from '@lucide/vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import { Badge } from '@/components/ui/badge';
import { ago, device, isMobile } from '@/lib/format';
import type { LoginSession } from '@/types';

defineProps<{ sessions: LoginSession[]; revocable?: boolean }>();
</script>

<template>
    <p v-if="!sessions.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">Không có phiên nào đang mở.</p>
    <ul v-else class="divide-y rounded-lg border bg-card">
        <li v-for="session in sessions" :key="session.id" class="flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3">
            <component :is="isMobile(session.userAgent) ? Smartphone : Monitor" class="size-5 shrink-0 text-muted-foreground" />
            <div class="min-w-0 flex-1 basis-52">
                <p class="flex flex-wrap items-center gap-2 font-medium">
                    {{ device(session.userAgent) }}
                    <Badge v-if="session.current" variant="secondary">Thiết bị này</Badge>
                </p>
                <p class="text-sm text-muted-foreground">IP {{ session.ip }}, hoạt động {{ ago(session.lastSeenAt) }}</p>
                <p v-if="session.apps.length" class="text-sm text-muted-foreground">Đang dùng: {{ session.apps.join(', ') }}</p>
            </div>
            <ConfirmButton
                v-if="revocable && !session.current"
                size="sm"
                title="Đăng xuất phiên này?"
                :description="`Thiết bị đó sẽ phải đăng nhập lại vào ${appName} và các ứng dụng đang dùng.`"
                action="Đăng xuất"
                method="delete"
                :url="`/sessions/${session.id}`"
            >
                Đăng xuất
            </ConfirmButton>
        </li>
    </ul>
</template>
