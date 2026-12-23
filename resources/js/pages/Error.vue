<script setup lang="ts">
import { appName } from '@/lib/app';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{ status: number; message?: string | null; detail?: string }>();

const texts: Record<number, [string, string]> = {
    400: ['Yêu cầu không hợp lệ', 'Địa chỉ này thiếu thông tin cần thiết.'],
    401: ['Yêu cầu không hợp lệ', `Ứng dụng chưa được phép dùng ${appName}.`],
    403: ['Bạn không có quyền', 'Trang này chỉ dành cho người có quyền phù hợp.'],
    404: ['Không tìm thấy trang', 'Địa chỉ có thể đã đổi hoặc bị gõ nhầm.'],
    429: ['Thao tác quá nhanh', 'Hãy đợi một phút rồi thử lại.'],
    500: ['Hệ thống gặp lỗi', 'Lỗi đã được ghi lại. Hãy thử lại sau ít phút.'],
    503: ['Đang bảo trì', 'Hệ thống sẽ hoạt động lại sau ít phút.'],
};
const text = computed(() => texts[props.status] ?? texts[500]);
</script>

<template>
    <AuthLayout :title="text[0]" :description="message || text[1]">
        <p v-if="detail" class="mb-6 text-sm text-muted-foreground">Mã lỗi: {{ detail }}</p>
        <Button as-child size="lg" class="h-11"><a href="/">Về trang tài khoản</a></Button>
    </AuthLayout>
</template>
