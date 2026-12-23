<script setup lang="ts">
import { appName } from '@/lib/app';
</script>

<template>
    <span class="flex items-center gap-2.5 font-semibold">
        <img src="/favicon.svg" alt="" class="size-8 shrink-0" />
        {{ appName }}
    </span>
</template>
