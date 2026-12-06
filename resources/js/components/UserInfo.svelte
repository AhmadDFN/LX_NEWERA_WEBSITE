<script lang="ts">
    import { Avatar, AvatarFallback } from '@/components/ui/avatar';
    import { getInitials } from '@/lib/initials';
    import type { User } from '@/types';

    let {
        user,
    }: {
        user: User;
    } = $props();
</script>

<Avatar class="h-8 w-8 overflow-hidden rounded-lg">
    <AvatarFallback class="rounded-lg text-black dark:text-white">
        {getInitials(user.name)}
    </AvatarFallback>
</Avatar>

<div class="grid flex-1 text-left text-sm leading-tight">
    <span class="truncate font-medium">{user.name}</span>
</div>
