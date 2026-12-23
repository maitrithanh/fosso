<script setup lang="ts">
import { Button } from '@/components/ui/button';

defineProps<{ processing: boolean }>();
</script>

<template>
    <Button type="submit" size="lg" class="h-11" :disabled="processing" :aria-busy="processing">
        <span v-if="processing" class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true" />
        <slot />
    </Button>
</template>
