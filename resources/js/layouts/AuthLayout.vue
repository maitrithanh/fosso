<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import Logo from '@/components/Logo.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import type { SharedProps } from '@/types';

defineProps<{ title: string; description?: string; status?: string }>();
const page = usePage<SharedProps>();
</script>

<template>
    <Head :title="title" />
    <div class="grid min-h-dvh grid-rows-[auto_1fr] lg:grid-cols-2 lg:grid-rows-1">
        <aside class="relative min-h-28 overflow-hidden bg-background sm:min-h-40" aria-hidden="true">
            <!-- Tâm trống lệch về mép trái, phần còn lại của đĩa nằm ngoài khung. -->
            <div class="absolute top-1/2 left-0 w-[166vw] -translate-x-[43%] -translate-y-1/2 lg:w-[max(83vw,133dvh)]">
                <img src="/trong-dong-dia.webp" alt="" width="1500" height="1500" class="size-full motion-safe:animate-[spin_60s_linear_infinite]" />
            </div>
        </aside>
        <main class="flex items-start justify-center px-6 py-9 sm:items-center sm:px-12 lg:py-14 xl:px-16">
            <div class="w-full max-w-lg">
                <Logo class="mb-8 text-xl sm:mb-10 sm:text-2xl lg:justify-center [&>img]:size-10 sm:[&>img]:size-12" />
                <h1 class="text-4xl leading-tight font-bold tracking-tight xl:text-5xl">{{ title }}</h1>
                <p v-if="description" class="mt-3 text-muted-foreground">{{ description }}</p>
                <Alert v-if="page.props.flash?.error" variant="destructive" class="mt-6"><AlertDescription>{{ page.props.flash.error }}</AlertDescription></Alert>
                <Alert v-if="status" class="mt-6" role="status"><AlertDescription class="text-success">{{ status }}</AlertDescription></Alert>
                <div class="mt-6 sm:mt-8"><slot /></div>
            </div>
        </main>
    </div>
</template>
