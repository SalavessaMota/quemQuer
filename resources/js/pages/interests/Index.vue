<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BlockDialog from '@/components/BlockDialog.vue';
import ConversationLink from '@/components/ConversationLink.vue';
import HandoverRating from '@/components/HandoverRating.vue';
import ReportDialog from '@/components/ReportDialog.vue';
import ReputationLine from '@/components/ReputationLine.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { destroy, update } from '@/routes/interests';
import { index as itemsIndex, show } from '@/routes/items';
import type { Option, ReceivedInterest, SentInterest } from '@/types';

defineProps<{
    received: ReceivedInterest[];
    sent: SentInterest[];
    reportReasons: Option[];
    ratingOutcomes: Option[];
}>();

const responding = ref<number | null>(null);

const respond = (id: number, status: 'aceite' | 'recusado') => {
    router.patch(
        update(id).url,
        { status },
        {
            preserveScroll: true,
            onStart: () => (responding.value = id),
            onFinish: () => (responding.value = null),
        },
    );
};

const cancel = (id: number) => {
    router.delete(destroy(id).url, {
        preserveScroll: true,
        onStart: () => (responding.value = id),
        onFinish: () => (responding.value = null),
    });
};
</script>

<template>
    <Head title="Pedidos" />

    <div class="mx-auto max-w-4xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            Pedidos
        </h1>
        <p class="mt-1 text-ink/65">
            Quando um pedido é aceite, combinam a entrega numa conversa aqui no
            site.
        </p>

        <section class="mt-10" aria-labelledby="received-heading">
            <h2 id="received-heading" class="text-xl font-extrabold">
                Recebidos nas minhas doações
            </h2>

            <ul v-if="received.length" class="stagger mt-4 space-y-3">
                <li
                    v-for="interest in received"
                    :key="interest.id"
                    class="rise rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
                >
                    <div class="flex flex-wrap items-start gap-4">
                        <img
                            v-if="interest.item.photo"
                            :src="interest.item.photo"
                            alt=""
                            width="64"
                            height="64"
                            loading="lazy"
                            class="size-16 shrink-0 rounded-xl object-cover"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <strong class="font-bold">{{
                                    interest.requester
                                }}</strong>
                                <span class="text-ink/65">quer</span>
                                <Link
                                    :href="show(interest.item.id!)"
                                    class="rounded font-bold text-brand-800 hover:underline"
                                    >{{ interest.item.title }}</Link
                                >
                                <StatusBadge :status="interest.status" />
                            </p>
                            <p
                                class="mt-0.5 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink/65"
                            >
                                <span>{{ interest.created }}</span>
                                <ReputationLine
                                    :reputation="interest.reputation"
                                />
                            </p>
                            <p
                                v-if="interest.message"
                                class="mt-3 rounded-xl bg-paper p-3 text-sm whitespace-pre-line text-ink/80"
                            >
                                {{ interest.message }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="interest.status.value === 'pendente'"
                        class="mt-4 flex flex-wrap gap-2"
                    >
                        <button
                            type="button"
                            class="btn btn-primary"
                            :disabled="responding === interest.id"
                            @click="respond(interest.id, 'aceite')"
                        >
                            Aceitar pedido
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline"
                            :disabled="responding === interest.id"
                            @click="respond(interest.id, 'recusado')"
                        >
                            Recusar
                        </button>
                    </div>

                    <ConversationLink
                        v-if="interest.conversation"
                        :interest-id="interest.id"
                        :conversation="interest.conversation"
                        class="mt-4"
                    />

                    <HandoverRating
                        v-if="interest.status.value === 'aceite'"
                        :interest-id="interest.id"
                        :outcomes="ratingOutcomes"
                        :current="interest.my_rating"
                        class="mt-4"
                    />

                    <div
                        class="mt-4 flex flex-wrap items-center justify-end gap-x-5 gap-y-2"
                    >
                        <span
                            v-if="interest.blocked"
                            class="text-sm font-semibold text-ink/70"
                            >Pessoa bloqueada</span
                        >
                        <BlockDialog v-else :id="interest.party_id" />
                        <!-- Also when the conversation no longer opens (a block, a removal): the report is how a moderator gets to read it. -->
                        <ReportDialog
                            v-if="interest.status.value === 'aceite'"
                            type="conversation"
                            :id="interest.id"
                            :reasons="reportReasons"
                            label="Denunciar conversa"
                        />
                        <ReportDialog
                            type="user"
                            :id="interest.party_id"
                            :reasons="reportReasons"
                            label="Denunciar esta pessoa"
                        />
                    </div>
                </li>
            </ul>
            <p
                v-else
                class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
            >
                Ainda não recebeste pedidos.
            </p>
        </section>

        <section class="mt-12" aria-labelledby="sent-heading">
            <h2 id="sent-heading" class="text-xl font-extrabold">
                Enviados por mim
            </h2>

            <ul v-if="sent.length" class="stagger mt-4 space-y-3">
                <li
                    v-for="interest in sent"
                    :key="interest.id"
                    class="rise rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
                >
                    <div class="flex flex-wrap items-start gap-4">
                        <img
                            v-if="interest.item.photo"
                            :src="interest.item.photo"
                            alt=""
                            width="64"
                            height="64"
                            loading="lazy"
                            class="size-16 shrink-0 rounded-xl object-cover"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <Link
                                    v-if="interest.item.id !== null"
                                    :href="show(interest.item.id)"
                                    class="rounded font-bold text-brand-800 hover:underline"
                                    >{{ interest.item.title }}</Link
                                >
                                <span v-else class="font-bold text-ink/70">{{
                                    interest.item.title
                                }}</span>
                                <StatusBadge :status="interest.status" />
                            </p>
                            <p class="mt-0.5 text-sm text-ink/65">
                                <template v-if="interest.donor"
                                    >Doado por {{ interest.donor }} ·
                                </template>
                                pedido {{ interest.created }}
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="interest.status.value === 'pendente'"
                        type="button"
                        class="btn btn-outline mt-4"
                        :disabled="responding === interest.id"
                        @click="cancel(interest.id)"
                    >
                        Cancelar pedido
                    </button>

                    <ConversationLink
                        v-if="interest.conversation"
                        :interest-id="interest.id"
                        :conversation="interest.conversation"
                        class="mt-4"
                    />

                    <HandoverRating
                        v-if="interest.status.value === 'aceite'"
                        :interest-id="interest.id"
                        :outcomes="ratingOutcomes"
                        :current="interest.my_rating"
                        class="mt-4"
                    />

                    <div
                        class="mt-4 flex flex-wrap items-center justify-end gap-x-5 gap-y-2"
                    >
                        <span
                            v-if="interest.blocked"
                            class="text-sm font-semibold text-ink/70"
                            >Pessoa bloqueada</span
                        >
                        <BlockDialog v-else :id="interest.party_id" />
                        <!-- Also when the conversation no longer opens (a block, a removal): the report is how a moderator gets to read it. -->
                        <ReportDialog
                            v-if="interest.status.value === 'aceite'"
                            type="conversation"
                            :id="interest.id"
                            :reasons="reportReasons"
                            label="Denunciar conversa"
                        />
                        <ReportDialog
                            type="user"
                            :id="interest.party_id"
                            :reasons="reportReasons"
                            label="Denunciar o doador"
                        />
                    </div>
                </li>
            </ul>
            <div
                v-else
                class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
            >
                <p>Ainda não pediste nenhuma doação.</p>
                <Link :href="itemsIndex()" class="btn btn-outline mt-4"
                    >Ver doações disponíveis</Link
                >
            </div>
        </section>
    </div>
</template>
