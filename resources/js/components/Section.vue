<script setup lang="ts">
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <section class="grid gap-x-10 gap-y-5 border-t py-8 first-of-type:border-t-0 first-of-type:pt-0 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <div>
            <h2 class="font-semibold">{{ title }}</h2>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">{{ description }}</p>
        </div>
        <div class="min-w-0"><slot /></div>
    </section>
</template>
