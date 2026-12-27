<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Ban } from '@lucide/vue';
import { ref } from 'vue';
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
import { store } from '@/routes/blocks';

const props = defineProps<{
    id: number;
}>();

const open = ref(false);
const sending = ref(false);

const block = () => {
    router.post(
        store(props.id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => (sending.value = true),
            onFinish: () => (sending.value = false),
            onSuccess: () => (open.value = false),
        },
    );
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded text-sm font-semibold text-ink/70 underline underline-offset-4 hover:text-ink"
                data-test="block-button"
            >
                <Ban class="size-4" aria-hidden="true" />
                Bloquear
            </button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Bloquear esta pessoa?</DialogTitle>
                <DialogDescription>
                    Deixam de ver as doações um do outro e de poder fazer
                    pedidos entre si. Os pedidos que ainda estão à espera de
                    resposta são recusados. Podes desfazer o bloqueio no teu
                    perfil.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button type="button" variant="secondary" @click="open = false"
                    >Cancelar</Button
                >
                <Button
                    type="button"
                    :disabled="sending"
                    data-test="confirm-block-button"
                    @click="block"
                >
                    <Spinner v-if="sending" />
                    Bloquear
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
