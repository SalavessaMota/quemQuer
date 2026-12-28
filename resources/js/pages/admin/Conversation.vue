<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { index } from '@/routes/admin';
import type { AccountSummary } from '@/types';

defineProps<{
    report: {
        id: number;
        reason: string;
        details: string | null;
        reporter: AccountSummary;
    };
    title: string;
    donor: AccountSummary;
    requester: AccountSummary;
    messages: {
        id: number;
        author: string;
        donor: boolean;
        body: string | null;
        flagged: boolean;
        time: string;
    }[];
}>();
</script>

<template>
    <Head title="Conversa denunciada" />

    <div class="mx-auto max-w-3xl px-4 pt-6 pb-20 sm:px-6 lg:pt-10">
        <Link
            :href="index()"
            class="inline-flex items-center gap-1.5 rounded-lg py-1 text-sm font-bold text-brand-700 hover:text-brand-900"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            Moderação
        </Link>

        <h1 class="mt-3 text-3xl font-extrabold tracking-tight">
            Conversa denunciada
        </h1>
        <p class="mt-1 text-ink/65">
            Sobre a doação «{{ title }}». Esta consulta ficou registada.
        </p>

        <dl
            class="mt-6 grid gap-x-6 gap-y-3 rounded-2xl border border-ink/10 bg-white p-4 text-sm sm:grid-cols-2 sm:p-5"
        >
            <div>
                <dt class="font-bold">Doador</dt>
                <dd class="text-ink/75">
                    {{ donor.name }} ({{ donor.email }})
                </dd>
            </div>
            <div>
                <dt class="font-bold">Quem pediu</dt>
                <dd class="text-ink/75">
                    {{ requester.name }} ({{ requester.email }})
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-bold">
                    Denúncia de {{ report.reporter.name }}:
                    {{ report.reason }}
                </dt>
                <dd
                    v-if="report.details"
                    class="mt-1 whitespace-pre-line text-ink/75"
                >
                    {{ report.details }}
                </dd>
            </div>
        </dl>

        <ol
            v-if="messages.length"
            class="mt-4 space-y-2.5 rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
            data-test="reported-messages"
        >
            <li
                v-for="message in messages"
                :key="message.id"
                class="rounded-xl p-3 text-sm"
                :class="message.flagged ? 'bg-amber-50' : 'bg-paper'"
            >
                <p class="font-bold">
                    {{ message.author }}
                    <span class="font-normal text-ink/65"
                        >· {{ message.donor ? 'doador' : 'quem pediu' }} ·
                        {{ message.time }}</span
                    >
                    <span
                        v-if="message.flagged"
                        class="ml-1 rounded-full bg-amber-200 px-2 py-0.5 text-xs font-bold text-amber-900"
                        >fala de pagamentos ou códigos</span
                    >
                </p>
                <p class="mt-1 break-words whitespace-pre-line text-ink/85">
                    {{ message.body }}
                </p>
            </li>
        </ol>
        <p
            v-else
            class="mt-4 rounded-2xl border border-dashed border-ink/20 bg-white p-6 text-ink/70"
        >
            Esta conversa não tem mensagens.
        </p>
    </div>
</template>
