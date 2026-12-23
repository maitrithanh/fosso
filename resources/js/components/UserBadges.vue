<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { User } from '@/types';

defineProps<{ user: User }>();
</script>

<template>
    <span class="flex flex-wrap gap-1.5">
        <Badge v-if="user.lockedAt" variant="outline" class="border-destructive/40 text-destructive">Đã khoá</Badge>
        <Badge v-if="user.isAdmin">Quản trị viên</Badge>
        <Badge v-if="!user.verified" variant="outline" class="border-warning/40 text-warning">Chưa xác minh email</Badge>
        <Badge v-if="user.twoFactor" variant="secondary">2 bước</Badge>
    </span>
</template>
