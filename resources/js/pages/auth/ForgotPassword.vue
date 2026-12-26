<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import Turnstile from '@/components/Turnstile.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTurnstile } from '@/composables/useTurnstile';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Recuperar palavra-passe',
        description:
            'Indica o teu email e enviamos-te uma ligação para definires uma nova.',
    },
});

defineProps<{
    status?: string;
}>();

const { token, waiting, reset } = useTurnstile();
</script>

<template>
    <Head title="Recuperar palavra-passe" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-semibold text-brand-700"
        role="status"
    >
        {{ status }}
    </div>

    <div class="space-y-6">
        <Form
            v-bind="email.form()"
            v-slot="{ errors, processing }"
            class="grid gap-5"
            @finish="reset"
        >
            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    v-focus
                    placeholder="email@exemplo.pt"
                />
                <InputError :message="errors.email" />
            </div>

            <Turnstile
                ref="turnstile"
                v-model="token"
                :error="errors['cf-turnstile-response']"
            />

            <Button
                size="lg"
                class="w-full"
                :disabled="processing || waiting"
                data-test="email-password-reset-link-button"
            >
                <Spinner v-if="processing" />
                Enviar ligação
            </Button>
        </Form>

        <div class="text-center text-sm text-muted-foreground">
            Ou volta a
            <TextLink :href="login()">entrar</TextLink>
        </div>
    </div>
</template>
