<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import Turnstile from '@/components/Turnstile.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTurnstile } from '@/composables/useTurnstile';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Entrar',
        description: 'Entra com o teu email e a tua palavra-passe.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const { token, waiting, reset } = useTurnstile();
</script>

<template>
    <Head title="Entrar" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-semibold text-brand-700"
        role="status"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
        @finish="reset"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="email@exemplo.pt"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Palavra-passe</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        Esqueceste-te?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Palavra-passe"
                />
                <InputError :message="errors.password" />
            </div>

            <Label for="remember" class="flex items-center gap-3">
                <Checkbox id="remember" name="remember" :tabindex="3" />
                <span>Manter sessão iniciada</span>
            </Label>

            <Turnstile
                ref="turnstile"
                v-model="token"
                :error="errors['cf-turnstile-response']"
            />

            <Button
                type="submit"
                size="lg"
                class="w-full"
                :tabindex="4"
                :disabled="processing || waiting"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Entrar
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Ainda não tens conta?
            <TextLink :href="register()" :tabindex="5">Criar conta</TextLink>
        </div>
    </Form>
</template>
