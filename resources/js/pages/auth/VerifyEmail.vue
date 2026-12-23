<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import SubmitButton from '@/components/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const form = useForm({});
</script>

<template>
    <AuthLayout title="Xác minh email" :status="page.props.flash?.status === 'verification-link-sent' ? 'Đã gửi liên kết mới.' : undefined">
        <p>Bấm liên kết đã gửi tới <strong class="break-words">{{ page.props.auth?.email }}</strong> để tiếp tục. Không thấy thì hãy xem cả thư mục thư rác.</p>
        <form class="mt-6 grid gap-3" @submit.prevent="form.post('/email/verification-notification')">
            <SubmitButton :processing="form.processing">Gửi lại liên kết</SubmitButton>
            <div class="flex justify-between">
                <Button as-child variant="link" class="px-0"><Link href="/profile">Sửa địa chỉ email</Link></Button>
                <Button as-child variant="link" class="px-0"><Link href="/logout" method="post" as="button">Đăng xuất</Link></Button>
            </div>
        </form>
    </AuthLayout>
</template>
