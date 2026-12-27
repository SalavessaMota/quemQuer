<script setup lang="ts">
import { Mail, Phone } from '@lucide/vue';
import type { Contact } from '@/types';

defineProps<{
    contact: Contact;
}>();
</script>

<template>
    <div class="rounded-xl bg-brand-50 p-4">
        <p class="font-bold">{{ contact.name }}</p>
        <ul class="mt-2 space-y-1.5 text-sm">
            <li>
                <a
                    :href="`mailto:${contact.email}`"
                    class="inline-flex items-center gap-2 font-semibold text-brand-800 underline underline-offset-4 hover:text-brand-900"
                >
                    <Mail class="size-4 shrink-0" aria-hidden="true" />
                    <span class="break-all">{{ contact.email }}</span>
                </a>
            </li>
            <li v-if="contact.phone">
                <a
                    :href="`tel:${contact.phone.replace(/\s/g, '')}`"
                    class="inline-flex items-center gap-2 font-semibold text-brand-800 underline underline-offset-4 hover:text-brand-900"
                >
                    <Phone class="size-4 shrink-0" aria-hidden="true" />
                    {{ contact.phone }}
                </a>
            </li>
        </ul>
        <p
            class="mt-3 border-t border-brand-200 pt-3 text-sm text-ink/75"
            data-test="safety-tips"
        >
            Combinem a entrega num sítio público e, se puderes, vai acompanhado.
            Uma doação é sempre gratuita: nunca pagues portes, reservas ou
            sinais, nem partilhes códigos que recebas por SMS.
        </p>
    </div>
</template>
