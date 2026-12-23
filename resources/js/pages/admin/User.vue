<script setup lang="ts">
import { appName } from '@/lib/app';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import LogList from '@/components/LogList.vue';
import PageHeader from '@/components/PageHeader.vue';
import Section from '@/components/Section.vue';
import SessionList from '@/components/SessionList.vue';
import UserBadges from '@/components/UserBadges.vue';
import { dateTime } from '@/lib/format';
import type { Log, LoginSession, SharedProps, User } from '@/types';

const props = defineProps<{ user: User; sessions: LoginSession[]; logs: Log[] }>();
const page = usePage<SharedProps>();
const isSelf = computed(() => page.props.auth?.id === props.user.id);
const url = computed(() => `/admin/users/${props.user.id}`);
</script>

<template>
    <PageHeader :title="user.name" :description="user.email">
        <template v-if="!isSelf">
            <ConfirmButton v-if="user.lockedAt" title="Mở khoá tài khoản?" description="Người này sẽ đăng nhập lại được bằng mật khẩu cũ." action="Mở khoá" method="delete" :url="`${url}/lock`">Mở khoá</ConfirmButton>
            <ConfirmButton v-else variant="destructive" title="Khoá tài khoản?" :description="`${user.name} bị đăng xuất khỏi mọi ứng dụng ngay và không đăng nhập lại được cho tới khi bạn mở khoá.`" action="Khoá tài khoản" danger method="post" :url="`${url}/lock`">Khoá tài khoản</ConfirmButton>
        </template>
    </PageHeader>

    <Section title="Thông tin">
        <UserBadges :user="user" class="mb-4 empty:hidden" />
        <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
            <div><dt class="text-sm text-muted-foreground">Mã người dùng (sub)</dt><dd class="tabular-nums">{{ user.id }}</dd></div>
            <div><dt class="text-sm text-muted-foreground">Ngày tạo</dt><dd>{{ dateTime(user.createdAt) }}</dd></div>
            <div><dt class="text-sm text-muted-foreground">Đăng nhập gần nhất</dt><dd>{{ user.lastLoginAt ? dateTime(user.lastLoginAt) : 'Chưa lần nào' }}</dd></div>
            <div v-if="user.lockedAt"><dt class="text-sm text-muted-foreground">Bị khoá lúc</dt><dd>{{ dateTime(user.lockedAt) }}</dd></div>
        </dl>
    </Section>

    <Section title="Thao tác" :description="isSelf ? 'Đây là tài khoản của bạn. Hãy dùng trang Hồ sơ và Bảo mật để tự thay đổi.' : undefined">
        <div v-if="!isSelf" class="flex flex-wrap gap-2">
            <ConfirmButton title="Gửi email đặt lại mật khẩu?" :description="`Liên kết sẽ được gửi tới ${user.email}.`" action="Gửi email" method="post" :url="`${url}/password-reset`">Gửi email đặt lại mật khẩu</ConfirmButton>
            <ConfirmButton v-if="user.twoFactor" title="Đặt lại xác thực 2 bước?" description="Chỉ làm khi bạn chắc chắn người yêu cầu là chủ tài khoản. Họ sẽ đăng nhập chỉ bằng mật khẩu cho tới khi bật lại." action="Đặt lại" danger method="delete" :url="`${url}/two-factor`">Đặt lại xác thực 2 bước</ConfirmButton>
            <ConfirmButton title="Đăng xuất khỏi mọi nơi?" :description="`Người này phải đăng nhập lại ở ${appName} và các ứng dụng.`" action="Đăng xuất" method="post" :url="`${url}/logout`">Đăng xuất khỏi mọi nơi</ConfirmButton>
            <ConfirmButton v-if="user.isAdmin" title="Gỡ quyền quản trị?" description="Người này không vào được trang quản trị nữa." action="Gỡ quyền" danger method="put" :url="`${url}/admin`" :data="{ is_admin: false }">Gỡ quyền quản trị</ConfirmButton>
            <ConfirmButton v-else title="Cấp quyền quản trị?" description="Người này xem và sửa được mọi tài khoản, ứng dụng và nhật ký." action="Cấp quyền" method="put" :url="`${url}/admin`" :data="{ is_admin: true }">Cấp quyền quản trị</ConfirmButton>
        </div>
    </Section>

    <Section title="Phiên đang mở"><SessionList :sessions="sessions" /></Section>
    <Section title="Hoạt động gần đây"><LogList :logs="logs" /></Section>
</template>
