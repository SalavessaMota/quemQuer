<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Inbox, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { index as interestsIndex } from '@/routes/interests';
import { create, destroy, edit, show, status } from '@/routes/items';
import type { Item, Option } from '@/types';

defineProps<{
    items: Item[];
    statuses: Option[];
}>();

const toDelete = ref<Item | null>(null);
const deleting = ref(false);

const changeStatus = (item: Item, event: Event) => {
    const select = event.target as HTMLSelectElement;

    router.patch(
        status(item.id).url,
        { status: select.value },
        {
            preserveScroll: true,
            // Put the select back if the server refuses the change.
            onError: () => (select.value = item.status.value),
        },
    );
};

const confirmDelete = () => {
    if (!toDelete.value) {
        return;
    }

    router.delete(destroy(toDelete.value.id).url, {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            toDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="As minhas doações" />

    <div class="mx-auto max-w-4xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                    As minhas doações
                </h1>
                <p class="mt-1 text-ink/65">
                    Edita, muda o estado ou apaga o que publicaste.
                </p>
            </div>
            <Link :href="create()" class="btn btn-primary">
                <Plus class="size-4" aria-hidden="true" />
                Doar um item
            </Link>
        </div>

        <ul v-if="items.length" class="stagger mt-8 space-y-3">
            <li
                v-for="item in items"
                :key="item.id"
                class="rise flex flex-col gap-4 rounded-2xl border border-ink/10 bg-white p-4 sm:flex-row sm:items-center"
            >
                <div class="flex min-w-0 flex-1 items-center gap-4">
                    <div
                        class="size-20 shrink-0 overflow-hidden rounded-xl bg-sand"
                    >
                        <img
                            v-if="item.photos?.length"
                            :src="item.photos[0].url"
                            alt=""
                            width="80"
                            height="80"
                            loading="lazy"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-brand-600"
                        >
                            <CategoryIcon
                                :category="item.category.value"
                                class="size-8"
                            />
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h2 class="truncate font-bold">
                            <Link
                                :href="show(item.id)"
                                class="rounded hover:underline"
                                >{{ item.title }}</Link
                            >
                        </h2>
                        <p class="mt-0.5 text-sm text-ink/65">
                            {{ item.category.label }} ·
                            {{ item.district.label }} · {{ item.published }}
                        </p>
                        <p
                            v-if="item.review.value !== 'aprovado'"
                            class="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-ink/80"
                        >
                            <StatusBadge :status="item.review" />
                            <span v-if="item.review.value === 'em-revisao'"
                                >Fica visível depois de revista pela nossa
                                equipa.</span
                            >
                            <span v-else-if="item.removal_reason"
                                >Motivo: {{ item.removal_reason }}</span
                            >
                        </p>
                        <Link
                            v-if="item.pending_interests"
                            :href="interestsIndex()"
                            class="mt-1.5 inline-flex items-center gap-1.5 rounded text-sm font-bold text-brand-700 hover:text-brand-900"
                        >
                            <Inbox class="size-4" aria-hidden="true" />
                            {{ item.pending_interests }}
                            {{
                                item.pending_interests === 1
                                    ? 'pedido por responder'
                                    : 'pedidos por responder'
                            }}
                        </Link>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <label
                        v-if="item.review.value !== 'removido'"
                        class="flex-1 sm:flex-none"
                    >
                        <span class="sr-only">Estado de {{ item.title }}</span>
                        <select
                            class="field cursor-pointer py-2 text-sm font-semibold sm:w-36"
                            :value="item.status.value"
                            @change="changeStatus(item, $event)"
                        >
                            <option
                                v-for="option in statuses"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>
                    <Link
                        :href="edit(item.id)"
                        class="flex size-10 items-center justify-center rounded-full border border-ink/15 text-ink/80 transition-colors hover:border-brand-400 hover:bg-brand-50"
                        :aria-label="`Editar ${item.title}`"
                    >
                        <Pencil class="size-4" aria-hidden="true" />
                    </Link>
                    <button
                        type="button"
                        class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-ink/15 text-ink/80 transition-colors hover:border-destructive hover:text-destructive"
                        :aria-label="`Apagar ${item.title}`"
                        @click="toDelete = item"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </li>
        </ul>

        <div
            v-else
            class="mt-8 rounded-2xl border border-dashed border-ink/20 bg-white p-10 text-center"
        >
            <p class="font-semibold">Ainda não publicaste nenhuma doação.</p>
            <p class="mt-1 text-ink/65">
                O que está parado em casa pode fazer falta a alguém.
            </p>
            <Link :href="create()" class="btn btn-primary mt-5">
                <Plus class="size-4" aria-hidden="true" />
                Doar um item
            </Link>
        </div>

        <Dialog
            :open="toDelete !== null"
            @update:open="(open) => !open && (toDelete = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Apagar esta doação?</DialogTitle>
                    <DialogDescription>
                        «{{ toDelete?.title }}» e as suas fotos vão ser
                        apagadas, bem como os pedidos recebidos. Não é possível
                        desfazer.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button variant="secondary" @click="toDelete = null"
                        >Cancelar</Button
                    >
                    <Button
                        variant="destructive"
                        :disabled="deleting"
                        data-test="confirm-delete-item-button"
                        @click="confirmDelete"
                    >
                        <Spinner v-if="deleting" />
                        Apagar doação
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
