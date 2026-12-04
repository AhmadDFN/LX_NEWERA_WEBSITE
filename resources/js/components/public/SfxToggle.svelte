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
        if (!enabled || !audio) return;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.value = 720;
        gain.gain.setValueAtTime(0.035, audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + 0.045);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start();
        oscillator.stop(audio.currentTime + 0.05);
    }
    onDestroy(() => { if (audio) void audio.close(); });
</script>
<button type="button" aria-pressed={enabled} class="rounded border border-white/15 px-3 py-2 font-mono text-xs text-slate-200 hover:border-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300" onclick={toggle}>SFX: {enabled ? 'ON' : 'OFF'}</button>
