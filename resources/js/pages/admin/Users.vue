<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Search, UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import Field from '@/components/Field.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import SubmitButton from '@/components/SubmitButton.vue';
import UserBadges from '@/components/UserBadges.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { ago } from '@/lib/format';
import type { Page, User } from '@/types';

const props = defineProps<{ users: Page<User>; filters: { search: string | null; status: string | null } }>();
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');
const form = useForm({ name: '', email: '' });

const apply = () => router.get('/admin/users', { ...(search.value && { search: search.value }), ...(status.value !== 'all' && { status: status.value }) }, { preserveState: true, replace: true });
</script>

<template>
    <PageHeader title="Người dùng">
        <Dialog>
            <DialogTrigger as-child><Button><UserPlus />Thêm người dùng</Button></DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Thêm người dùng</DialogTitle>
                    <DialogDescription>Họ sẽ nhận email để tự đặt mật khẩu.</DialogDescription>
                </DialogHeader>
                <form class="grid gap-5" @submit.prevent="form.post('/admin/users')">
                    <Field v-model="form.name" label="Họ tên" name="name" autocomplete="off" required maxlength="255" :error="form.errors.name" />
                    <Field v-model="form.email" label="Email" type="email" name="email" autocomplete="off" required maxlength="255" :error="form.errors.email" />
                    <SubmitButton :processing="form.processing">Thêm và gửi email</SubmitButton>
                </form>
            </DialogContent>
        </Dialog>
    </PageHeader>
    <form class="mb-4 flex flex-wrap gap-2" role="search" @submit.prevent="apply">
        <Input v-model="search" type="search" class="h-10 min-w-0 flex-1 basis-56 bg-card" placeholder="Tên hoặc email" aria-label="Tìm người dùng" />
        <Select v-model="status" @update:model-value="apply">
            <SelectTrigger class="w-full bg-card data-[size=default]:h-10 sm:w-52" aria-label="Lọc theo trạng thái"><SelectValue /></SelectTrigger>
            <SelectContent>
                <SelectItem value="all">Tất cả</SelectItem>
                <SelectItem value="admin">Quản trị viên</SelectItem>
                <SelectItem value="locked">Đang bị khoá</SelectItem>
                <SelectItem value="unverified">Chưa xác minh email</SelectItem>
                <SelectItem value="no2fa">Chưa bật 2 bước</SelectItem>
            </SelectContent>
        </Select>
        <Button type="submit" variant="outline" class="h-10"><Search />Tìm</Button>
    </form>
    <p v-if="!users.data.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">Không có ai khớp. Hãy thử từ khoá khác hoặc bỏ bộ lọc.</p>
    <div v-else class="overflow-hidden rounded-lg border bg-card">
        <Table>
            <TableHeader>
                <TableRow><TableHead class="pl-4">Người dùng</TableHead><TableHead>Trạng thái</TableHead><TableHead class="hidden pr-4 text-right sm:table-cell">Đăng nhập gần nhất</TableHead></TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="user in users.data" :key="user.id" class="relative">
                    <TableCell class="pl-4">
                        <!-- Vùng bấm phủ cả dòng. -->
                        <Link :href="`/admin/users/${user.id}`" class="font-medium outline-none after:absolute after:inset-0 focus-visible:underline">{{ user.name }}</Link>
                        <p class="text-muted-foreground">{{ user.email }}</p>
                    </TableCell>
                    <TableCell><UserBadges :user="user" /></TableCell>
                    <TableCell class="hidden pr-4 text-right sm:table-cell text-muted-foreground">{{ user.lastLoginAt ? ago(user.lastLoginAt) : 'chưa lần nào' }}</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>
    <Pager :page="users" />
</template>
