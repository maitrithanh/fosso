<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Field from '@/components/Field.vue';
import PageHeader from '@/components/PageHeader.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import type { SharedProps } from '@/types';

const user = usePage<SharedProps>().props.auth!;
const form = useForm({ name: user.name, email: user.email, current_password: '' });
const page = usePage<SharedProps>();
const emailChanged = computed(() => form.email !== page.props.auth?.email);
</script>

<template>
    <PageHeader title="Hồ sơ" description="Tên và email này được gửi cho các ứng dụng bạn đăng nhập." />
    <form class="grid max-w-md gap-5" @submit.prevent="form.put('/user/profile-information', { preserveScroll: true, onSuccess: () => form.reset('current_password') })">
        <Field v-model="form.name" label="Họ tên" name="name" autocomplete="name" required maxlength="255" :error="form.errors.name" />
        <Field v-model="form.email" label="Email" type="email" name="email" autocomplete="email" required maxlength="255" :error="form.errors.email" :hint="emailChanged ? 'Bạn phải xác minh email mới trước khi vào tiếp các ứng dụng.' : undefined" />
        <Field v-if="emailChanged" v-model="form.current_password" label="Mật khẩu hiện tại" type="password" name="current_password" autocomplete="current-password" required :error="form.errors.current_password" />
        <SubmitButton class="justify-self-start" :processing="form.processing">Lưu thay đổi</SubmitButton>
    </form>
</template>
