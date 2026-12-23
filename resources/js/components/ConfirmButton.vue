<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import type { ButtonVariants } from '@/components/ui/button';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button, buttonVariants } from '@/components/ui/button';

defineOptions({ inheritAttrs: false });
const props = defineProps<{
    title: string;
    description: string;
    action: string;
    method: 'post' | 'put' | 'delete';
    url: string;
    data?: Record<string, string | boolean>;
    variant?: ButtonVariants['variant'];
    size?: ButtonVariants['size'];
    danger?: boolean;
}>();

const run = () => router.visit(props.url, { method: props.method, data: props.data, preserveScroll: true });
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <Button :variant="variant ?? 'outline'" :size="size ?? 'default'" v-bind="$attrs"><slot /></Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription>{{ description }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Huỷ</AlertDialogCancel>
                <AlertDialogAction :class="danger && buttonVariants({ variant: 'destructive' })" @click="run">{{ action }}</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
