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
    </div>
</template>
