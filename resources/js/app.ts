import { createInertiaApp, page, router } from '@inertiajs/svelte';
import { toast } from 'svelte-sonner';
import AppLayout from '@/layouts/AppLayout.svelte';
import AuthLayout from '@/layouts/AuthLayout.svelte';
import PublicLayout from '@/layouts/public/MainLayout.svelte';
import SettingsLayout from '@/layouts/settings/Layout.svelte';
import { initializeFlashToast } from '@/lib/flash-toast';
import { initializeTheme } from '@/lib/theme.svelte';
import { previewAllows } from '@/lib/workspace-policy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Home' || name === 'Roster/Index' || name === 'Draft':
                return PublicLayout;
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
router.on('before', ({ detail: { visit } }) => {
    if (
        page.props.auth?.viewAs &&
        !previewAllows(visit.method, visit.url.pathname)
    ) {
        toast.warning(
            'Pratinjau hanya baca. Keluar dari View As untuk menyimpan perubahan.',
        );

        return false;
    }
});

initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
