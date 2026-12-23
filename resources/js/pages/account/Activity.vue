<script setup lang="ts">
import LogList from '@/components/LogList.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import type { Log, Page } from '@/types';

defineProps<{ logs: Page<Log> }>();
</script>

<template>
    <PageHeader title="Hoạt động" description="Những gì đã xảy ra với tài khoản của bạn. Có việc nào không phải bạn làm thì hãy đổi mật khẩu ngay." />
    <LogList :logs="logs.data" />
    <Pager :page="logs" />
</template>
