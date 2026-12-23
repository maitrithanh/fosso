<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Field from '@/components/Field.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const form = useForm({ email: '' });
</script>

<template>
    <AuthLayout title="Quên mật khẩu" description="Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu." :status="page.props.flash?.status ?? undefined">
        <form class="grid gap-5" @submit.prevent="form.post('/forgot-password')">
            <Field v-model="form.email" label="Email" placeholder="Nhập email" type="email" name="email" autocomplete="username" required maxlength="255" autofocus :error="form.errors.email" />
            <SubmitButton :processing="form.processing">Gửi liên kết</SubmitButton>
        </form>
        <p class="mt-6"><Link href="/login" class="font-medium text-primary underline-offset-4 hover:underline">Quay lại đăng nhập</Link></p>
    </AuthLayout>
</template>
