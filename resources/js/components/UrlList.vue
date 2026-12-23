<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import Field from '@/components/Field.vue';
import { Button } from '@/components/ui/button';

defineProps<{ label: string; hint: string; name: string; errors: Record<string, string>; placeholder: string }>();
const urls = defineModel<string[]>({ required: true });
</script>

<template>
    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm leading-none font-medium">{{ label }}</legend>
        <p class="text-sm text-muted-foreground">{{ hint }}</p>
        <div v-for="(_, i) in urls" :key="i" class="flex gap-2">
            <Field v-model="urls[i]" :label="`${label} ${i + 1}`" label-hidden type="url" required :placeholder="placeholder" :error="errors[`${name}.${i}`]" />
            <Button type="button" variant="ghost" size="icon" class="size-11" :aria-label="`Bỏ địa chỉ ${i + 1}`" @click="urls = urls.filter((_, index) => index !== i)"><X /></Button>
        </div>
        <p v-if="errors[name]" class="text-sm text-destructive">{{ errors[name] }}</p>
        <Button type="button" variant="outline" size="sm" class="justify-self-start" @click="urls = [...urls, '']"><Plus />Thêm địa chỉ</Button>
    </fieldset>
</template>
