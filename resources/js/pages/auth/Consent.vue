<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { SharedProps } from '@/types';

const props = defineProps<{ client: string; scopes: string[]; authToken: string; action: string }>();
const page = usePage<SharedProps>();
const processing = ref(false);

const answer = (method: 'post' | 'delete') =>
    router.visit(props.action, { method, data: { auth_token: props.authToken }, onStart: () => (processing.value = true), onFinish: () => (processing.value = false) });
</script>

<template>
    <AuthLayout :title="`Cho phép ${client}?`" :description="`Ứng dụng muốn dùng tài khoản ${page.props.auth?.email} để:`">
        <ul class="grid gap-3">
            <li v-for="scope in scopes" :key="scope" class="flex gap-3"><Check class="mt-0.5 size-5 shrink-0 text-success" />{{ scope }}</li>
        </ul>
        <div class="mt-8 grid grid-cols-2 gap-3">
            <Button variant="outline" size="lg" class="h-11" :disabled="processing" @click="answer('delete')">Từ chối</Button>
            <Button size="lg" class="h-11" :disabled="processing" @click="answer('post')">Cho phép</Button>
        </div>
    </AuthLayout>
</template>
