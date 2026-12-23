<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Field from '@/components/Field.vue';
import IconsaxIcon from '@/components/IconsaxIcon.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

defineProps<{ canRegister: boolean }>();
const page = usePage<SharedProps>();
const form = useForm({ email: '', password: '', remember: false });
</script>

<template>
    <AuthLayout title="Đăng nhập" :status="page.props.flash?.status ?? undefined">
        <form class="grid gap-5 sm:gap-6" @submit.prevent="form.post('/login', { onError: () => form.reset('password') })">
            <Field
                v-model="form.email"
                label="Email"
                placeholder="Nhập email"
                type="email"
                name="email"
                autocomplete="username"
                class="h-12 px-4 shadow-none sm:h-13"
                required
                autofocus
                :error="form.errors.email"
            />
            <Field
                v-model="form.password"
                label="Mật khẩu"
                placeholder="Nhập mật khẩu"
                type="password"
                name="password"
                autocomplete="current-password"
                class="h-12 ps-4 shadow-none sm:h-13"
                required
                :error="form.errors.password"
            />
            <div class="-my-2 flex flex-wrap items-center justify-between gap-x-4 text-sm">
                <Label class="min-h-11 cursor-pointer font-normal">
                    <Checkbox v-model="form.remember" class="bg-card">
                        <IconsaxIcon name="tick-circle" class="size-3.5" />
                    </Checkbox>
                    Ghi nhớ đăng nhập
                </Label>
                <Link href="/forgot-password" class="inline-flex min-h-11 items-center font-semibold text-primary underline-offset-4 hover:underline">
                    Quên mật khẩu?
                </Link>
            </div>
            <SubmitButton :processing="form.processing" class="h-13 text-base font-semibold sm:h-14">Đăng nhập</SubmitButton>
        </form>
        <p v-if="canRegister" class="mt-6 text-muted-foreground">
            Chưa có tài khoản? <Link href="/register" class="font-medium text-primary underline-offset-4 hover:underline">Đăng ký</Link>
        </p>
    </AuthLayout>
</template>
