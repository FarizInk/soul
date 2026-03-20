<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { register as registerRoute } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <AuthBase
        title="Welcome back"
        description="Enter your credentials to access your account"
    >
        <Head title="Login" />

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-green-400/30 bg-green-500/20 p-4 backdrop-blur"
        >
            <p class="text-center text-sm text-green-200">
                {{ status }}
            </p>
        </div>

        <Form
            v-bind="store.form()"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="email">Email address</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-sm"
                        >
                            Forgot password?
                        </TextLink>
                    </div>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        name="email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <Input
                        id="password"
                        type="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        name="password"
                        placeholder="Password"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center gap-2">
                    <Input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        :tabindex="3"
                        class="h-4 w-4"
                    />
                    <Label for="remember" class="text-sm"
                        >Remember me for 30 days</Label
                    >
                </div>

                <Button
                    type="submit"
                    class="mt-2 w-full"
                    :tabindex="4"
                    :disabled="processing"
                >
                    <Spinner v-if="processing" />
                    Sign in
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Don't have an account?
                <TextLink
                    :href="registerRoute()"
                    class="underline underline-offset-4"
                    :tabindex="5"
                >
                    Create account
                </TextLink>
            </div>
        </Form>
    </AuthBase>
</template>
