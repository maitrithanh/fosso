<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Download, ShieldCheck, ShieldOff } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmButton from '@/components/ConfirmButton.vue';
import CopyField from '@/components/CopyField.vue';
import Field from '@/components/Field.vue';
import PageHeader from '@/components/PageHeader.vue';
import Section from '@/components/Section.vue';
import SessionList from '@/components/SessionList.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import { Button } from '@/components/ui/button';
import type { LoginSession } from '@/types';

defineProps<{ twoFactor: { enabled: boolean; qr: string | null; secret: string | null }; sessions: LoginSession[] }>();

const TWO_FACTOR = '/user/two-factor-authentication';
const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const confirm = useForm({ code: '' });
const starting = ref(false);
const codes = ref<string[]>([]);

async function showCodes() {
    const response = await fetch('/user/two-factor-recovery-codes', { headers: { Accept: 'application/json' } });
    if (response.ok) codes.value = await response.json();
    // Quá lâu chưa nhập mật khẩu: tải lại trang để được hỏi.
    else if (response.status === 423) router.reload();
    else toast.error('Không tải được mã khôi phục. Hãy thử lại.');
}

function regenerate() {
    router.post('/user/two-factor-recovery-codes', {}, { preserveScroll: true, preserveState: true, onSuccess: showCodes });
}

function download() {
    const link = document.createElement('a');
    link.href = `data:text/plain;charset=utf-8,${encodeURIComponent(codes.value.join('\n'))}`;
    link.download = 'ma-khoi-phuc-fosso.txt';
    link.click();
}
</script>

<template>
    <PageHeader title="Bảo mật" />

    <Section title="Xác thực 2 bước" description="Ngoài mật khẩu, mỗi lần đăng nhập cần thêm mã từ điện thoại của bạn.">
        <div v-if="twoFactor.enabled" class="grid gap-5">
            <p class="flex items-center gap-2 font-medium text-success"><ShieldCheck class="size-5" />Đang bật</p>
            <div v-if="codes.length" class="rounded-lg border bg-card p-4">
                <p class="font-medium">Mã khôi phục</p>
                <p class="mt-1 text-sm text-muted-foreground">Cất ở nơi an toàn. Mỗi mã dùng được một lần khi bạn mất điện thoại.</p>
                <ul class="mt-4 grid gap-x-6 gap-y-1 text-sm tabular-nums sm:grid-cols-2">
                    <li v-for="code in codes" :key="code"><code>{{ code }}</code></li>
                </ul>
                <div class="mt-4 flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" @click="download"><Download />Tải xuống</Button>
                    <Button variant="ghost" size="sm" @click="regenerate">Tạo mã mới</Button>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="!codes.length" variant="outline" @click="showCodes">Xem mã khôi phục</Button>
                <ConfirmButton title="Tắt xác thực 2 bước?" description="Tài khoản sẽ chỉ còn được bảo vệ bằng mật khẩu." action="Tắt" danger method="delete" :url="TWO_FACTOR">Tắt</ConfirmButton>
            </div>
        </div>

        <div v-else-if="twoFactor.qr" class="grid gap-6 sm:grid-cols-[auto_minmax(0,1fr)]">
            <!-- SVG do chính máy chủ tạo. Nền trắng để máy quét đọc được cả ở giao diện tối. -->
            <div class="self-start justify-self-start rounded-lg border bg-white p-3" role="img" aria-label="Mã QR để thêm vào ứng dụng xác thực" v-html="twoFactor.qr" />
            <div class="grid content-start gap-5">
                <p>Quét mã bằng Google Authenticator, 1Password hoặc ứng dụng tương tự, rồi nhập mã 6 số hiện ra.</p>
                <CopyField label="Không quét được? Nhập khoá này" :value="twoFactor.secret!" />
                <form class="grid gap-4" @submit.prevent="confirm.post('/user/confirmed-two-factor-authentication', { errorBag: 'confirmTwoFactorAuthentication', preserveScroll: true, onSuccess: showCodes })">
                    <Field v-model="confirm.code" label="Mã xác thực" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required :error="confirm.errors.code" />
                    <div class="flex flex-wrap gap-2">
                        <SubmitButton :processing="confirm.processing">Bật xác thực 2 bước</SubmitButton>
                        <Button type="button" variant="ghost" size="lg" class="h-11" @click="router.delete(TWO_FACTOR, { preserveScroll: true })">Huỷ</Button>
                    </div>
                </form>
            </div>
        </div>

        <div v-else class="grid gap-4">
            <p class="flex items-center gap-2 font-medium text-warning"><ShieldOff class="size-5" />Đang tắt</p>
            <Button class="justify-self-start" :disabled="starting" @click="router.post(TWO_FACTOR, {}, { preserveScroll: true, onStart: () => (starting = true), onFinish: () => (starting = false) })">Thiết lập</Button>
        </div>
    </Section>

    <Section title="Mật khẩu" description="Đổi mật khẩu sẽ đăng xuất mọi thiết bị khác.">
        <form class="grid max-w-md gap-5" @submit.prevent="password.put('/user/password', { preserveScroll: true, onSuccess: () => password.reset(), onError: () => password.reset() })">
            <Field v-model="password.current_password" label="Mật khẩu hiện tại" type="password" name="current_password" autocomplete="current-password" required :error="password.errors.current_password" />
            <Field v-model="password.password" label="Mật khẩu mới" type="password" name="password" autocomplete="new-password" required minlength="8" hint="Ít nhất 8 ký tự." :error="password.errors.password" />
            <Field v-model="password.password_confirmation" label="Nhập lại mật khẩu mới" type="password" name="password_confirmation" autocomplete="new-password" required :match="password.password" />
            <SubmitButton class="justify-self-start" :processing="password.processing">Đổi mật khẩu</SubmitButton>
        </form>
    </Section>

    <Section title="Phiên đăng nhập" description="Thấy thiết bị lạ? Hãy đăng xuất nó rồi đổi mật khẩu.">
        <SessionList :sessions="sessions" revocable />
        <ConfirmButton v-if="sessions.length > 1" class="mt-4" title="Đăng xuất mọi thiết bị khác?" description="Các thiết bị đó sẽ phải đăng nhập lại. Bạn vẫn đăng nhập ở đây." action="Đăng xuất" method="delete" url="/sessions">Đăng xuất mọi thiết bị khác</ConfirmButton>
    </Section>
</template>
