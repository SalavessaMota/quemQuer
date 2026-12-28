<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MessageCircle } from '@lucide/vue';
import { show } from '@/routes/conversations';
import type { ConversationSummary } from '@/types';

defineProps<{
    interestId: number;
    conversation: ConversationSummary;
}>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <Link
            :href="show(interestId)"
            class="btn btn-primary"
            data-test="open-conversation"
        >
            <MessageCircle class="size-4" aria-hidden="true" />
            Abrir conversa
            <span
                v-if="conversation.unread > 0"
                class="rounded-full bg-white px-1.5 text-xs font-extrabold text-brand-800"
            >
                <span aria-hidden="true">{{ conversation.unread }}</span>
                <span class="sr-only">{{ conversation.unread }} por ler</span>
            </span>
        </Link>
        <p
            v-if="conversation.last"
            class="min-w-0 basis-full truncate text-sm text-ink/65 sm:flex-1 sm:basis-0"
        >
            {{ conversation.last }}
        </p>
    </div>
</template>
