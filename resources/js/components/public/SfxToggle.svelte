<script lang="ts">
    import { onDestroy } from 'svelte';
    let enabled = $state(false);
    let audio: AudioContext | null = null;

    function toggle() {
        enabled = !enabled;

        if (enabled) {
            audio ??= new AudioContext();
            void audio.resume().then(playTick);
        } else if (audio) {
            void audio.suspend();
        }
    }

    export function playTick() {
        if (!enabled || !audio) {
            return;
        }

        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.value = 720;
        gain.gain.setValueAtTime(0.035, audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(
            0.001,
            audio.currentTime + 0.045,
        );
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start();
        oscillator.stop(audio.currentTime + 0.05);
    }
    onDestroy(() => {
        if (audio) {
            void audio.close();
        }
    });
</script>

<button
    type="button"
    aria-label="Efek suara"
    aria-pressed={enabled}
    title={enabled ? 'SFX: ON' : 'SFX: OFF'}
    class="grid size-8 place-items-center rounded-lg lg:size-11 motion-safe:active:scale-[0.97] border border-white/10 bg-white/[0.03] text-cyan-200 hover:border-cyan-300/40 focus-visible:outline-2 focus-visible:outline-cyan-300"
    onclick={toggle}
>
    {#if enabled}
        <span aria-hidden="true" class="equalizer flex h-5 items-center gap-0.5"
            ><i></i><i></i><i></i></span
        >
    {:else}
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            class="size-5"
            fill="none"
            stroke="currentColor"
            stroke-width="1.5"
            stroke-linejoin="round"
            stroke-linecap="round"
            ><path d="M3 9h4l5-4v14l-5-4H3zM16 9l5 6m0-6-5 6" /></svg
        >
    {/if}
</button>

<style>
    i {
        width: 3px;
        height: 75%;
        background: currentColor;
    }
    i:nth-child(2) {
        height: 100%;
    }
    i:nth-child(3) {
        height: 55%;
    }
    @media (prefers-reduced-motion: no-preference) {
        i {
            animation: level 0.7s ease-out-out infinite alternate;
        }
        i:nth-child(2) {
            animation-delay: -0.45s;
        }
        i:nth-child(3) {
            animation-delay: -0.2s;
        }
    }
    @keyframes level {
        to {
            transform: scaleY(0.38);
        }
    }
</style>
