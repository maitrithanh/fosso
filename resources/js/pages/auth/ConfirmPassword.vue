<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Field from '@/components/Field.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const form = useForm({ password: '' });
</script>

<template>
    <AuthLayout title="Xác nhận mật khẩu" description="Trang tiếp theo chứa thiết lập quan trọng nên cần nhập lại mật khẩu.">
        <form class="grid gap-5" @submit.prevent="form.post('/user/confirm-password', { onError: () => form.reset() })">
            <Field v-model="form.password" label="Mật khẩu" placeholder="Nhập mật khẩu" type="password" name="password" autocomplete="current-password" required autofocus :error="form.errors.password" />
            <SubmitButton :processing="form.processing">Tiếp tục</SubmitButton>
        </form>
    </AuthLayout>
</template>
