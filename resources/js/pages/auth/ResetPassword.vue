<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '@/components/Field.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <AuthLayout title="Đặt mật khẩu mới" description="Sau khi lưu, mọi thiết bị đang đăng nhập sẽ bị đăng xuất.">
        <form class="grid gap-5" @submit.prevent="form.post('/reset-password', { onError: () => form.reset('password', 'password_confirmation') })">
            <Field v-model="form.email" label="Email" placeholder="Email của bạn" type="email" name="email" autocomplete="username" required readonly :error="form.errors.email" />
            <Field v-model="form.password" label="Mật khẩu mới" placeholder="Nhập mật khẩu mới" type="password" name="password" autocomplete="new-password" required minlength="8" autofocus hint="Ít nhất 8 ký tự." :error="form.errors.password" />
            <Field v-model="form.password_confirmation" label="Nhập lại mật khẩu mới" placeholder="Nhập lại mật khẩu mới" type="password" name="password_confirmation" autocomplete="new-password" required :match="form.password" />
            <SubmitButton :processing="form.processing">Lưu mật khẩu</SubmitButton>
        </form>
    </AuthLayout>
</template>
