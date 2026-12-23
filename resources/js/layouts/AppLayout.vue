<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import 'vue-sonner/style.css';
import AppSidebar from '@/components/AppSidebar.vue';
import Logo from '@/components/Logo.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const open = ref(false);

/** Fortify báo kết quả bằng mã, không phải câu chữ. */
const statuses: Record<string, string> = {
    'profile-information-updated': 'Đã lưu hồ sơ.',
    'password-updated': 'Đã đổi mật khẩu.',
    'two-factor-authentication-confirmed': 'Đã bật xác thực 2 bước.',
    'two-factor-authentication-disabled': 'Đã tắt xác thực 2 bước.',
    'recovery-codes-generated': 'Đã tạo mã khôi phục mới.',
};

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        const success = flash.success ?? (flash.status && statuses[flash.status]);
        if (success) toast.success(success);
        if (flash.error) toast.error(flash.error);
    },
    { immediate: true, flush: 'post' },
);
watch(() => page.url, () => (open.value = false));
</script>

<template>
    <div class="min-h-dvh lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <header class="flex items-center justify-between border-b bg-card px-4 py-3 lg:hidden">
            <Logo />
            <Sheet v-model:open="open">
                <SheetTrigger as-child><Button variant="ghost" size="icon-lg" aria-label="Mở menu"><Menu class="size-5" /></Button></SheetTrigger>
                <SheetContent side="left" class="w-72 bg-card">
                    <SheetTitle class="sr-only">Menu</SheetTitle>
                    <SheetDescription class="sr-only">Điều hướng chính</SheetDescription>
                    <AppSidebar />
                </SheetContent>
            </Sheet>
        </header>
        <aside class="sticky top-0 hidden h-dvh border-r bg-card lg:block"><AppSidebar /></aside>
        <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-8 lg:py-12">
            <Alert v-if="page.props.auth && !page.props.auth.verified" class="mb-8">
                <AlertDescription class="block text-foreground">
                    Email chưa được xác minh nên bạn chưa vào được các ứng dụng.
                    <Link href="/email/verify" class="font-medium text-primary underline underline-offset-4">Xác minh email</Link>
                </AlertDescription>
            </Alert>
            <slot />
        </main>
        <Toaster position="bottom-right" theme="light" />
    </div>
</template>
