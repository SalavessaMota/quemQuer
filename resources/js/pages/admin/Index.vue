<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { approve, remove } from '@/routes/admin/items';
import { conversation, resolve } from '@/routes/admin/reports';
import { reinstate, suspend } from '@/routes/admin/users';
import { show } from '@/routes/items';
import type { AccountSummary, OpenReport, PendingItem } from '@/types';

defineProps<{
    pending: PendingItem[];
    reports: OpenReport[];
    suspended: (AccountSummary & { reason: string | null })[];
}>();

const busy = ref(false);

const send = (url: string, data: Record<string, string> = {}) =>
    router.patch(url, data, {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });

// Removing a donation and suspending an account both need a written reason.
const reasonDialog = reactive({
    open: false,
    title: '',
    description: '',
    url: '',
    reason: '',
    error: '',
});

const askReason = (title: string, description: string, url: string) => {
    Object.assign(reasonDialog, {
        open: true,
        title,
        description,
        url,
        reason: '',
        error: '',
    });
};

const confirmReason = () => {
    router.patch(
        reasonDialog.url,
        { reason: reasonDialog.reason },
        {
            preserveScroll: true,
            onStart: () => (busy.value = true),
            onFinish: () => (busy.value = false),
            onSuccess: () => (reasonDialog.open = false),
            onError: (errors) => (reasonDialog.error = errors.reason ?? ''),
        },
    );
};

const removeItem = (id: number, title: string) =>
    askReason(
        'Remover doação',
        `O doador de «${title}» vai ver este motivo nas suas doações.`,
        remove(id).url,
    );

const suspendAccount = (account: AccountSummary) =>
    askReason(
        'Suspender conta',
        `${account.name} deixa de poder usar a plataforma e as suas doações ficam ocultas. Vê este motivo quando entrar.`,
        suspend(account.id).url,
    );
</script>

<template>
    <Head title="Moderação" />

    <div class="mx-auto max-w-5xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            Moderação
        </h1>
        <p class="mt-1 text-ink/65">
            Doações à espera de revisão, denúncias abertas e contas suspensas.
        </p>

        <section class="mt-10" aria-labelledby="pending-heading">
            <h2 id="pending-heading" class="text-xl font-extrabold">
                Doações em revisão ({{ pending.length }})
            </h2>

            <ul v-if="pending.length" class="mt-4 space-y-3">
                <li
                    v-for="item in pending"
                    :key="item.id"
                    class="rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
                >
                    <div class="flex flex-wrap items-start gap-4">
                        <img
                            v-if="item.photo"
                            :src="item.photo"
                            alt=""
                            width="96"
                            height="96"
                            loading="lazy"
                            class="size-24 shrink-0 rounded-xl object-cover"
                        />
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="show(item.id)"
                                class="rounded font-bold text-brand-800 hover:underline"
                                >{{ item.title }}</Link
                            >
                            <p class="mt-0.5 text-sm text-ink/65">
                                {{ item.donor.name }} ({{ item.donor.email }}) ·
                                {{ item.created }}
                            </p>
                            <p
                                v-if="item.note"
                                class="mt-2 inline-block rounded-lg bg-amber-100 px-2.5 py-1 text-sm font-semibold text-amber-900"
                            >
                                {{ item.note }}
                            </p>
                            <p
                                v-if="item.previous_removal"
                                class="mt-2 text-sm text-ink/80"
                            >
                                <strong class="font-bold"
                                    >Removida antes:</strong
                                >
                                {{ item.previous_removal }}
                            </p>
                            <p
                                class="mt-2 text-sm whitespace-pre-line text-ink/80"
                            >
                                {{ item.description }}
                            </p>
                            <p
                                v-if="item.locality"
                                class="mt-1 text-sm text-ink/65"
                            >
                                Localidade: {{ item.locality }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn btn-primary"
                            :disabled="busy"
                            @click="
                                send(approve(item.id).url, {
                                    version: item.version,
                                })
                            "
                        >
                            Aprovar
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline"
                            :disabled="busy"
                            @click="removeItem(item.id, item.title)"
                        >
                            Remover
                        </button>
                        <button
                            v-if="!item.donor.is_admin && !item.donor.suspended"
                            type="button"
                            class="btn btn-outline"
                            :disabled="busy"
                            @click="suspendAccount(item.donor)"
                        >
                            Suspender conta
                        </button>
                    </div>
                </li>
            </ul>
            <p
                v-else
                class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
            >
                Não há doações à espera de revisão.
            </p>
        </section>

        <section class="mt-12" aria-labelledby="reports-heading">
            <h2 id="reports-heading" class="text-xl font-extrabold">
                Denúncias abertas ({{ reports.length }})
            </h2>

            <ul v-if="reports.length" class="mt-4 space-y-3">
                <li
                    v-for="report in reports"
                    :key="report.id"
                    class="rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
                >
                    <p class="font-bold">{{ report.reason }}</p>
                    <p class="mt-0.5 text-sm text-ink/65">
                        Por {{ report.reporter.name }} ({{
                            report.reporter.email
                        }}) · {{ report.created }}
                    </p>
                    <p
                        v-if="report.details"
                        class="mt-3 rounded-xl bg-paper p-3 text-sm whitespace-pre-line text-ink/80"
                    >
                        {{ report.details }}
                    </p>

                    <p v-if="report.item" class="mt-3 text-sm">
                        Doação:
                        <Link
                            :href="show(report.item.id)"
                            class="rounded font-bold text-brand-800 hover:underline"
                            >{{ report.item.title }}</Link
                        >
                        de {{ report.item.donor.name }} ({{
                            report.item.donor.email
                        }})
                    </p>
                    <p v-else-if="report.user" class="mt-3 text-sm">
                        Conta:
                        <strong class="font-bold">{{
                            report.user.name
                        }}</strong>
                        ({{ report.user.email }})
                    </p>
                    <p v-else-if="report.conversation" class="mt-3 text-sm">
                        Conversa sobre «{{ report.conversation.title }}»
                        <template v-if="report.conversation.user">
                            com
                            <strong class="font-bold">{{
                                report.conversation.user.name
                            }}</strong>
                            ({{ report.conversation.user.email }})
                        </template>
                        <template v-else>
                            (a doação ou uma das contas foi apagada; a conversa
                            ficou guardada)
                        </template>
                    </p>
                    <p v-else class="mt-3 text-sm text-ink/65">
                        O que foi denunciado já não existe.
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            v-if="report.item"
                            type="button"
                            class="btn btn-primary"
                            :disabled="busy"
                            @click="
                                removeItem(report.item.id, report.item.title)
                            "
                        >
                            Remover doação
                        </button>
                        <button
                            v-if="
                                report.item &&
                                !report.item.donor.is_admin &&
                                !report.item.donor.suspended
                            "
                            type="button"
                            class="btn btn-outline"
                            :disabled="busy"
                            @click="suspendAccount(report.item.donor)"
                        >
                            Suspender conta
                        </button>
                        <Link
                            v-if="report.conversation"
                            :href="conversation(report.id)"
                            class="btn btn-primary"
                            data-test="view-conversation"
                            >Ler a conversa</Link
                        >
                        <button
                            v-if="
                                report.conversation?.user &&
                                !report.conversation.user.is_admin &&
                                !report.conversation.user.suspended
                            "
                            type="button"
                            class="btn btn-outline"
                            :disabled="busy"
                            @click="suspendAccount(report.conversation!.user!)"
                        >
                            Suspender conta
                        </button>
                        <button
                            v-if="
                                report.user &&
                                !report.user.is_admin &&
                                !report.user.suspended
                            "
                            type="button"
                            class="btn btn-primary"
                            :disabled="busy"
                            @click="suspendAccount(report.user)"
                        >
                            Suspender conta
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline"
                            :disabled="busy"
                            @click="
                                send(resolve(report.id).url, {
                                    status: 'rejeitada',
                                })
                            "
                        >
                            Rejeitar denúncia
                        </button>
                    </div>
                </li>
            </ul>
            <p
                v-else
                class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
            >
                Não há denúncias abertas.
            </p>
        </section>

        <section class="mt-12" aria-labelledby="suspended-heading">
            <h2 id="suspended-heading" class="text-xl font-extrabold">
                Contas suspensas ({{ suspended.length }})
            </h2>

            <ul v-if="suspended.length" class="mt-4 space-y-3">
                <li
                    v-for="account in suspended"
                    :key="account.id"
                    class="flex flex-wrap items-center gap-4 rounded-2xl border border-ink/10 bg-white p-4"
                >
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">
                            {{ account.name }} ({{ account.email }})
                        </p>
                        <p v-if="account.reason" class="text-sm text-ink/70">
                            {{ account.reason }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline"
                        :disabled="busy"
                        @click="send(reinstate(account.id).url)"
                    >
                        Reativar
                    </button>
                </li>
            </ul>
            <p
                v-else
                class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
            >
                Não há contas suspensas.
            </p>
        </section>

        <Dialog v-model:open="reasonDialog.open">
            <DialogContent>
                <form class="space-y-5" @submit.prevent="confirmReason">
                    <DialogHeader>
                        <DialogTitle>{{ reasonDialog.title }}</DialogTitle>
                        <DialogDescription>{{
                            reasonDialog.description
                        }}</DialogDescription>
                    </DialogHeader>
                    <div>
                        <label for="moderation-reason" class="field-label"
                            >Motivo</label
                        >
                        <textarea
                            id="moderation-reason"
                            v-model="reasonDialog.reason"
                            rows="3"
                            maxlength="500"
                            required
                            class="field mt-1.5"
                        ></textarea>
                        <InputError
                            :message="reasonDialog.error"
                            class="mt-1.5"
                        />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            @click="reasonDialog.open = false"
                            >Cancelar</Button
                        >
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="
                                busy || reasonDialog.reason.trim() === ''
                            "
                            data-test="confirm-moderation-button"
                        >
                            Confirmar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
