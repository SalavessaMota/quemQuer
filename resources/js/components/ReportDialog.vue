<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Flag } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/reports';
import type { Option } from '@/types';

const props = defineProps<{
    type: 'item' | 'user' | 'conversation';
    id: number;
    reasons: Option[];
    label: string;
}>();

const open = ref(false);

const form = useForm({
    type: props.type,
    id: props.id,
    reason: '',
    details: '',
});

const submit = () => {
    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset('reason', 'details');
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded text-sm font-semibold text-ink/70 underline underline-offset-4 hover:text-ink"
                data-test="report-button"
            >
                <Flag class="size-4" aria-hidden="true" />
                {{ label }}
            </button>
        </DialogTrigger>
        <DialogContent>
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ label }}</DialogTitle>
                    <DialogDescription>
                        A denúncia é vista pela nossa equipa. A outra pessoa não
                        fica a saber quem a fez.
                    </DialogDescription>
                </DialogHeader>

                <fieldset>
                    <legend class="field-label">Motivo</legend>
                    <div class="mt-2 space-y-1">
                        <label
                            v-for="option in reasons"
                            :key="option.value"
                            class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-[15px] hover:bg-brand-50"
                        >
                            <input
                                v-model="form.reason"
                                type="radio"
                                name="reason"
                                :value="option.value"
                                class="size-4 accent-brand-700"
                            />
                            {{ option.label }}
                        </label>
                    </div>
                    <InputError :message="form.errors.reason" class="mt-1.5" />
                </fieldset>

                <div>
                    <label
                        :for="`report-details-${type}-${id}`"
                        class="field-label"
                        >Detalhes (opcional)</label
                    >
                    <textarea
                        :id="`report-details-${type}-${id}`"
                        v-model="form.details"
                        rows="3"
                        maxlength="500"
                        class="field mt-1.5"
                        placeholder="O que aconteceu?"
                    ></textarea>
                    <InputError :message="form.errors.details" class="mt-1.5" />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="open = false"
                        >Cancelar</Button
                    >
                    <Button
                        type="submit"
                        :disabled="form.processing || form.reason === ''"
                        data-test="send-report-button"
                    >
                        <Spinner v-if="form.processing" />
                        Enviar denúncia
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
