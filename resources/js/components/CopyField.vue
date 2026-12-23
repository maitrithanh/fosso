<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{ label: string; value: string }>();
const copied = ref(false);

async function copy() {
    await navigator.clipboard.writeText(props.value);
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
}
</script>

<template>
    <div class="grid gap-1">
        <span class="text-sm text-muted-foreground">{{ label }}</span>
        <div class="flex items-center gap-2 rounded-md border bg-muted/60 py-1 pr-1 pl-3">
            <code class="min-w-0 flex-1 truncate text-sm select-all" :title="value">{{ value }}</code>
            <Button variant="ghost" size="icon-sm" :aria-label="`Chép ${label}`" @click="copy">
                <component :is="copied ? Check : Copy" />
            </Button>
        </div>
    </div>
</template>
