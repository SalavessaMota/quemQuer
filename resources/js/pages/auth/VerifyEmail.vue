<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Confirma o teu email',
        description:
            'Enviámos-te uma ligação de confirmação. Clica nela para poderes doar e pedir itens.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Confirmar email" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-semibold text-brand-700"
        role="status"
    >
        Enviámos uma nova ligação de confirmação para o teu email.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Reenviar email de confirmação
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Sair
        </TextLink>
    </Form>
</template>
