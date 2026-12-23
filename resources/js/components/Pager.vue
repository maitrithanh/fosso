<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Page } from '@/types';

defineProps<{ page: Page<unknown> }>();
</script>

<template>
    <nav v-if="page.prev_page_url || page.next_page_url" class="mt-4 flex items-center justify-between gap-4" aria-label="Phân trang">
        <p class="text-sm text-muted-foreground">
            {{ page.from }}–{{ page.to }}<template v-if="page.total"> trong {{ page.total }}</template>
        </p>
        <div class="flex gap-2">
            <Button v-if="page.prev_page_url" as-child variant="outline" size="sm"><Link :href="page.prev_page_url"><ChevronLeft />Trước</Link></Button>
            <Button v-if="page.next_page_url" as-child variant="outline" size="sm"><Link :href="page.next_page_url">Sau<ChevronRight /></Link></Button>
        </div>
    </nav>
</template>
