export const discordPublicationEnabled = false;

export function previewAllows(method: string, path: string): boolean {
    return (
        method === 'get' ||
        (method === 'delete' && path === '/view-as') ||
        (method === 'post' && path === '/logout')
    );
}
