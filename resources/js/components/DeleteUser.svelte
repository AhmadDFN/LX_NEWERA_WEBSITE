<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import Heading from '@/components/Heading.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogClose,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
        DialogTrigger,
    } from '@/components/ui/dialog';
    import { Label } from '@/components/ui/label';
</script>

<div class="space-y-6">
    <Heading
        variant="small"
        title="Hapus akun"
        description="Hapus akun Anda beserta data terkait sesuai kebijakan LX."
    />
    <div
        class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
    >
        <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
            <p class="font-medium">Peringatan</p>
            <p class="text-sm">
                Lanjutkan dengan hati-hati. Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>
        <Dialog>
            <DialogTrigger asChild>
                {#snippet children(props)}
                    <Button
                        variant="destructive"
                        class="min-h-11"
                        data-test="delete-user-button"
                        onclick={props.onClick}
                        aria-expanded={props['aria-expanded']}
                        >Hapus akun</Button
                    >
                {/snippet}
            </DialogTrigger>
            <DialogContent>
                <Form
                    {...ProfileController.destroy.form()}
                    class="space-y-6"
                    options={{ preserveScroll: true }}
                >
                    {#snippet children({ errors, processing })}
                        <div class="space-y-3">
                            <DialogTitle
                                >Yakin ingin menghapus akun Anda?</DialogTitle
                            >
                            <DialogDescription>
                                Penghapusan akun bersifat permanen. Masukkan
                                kata sandi untuk mengonfirmasi. Data yang wajib
                                dipertahankan mengikuti kebijakan LX.
                            </DialogDescription>
                        </div>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only"
                                >Kata sandi</Label
                            >
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder="Kata sandi"
                            />
                            <InputError message={errors.password} />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose asChild>
                                {#snippet children(props)}
                                    <Button
                                        variant="secondary"
                                        class="min-h-11"
                                        onclick={props.onClick}
                                        data-test="cancel-delete-user-button"
                                        >Batal</Button
                                    >
                                {/snippet}
                            </DialogClose>

                            <Button
                                type="submit"
                                class="min-h-11"
                                variant="destructive"
                                disabled={processing}
                                data-test="confirm-delete-user-button"
                            >
                                Hapus akun
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</div>
