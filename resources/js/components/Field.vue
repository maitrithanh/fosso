<script setup lang="ts">
import { computed, ref, useId, useTemplateRef, watch } from 'vue';
import IconsaxIcon from '@/components/IconsaxIcon.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ label: string; type?: string; error?: string; hint?: string; labelHidden?: boolean; match?: string }>();
const model = defineModel<string>();
const id = useId();
const visible = ref(false);
const inputType = computed(() => (props.type === 'password' && visible.value ? 'text' : (props.type ?? 'text')));

const field = useTemplateRef<{ $el: HTMLInputElement }>('field');
const problem = ref('');

/** Dùng luật có sẵn của trình duyệt (required, type, minlength, pattern), chỉ thay câu báo lỗi. Máy chủ vẫn kiểm tra lại. */
function check(): string {
    // Trình duyệt vẫn bắn blur khi ô đang được chọn bị gỡ khỏi trang.
    const input = field.value?.$el;
    if (!input) return '';
    const missing = `Hãy nhập ${props.label.toLowerCase().replace(/^nhập /, '')}.`;
    const blank = input.required && !input.value.trim();
    input.setCustomValidity(blank ? missing : props.match !== undefined && input.value !== props.match ? 'Hai mật khẩu chưa khớp.' : '');

    const { valid, typeMismatch, tooShort, patternMismatch } = input.validity;
    if (valid) return '';
    if (blank) return missing;
    if (typeMismatch) return props.type === 'email' ? 'Email chưa đúng, ví dụ: ten@example.com.' : 'Địa chỉ chưa đúng, ví dụ: https://app.example.com.';
    if (tooShort) return `Cần ít nhất ${input.minLength} ký tự.`;
    if (patternMismatch) return 'Mã gồm đúng 6 chữ số.';
    return input.validationMessage;
}

function onInvalid() {
    const input = field.value!.$el;
    problem.value = check();
    if (input.form?.querySelector('input:invalid') === input) input.focus();
}

// Rời ô trống thì chưa báo; đã báo rồi thì cập nhật theo từng phím gõ.
const onBlur = () => (problem.value = model.value ? check() : problem.value);
watch(
    [model, () => props.match],
    () => {
        const message = check();
        if (problem.value) problem.value = message;
    },
    { flush: 'post' },
);

const message = computed(() => problem.value || props.error);
</script>

<template>
    <div class="grid min-w-0 flex-1 gap-2">
        <Label :for="id" :class="labelHidden && 'sr-only'">{{ label }}</Label>
        <div class="relative">
            <Input
                :id="id"
                ref="field"
                v-model="model"
                :type="inputType"
                :aria-invalid="!!message || undefined"
                :aria-describedby="message || hint ? `${id}-note` : undefined"
                class="h-11 bg-card md:text-base"
                :class="type === 'password' && 'pr-11'"
                v-bind="$attrs"
                @blur="onBlur"
                @invalid.prevent="onInvalid"
            />
            <button
                v-if="type === 'password'"
                type="button"
                class="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-md text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
                :aria-label="visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                :aria-controls="id"
                @click="visible = !visible"
            >
                <IconsaxIcon :name="visible ? 'eye-slash' : 'eye'" class="size-5" />
            </button>
        </div>
        <p v-if="message" :id="`${id}-note`" class="text-sm text-destructive" role="alert">{{ message }}</p>
        <p v-else-if="hint" :id="`${id}-note`" class="text-sm text-muted-foreground">{{ hint }}</p>
    </div>
</template>
