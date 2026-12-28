<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    Inbox,
    LogOut,
    Menu,
    Package,
    Plus,
    Settings,
    ShieldCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import SectionLink from '@/components/SectionLink.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { LOGO_URL } from '@/lib/brand';
import { about, home, login, logout } from '@/routes';
import { index as adminIndex } from '@/routes/admin';
import { index as interestsIndex } from '@/routes/interests';
import {
    create as itemsCreate,
    index as itemsIndex,
    mine as itemsMine,
} from '@/routes/items';
import { edit as profileEdit } from '@/routes/profile';

const page = usePage();
const name = computed(() => page.props.name);
const user = computed(() => page.props.auth?.user ?? null);
// Requests to answer and messages to read share one badge.
const pending = computed(
    () => page.props.pendingInterests + page.props.unreadMessages,
);
const moderationQueue = computed(() => page.props.moderationQueue);
const pendingLabel = computed(() => {
    const requests = page.props.pendingInterests;
    const messages = page.props.unreadMessages;

    return [
        requests === 1
            ? '1 pedido por responder'
            : requests > 1
              ? `${requests} pedidos por responder`
              : null,
        messages === 1
            ? '1 mensagem por ler'
            : messages > 1
              ? `${messages} mensagens por ler`
              : null,
    ]
        .filter(Boolean)
        .join(' e ');
});
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const menuOpen = ref(false);

const closeMenu = () => {
    menuOpen.value = false;
};

const handleLogout = () => {
    closeMenu();
    router.flushAll();
};
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-ink/10 bg-paper/85 backdrop-blur"
    >
        <div
            class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 sm:px-6"
        >
            <Link
                :href="home()"
                class="flex items-center gap-2 rounded-lg"
                :aria-label="`${name}, página inicial`"
            >
                <img
                    :src="LOGO_URL"
                    alt=""
                    width="41"
                    height="44"
                    class="h-11 w-auto"
                />
                <span
                    class="text-lg font-extrabold tracking-tight text-brand-800"
                    >{{ name }}</span
                >
            </Link>

            <nav
                class="ml-6 hidden items-center gap-1 md:flex"
                aria-label="Principal"
            >
                <Link
                    :href="itemsIndex()"
                    class="nav-link"
                    :class="{
                        'bg-brand-100 text-brand-900':
                            isCurrentOrParentUrl(itemsIndex()),
                    }"
                    :aria-current="
                        isCurrentUrl(itemsIndex()) ? 'page' : undefined
                    "
                    >Doações</Link
                >
                <SectionLink section="como-funciona" class="nav-link"
                    >Como funciona</SectionLink
                >
                <Link
                    :href="about()"
                    class="nav-link"
                    :class="{
                        'bg-brand-100 text-brand-900': isCurrentUrl(about()),
                    }"
                    :aria-current="isCurrentUrl(about()) ? 'page' : undefined"
                    >Sobre</Link
                >
            </nav>

            <div class="ml-auto hidden items-center gap-2 md:flex">
                <Link v-if="!user" :href="login()" class="nav-link"
                    >Entrar</Link
                >

                <DropdownMenu v-else>
                    <DropdownMenuTrigger
                        class="nav-link flex cursor-pointer items-center gap-2"
                        data-test="user-menu"
                    >
                        <span
                            class="flex size-7 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800"
                            aria-hidden="true"
                            >{{ user.name.charAt(0).toUpperCase() }}</span
                        >
                        <span class="max-w-32 truncate">{{
                            user.name.split(' ')[0]
                        }}</span>
                        <span
                            v-if="pending > 0"
                            class="rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                        >
                            <span aria-hidden="true">{{ pending }}</span>
                            <span class="sr-only">{{ pendingLabel }}</span>
                        </span>
                        <ChevronDown class="size-4" aria-hidden="true" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-60">
                        <DropdownMenuLabel class="font-normal">
                            <p class="truncate font-semibold">
                                {{ user.name }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link
                                :href="itemsMine()"
                                class="w-full cursor-pointer"
                            >
                                <Package class="size-4" aria-hidden="true" />
                                As minhas doações
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child>
                            <Link
                                :href="interestsIndex()"
                                class="w-full cursor-pointer"
                            >
                                <Inbox class="size-4" aria-hidden="true" />
                                Pedidos
                                <span
                                    v-if="pending > 0"
                                    class="ml-auto rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                                    >{{ pending }}</span
                                >
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem v-if="user.is_admin" as-child>
                            <Link
                                :href="adminIndex()"
                                class="w-full cursor-pointer"
                            >
                                <ShieldCheck
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                Moderação
                                <span
                                    v-if="moderationQueue"
                                    class="ml-auto rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                                    >{{ moderationQueue }}</span
                                >
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child>
                            <Link
                                :href="profileEdit()"
                                class="w-full cursor-pointer"
                            >
                                <Settings class="size-4" aria-hidden="true" />
                                Definições
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link
                                :href="logout()"
                                as="button"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                                @click="handleLogout"
                            >
                                <LogOut class="size-4" aria-hidden="true" />
                                Sair
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Link :href="itemsCreate()" class="btn btn-primary">
                    <Plus class="size-4" aria-hidden="true" />
                    Doar um item
                </Link>
            </div>

            <Sheet v-model:open="menuOpen">
                <SheetTrigger
                    class="relative ml-auto flex size-11 cursor-pointer items-center justify-center rounded-lg text-ink transition-colors hover:bg-brand-100 md:hidden"
                    :aria-label="
                        pending > 0
                            ? `Abrir menu, ${pendingLabel}`
                            : 'Abrir menu'
                    "
                >
                    <Menu class="size-6" aria-hidden="true" />
                    <span
                        v-if="pending > 0"
                        class="absolute top-1 right-0.5 rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                        aria-hidden="true"
                        >{{ pending }}</span
                    >
                </SheetTrigger>
                <SheetContent side="right" class="w-72 gap-0 bg-white p-0">
                    <SheetHeader class="border-b border-ink/10 p-4 text-left">
                        <SheetTitle class="font-extrabold text-brand-800">{{
                            name
                        }}</SheetTitle>
                        <SheetDescription class="sr-only"
                            >Menu de navegação</SheetDescription
                        >
                    </SheetHeader>
                    <nav class="flex flex-col gap-1 p-3" aria-label="Menu">
                        <Link
                            :href="itemsIndex()"
                            class="nav-link text-base"
                            @click="closeMenu"
                            >Doações</Link
                        >
                        <SectionLink
                            section="como-funciona"
                            class="nav-link text-base"
                            @click="closeMenu"
                            >Como funciona</SectionLink
                        >
                        <Link
                            :href="about()"
                            class="nav-link text-base"
                            @click="closeMenu"
                            >Sobre</Link
                        >

                        <template v-if="user">
                            <hr class="my-2 border-ink/10" />
                            <Link
                                :href="itemsMine()"
                                class="nav-link text-base"
                                @click="closeMenu"
                                >As minhas doações</Link
                            >
                            <Link
                                :href="interestsIndex()"
                                class="nav-link flex items-center text-base"
                                @click="closeMenu"
                            >
                                Pedidos
                                <span
                                    v-if="pending > 0"
                                    class="ml-auto rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                                    >{{ pending }}</span
                                >
                            </Link>
                            <Link
                                v-if="user.is_admin"
                                :href="adminIndex()"
                                class="nav-link flex items-center text-base"
                                @click="closeMenu"
                            >
                                Moderação
                                <span
                                    v-if="moderationQueue"
                                    class="ml-auto rounded-full bg-brand-700 px-1.5 text-xs font-bold text-white"
                                    >{{ moderationQueue }}</span
                                >
                            </Link>
                            <Link
                                :href="profileEdit()"
                                class="nav-link text-base"
                                @click="closeMenu"
                                >Definições</Link
                            >
                            <Link
                                :href="logout()"
                                as="button"
                                class="nav-link cursor-pointer text-left text-base"
                                @click="handleLogout"
                                >Sair</Link
                            >
                        </template>
                        <Link
                            v-else
                            :href="login()"
                            class="nav-link text-base"
                            @click="closeMenu"
                            >Entrar</Link
                        >

                        <Link
                            :href="itemsCreate()"
                            class="btn btn-primary mt-3"
                            @click="closeMenu"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                            Doar um item
                        </Link>
                    </nav>
                </SheetContent>
            </Sheet>
        </div>
    </header>
</template>
