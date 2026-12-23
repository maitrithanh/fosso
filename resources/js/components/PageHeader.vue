<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; description?: string }>();
</script>

<template>
    <Head :title="title" />
    <header class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight break-words">{{ title }}</h1>
            <p v-if="description" class="mt-1 max-w-prose text-muted-foreground">{{ description }}</p>
        </div>
        <div class="flex flex-wrap gap-2"><slot /></div>
    </header>
</template>
