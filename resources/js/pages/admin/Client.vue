<script setup lang="ts">
import { appName } from '@/lib/app';
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import CopyField from '@/components/CopyField.vue';
import Field from '@/components/Field.vue';
import PageHeader from '@/components/PageHeader.vue';
import Section from '@/components/Section.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import UrlList from '@/components/UrlList.vue';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import type { Client } from '@/types';

const props = defineProps<{ client: Client | null; secret: string | null; issuer: string }>();

const form = useForm({
    name: props.client?.name ?? '',
    home_url: props.client?.homeUrl ?? '',
    redirect_uris: props.client?.redirectUris ?? [''],
    post_logout_redirect_uris: props.client?.postLogoutRedirectUris ?? [],
    backchannel_logout_uri: props.client?.backchannelLogoutUri ?? '',
    skip_consent: props.client?.skipConsent ?? true,
    confidential: props.client?.confidential ?? true,
});
const errors = computed(() => form.errors as Record<string, string>);

const save = () => (props.client ? form.put(`/admin/clients/${props.client.id}`, { preserveScroll: true }) : form.post('/admin/clients'));
</script>

<template>
    <PageHeader :title="client?.name ?? 'Thêm ứng dụng'" />

    <Section v-if="client" title="Thông tin kết nối" description="Điền vào cấu hình OpenID Connect của ứng dụng.">
        <div class="grid max-w-xl gap-4">
            <div v-if="secret" class="grid gap-3 rounded-lg border border-warning/50 p-4">
                <p class="flex gap-2 font-medium text-warning"><TriangleAlert class="mt-0.5 size-5 shrink-0" />Chép secret ngay. Rời trang này sẽ không xem lại được.</p>
                <CopyField label="Client secret" :value="secret" />
            </div>
            <CopyField label="Client ID" :value="client.id" />
            <CopyField label="Địa chỉ discovery" :value="`${issuer}/.well-known/openid-configuration`" />
            <p v-if="!client.confidential" class="text-sm text-muted-foreground">Ứng dụng công khai, không có secret.</p>
        </div>
    </Section>

    <form @submit.prevent="save">
        <Section title="Thiết lập">
            <div class="grid max-w-xl gap-7">
                <Field v-model="form.name" label="Tên ứng dụng" name="name" autocomplete="off" required maxlength="255" :error="errors.name" />
                <Field v-model="form.home_url" label="Trang chủ" type="url" name="home_url" placeholder="https://app.example.com" hint="Có trang chủ thì ứng dụng hiện trong danh sách của mọi người dùng." :error="errors.home_url" />
                <UrlList v-model="form.redirect_uris" name="redirect_uris" label="Địa chỉ nhận kết quả đăng nhập" hint="Redirect URI. Phải khớp chính xác với địa chỉ ứng dụng gửi lên." placeholder="https://app.example.com/auth/callback" :errors="errors" />
                <UrlList v-model="form.post_logout_redirect_uris" name="post_logout_redirect_uris" label="Địa chỉ quay về sau khi đăng xuất" :hint="`Để trống thì người dùng dừng ở trang đăng nhập ${appName}.`" placeholder="https://app.example.com/" :errors="errors" />
                <Field v-model="form.backchannel_logout_uri" label="Địa chỉ nhận tin đăng xuất" type="url" name="backchannel_logout_uri" placeholder="https://app.example.com/auth/logout" :hint="`Back-channel logout. ${appName} gọi địa chỉ này khi phiên kết thúc để ứng dụng đăng xuất theo.`" :error="errors.backchannel_logout_uri" />
                <Label class="items-start gap-4 font-normal">
                    <Switch v-model="form.skip_consent" class="mt-0.5" />
                    <span class="grid gap-1"><span class="font-medium">Ứng dụng của tổ chức</span><span class="text-muted-foreground">Vào thẳng, không hỏi người dùng có cho phép không.</span></span>
                </Label>
                <Label v-if="!client" class="items-start gap-4 font-normal">
                    <Switch v-model="form.confidential" class="mt-0.5" />
                    <span class="grid gap-1"><span class="font-medium">Có máy chủ giữ được secret</span><span class="text-muted-foreground">Tắt nếu là ứng dụng di động hoặc chỉ chạy trong trình duyệt. Không đổi được sau khi tạo.</span></span>
                </Label>
                <SubmitButton class="justify-self-start" :processing="form.processing">{{ client ? 'Lưu thay đổi' : 'Thêm ứng dụng' }}</SubmitButton>
            </div>
        </Section>
    </form>

    <Section v-if="client" title="Vùng nguy hiểm">
        <div class="flex flex-wrap gap-2">
            <ConfirmButton v-if="client.confidential" title="Đổi secret?" description="Secret cũ ngừng hoạt động ngay. Ứng dụng không đăng nhập được cho tới khi bạn cập nhật secret mới ở đó." action="Đổi secret" danger method="post" :url="`/admin/clients/${client.id}/secret`">Đổi secret</ConfirmButton>
            <ConfirmButton variant="destructive" :title="`Xoá ${client.name}?`" :description="`Không ai đăng nhập được vào ứng dụng này qua ${appName} nữa. Không hoàn tác được.`" action="Xoá ứng dụng" danger method="delete" :url="`/admin/clients/${client.id}`">Xoá ứng dụng</ConfirmButton>
        </div>
    </Section>
</template>
