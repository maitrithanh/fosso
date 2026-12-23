<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Field from '@/components/Field.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const recovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });
const description = computed(() => (recovery.value ? 'Nhập một mã khôi phục bạn đã lưu. Mỗi mã chỉ dùng được một lần.' : 'Nhập mã 6 số trong ứng dụng xác thực của bạn.'));
const error = computed(() => form.errors.code ?? form.errors.recovery_code ?? (form.errors as Record<string, string>).email);

function toggle() {
    recovery.value = !recovery.value;
    form.reset();
    form.clearErrors();
}
</script>

<template>
    <AuthLayout title="Xác thực 2 bước" :description="description">
        <form class="grid gap-5" @submit.prevent="form.post('/two-factor-challenge', { onError: () => form.reset() })">
            <Field v-if="recovery" key="recovery" v-model="form.recovery_code" label="Mã khôi phục" placeholder="Nhập mã khôi phục" name="recovery_code" autocomplete="off" required autofocus :error="error" />
            <Field v-else key="code" v-model="form.code" label="Mã xác thực" placeholder="000000" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" class="text-lg tracking-[0.4em] tabular-nums md:text-lg" required autofocus :error="error" />
            <SubmitButton :processing="form.processing">Đăng nhập</SubmitButton>
            <Button type="button" variant="link" class="justify-self-start px-0" @click="toggle">{{ recovery ? 'Dùng ứng dụng xác thực' : 'Dùng mã khôi phục' }}</Button>
        </form>
    </AuthLayout>
</template>
