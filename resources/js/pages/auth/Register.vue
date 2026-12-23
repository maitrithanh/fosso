<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import Field from '@/components/Field.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
</script>

<template>
    <AuthLayout title="Tạo tài khoản" description="Dùng được cho mọi ứng dụng trong hệ thống.">
        <form class="grid gap-5" @submit.prevent="form.post('/register', { onError: () => form.reset('password', 'password_confirmation') })">
            <Field v-model="form.name" label="Họ tên" placeholder="Nhập họ tên" name="name" autocomplete="name" required maxlength="255" autofocus :error="form.errors.name" />
            <Field v-model="form.email" label="Email" placeholder="Nhập email" type="email" name="email" autocomplete="username" required maxlength="255" :error="form.errors.email" />
            <Field v-model="form.password" label="Mật khẩu" placeholder="Nhập mật khẩu" type="password" name="password" autocomplete="new-password" required minlength="8" hint="Ít nhất 8 ký tự." :error="form.errors.password" />
            <Field v-model="form.password_confirmation" label="Nhập lại mật khẩu" placeholder="Nhập lại mật khẩu" type="password" name="password_confirmation" autocomplete="new-password" required :match="form.password" />
            <SubmitButton :processing="form.processing">Tạo tài khoản</SubmitButton>
        </form>
        <p class="mt-6 text-muted-foreground">Đã có tài khoản? <Link href="/login" class="font-medium text-primary underline-offset-4 hover:underline">Đăng nhập</Link></p>
    </AuthLayout>
</template>
