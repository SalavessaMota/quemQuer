<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import Turnstile from '@/components/Turnstile.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTurnstile } from '@/composables/useTurnstile';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Criar conta',
        description: 'Precisas de uma conta para doar ou pedir um item.',
    },
});

const { token, waiting, reset } = useTurnstile();
</script>

<template>
    <Head title="Criar conta" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
        @finish="reset"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="O teu nome"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="email@exemplo.pt"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Telefone (opcional)</Label>
                <Input
                    id="phone"
                    type="tel"
                    :tabindex="3"
                    autocomplete="tel"
                    name="phone"
                    placeholder="912 345 678"
                    aria-describedby="phone-help"
                />
                <p id="phone-help" class="text-xs text-muted-foreground">
                    Só é partilhado com quem aceitares, ou com quem aceitar um
                    pedido teu.
                </p>
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Palavra-passe</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Palavra-passe"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation"
                    >Confirmar palavra-passe</Label
                >
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="5"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Repete a palavra-passe"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Turnstile
                ref="turnstile"
                v-model="token"
                :error="errors['cf-turnstile-response']"
            />

            <Button
                type="submit"
                size="lg"
                class="w-full"
                :tabindex="6"
                :disabled="processing || waiting"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Criar conta
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Já tens conta?
            <TextLink :href="login()" :tabindex="7">Entrar</TextLink>
        </div>
    </Form>
</template>
