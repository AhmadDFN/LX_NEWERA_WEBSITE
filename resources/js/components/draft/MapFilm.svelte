<script lang="ts">
    import { gsap } from 'gsap';
    import { onMount } from 'svelte';
    import type { orbital } from '@/lib/drop/orbital';
    import { DraftSound } from '@/lib/drop/sound';

    let {
        maps,
        total,
        start,
        quality,
        sound,
        onfinish,
    }: {
        maps: string[];
        total: number;
        start: number;
        quality: 'full' | 'light' | 'flat';
        sound: boolean;
        onfinish: () => void;
    } = $props();

    const first = 8;
    const next = 2.3;
    let root: HTMLDivElement;
    let canvas: HTMLCanvasElement;
    let audio = $state.raw<DraftSound>();
    let elapsed = $state(0);
    let rendered = $state(false);
    let index = $derived(
        Math.min(
            maps.length - 1,
            elapsed < first ? 0 : 1 + Math.floor((elapsed - first) / next),
        ),
    );
    const number = $derived(start + index + 1);
    let name = $derived(maps[index] ?? '');
    let age = $derived(
        elapsed - (index === 0 ? 5.15 : first + (index - 1) * next),
    );
    let mist = $derived(Math.max(0, 1 - Math.abs(elapsed - 4) * 1.6));
    let intel = $derived(elapsed >= 4);
    let phase = $derived(
        intel
            ? 'Classified intel'
            : elapsed < 2.3
              ? 'Orbital recon'
              : 'Target locked',
    );
    const pad = (n: number) => String(n).padStart(2, '0');

    $effect(() => {
        if (audio) {
            audio.on = sound;
        }
    });

    onMount(() => {
        const reduced = matchMedia('(prefers-reduced-motion: reduce)');

        if (reduced.matches || !maps.length) {
            onfinish();

            return;
        }

        const fx = new DraftSound(sound);
        audio = fx;
        fx.wake();
        const seeds = maps.map(
            (label) =>
                Array.from(label).reduce(
                    (a, b) => (a * 31 + b.charCodeAt(0)) % 997,
                    0,
                ) / 53,
        );
        let view: ReturnType<typeof orbital>;
        let done = false;
        const resize = () => view?.resize(root.clientWidth, root.clientHeight);
        const observer = new ResizeObserver(resize);
        observer.observe(root);

        function fallback() {
            rendered = false;
            const previous = view;
            view = undefined;
            previous?.dispose();
        }
        canvas.addEventListener('webglcontextlost', fallback);
        async function load() {
            try {
                const { orbital } = await import('@/lib/drop/orbital');

                if (done) {
                    return;
                }

                view = orbital(canvas, quality === 'light');
                resize();
            } catch {
                fallback();
            }
        }

        if (quality !== 'flat') {
            void load();
        }

        const clock = { seconds: 0 };
        const duration = first + (maps.length - 1) * next;
        let lastFrame = -1;
        function draw() {
            elapsed = clock.seconds;

            if (
                !view ||
                (quality === 'light' && elapsed - lastFrame < 1 / 30)
            ) {
                return;
            }

            lastFrame = elapsed;

            try {
                view.frame(elapsed, seeds[index]);
                rendered = true;
            } catch {
                fallback();
            }
        }
        function finish() {
            if (done) {
                return;
            }

            done = true;
            onfinish();
        }
        reduced.addEventListener('change', finish);
        const context = gsap.context(() => {
            const timeline = gsap.timeline({ onComplete: finish });
            timeline.to(clock, {
                seconds: duration,
                duration,
                ease: 'none',
                onUpdate: draw,
            });
            timeline.call(() => fx.play('ping'), [], 0.12);
            timeline.call(() => fx.play('ready'), [], 2.15);
            timeline.call(() => fx.play('wind', 1.9), [], 2.3);
            timeline.call(() => fx.play('jet'), [], 3.8);

            for (let i = 0; i < maps.length; i++) {
                const reveal = i === 0 ? 5.15 : first + (i - 1) * next;
                timeline.call(() => fx.play('whoosh'), [], reveal - 0.38);
                timeline.call(() => fx.play('thud'), [], reveal);
            }
        }, root);

        return () => {
            done = true;
            context.revert();
            observer.disconnect();
            reduced.removeEventListener('change', finish);
            canvas.removeEventListener('webglcontextlost', fallback);
            fallback();
            fx.close();
        };
    });
</script>

<div bind:this={root} class="film">
    <div
        class="stars"
        aria-hidden="true"
        style:transform={'rotate(' + elapsed * 0.6 + 'deg)'}
    ></div>
    <canvas bind:this={canvas} aria-hidden="true" class:hidden={!rendered}
    ></canvas>
    {#if !rendered}
        {#if intel}
            <div class="wire"></div>
        {:else}
            <div
                class="planet"
                style:scale={1 + Math.max(0, elapsed - 2.3) ** 3}
                style:background-position={elapsed * 32 + 'px center'}
            ></div>
        {/if}
    {/if}
    {#if mist > 0}<div
            class="clouds"
            style:opacity={mist}
            style:scale={Math.max(0.4, elapsed - 2.8)}
        ></div>{/if}
    <svg
        aria-hidden="true"
        viewBox="-160 -160 320 320"
        fill="none"
        stroke="currentColor"
        style:opacity={1 - mist}
    >
        <g transform={'rotate(' + elapsed * 10 + ')'}>
            <circle
                r="143"
                stroke-dasharray="1 5"
                stroke-width="4"
                opacity=".52"
            />
            <circle r="136" stroke-dasharray="35 36.21" opacity=".6" />
            <circle
                r="150"
                stroke-dasharray="63 408"
                stroke-width="2"
                stroke="#ffe495"
            />
        </g>
        {#if !intel}
            <g
                transform={'scale(' +
                    Math.max(0.4, 1.65 - elapsed * 0.53) +
                    ')'}
                stroke="#fff3b9"
                stroke-width="2"
            >
                <path
                    d="M-34 -19v-15h15 M19 -34h15v15 M34 19v15h-15 M-19 34h-15v-15"
                />
                <circle r="4" />
            </g>
            <path d="M-118 0h52 M66 0h52 M0 -118v52 M0 66v52" opacity=".7" />
        {/if}
    </svg>
    <div class="shade"></div>
    <p class="phase">{phase}</p>
    <div class="intel" aria-live="polite">
        {#if age >= 0}
            <span>Peta {pad(number)} / {pad(total)}</span>
            <strong
                style:font-size={'clamp(18px,' +
                    Math.min(12, 133 / Math.max(1, name.length)) +
                    'cqw,12cqh)'}
                style:clip-path={'inset(0 ' +
                    Math.max(0, 100 - age * 375) +
                    '% 0 0)'}>{name}</strong
            >
        {/if}
    </div>
    <div class="telemetry" aria-hidden="true">
        <span>LX &nbsp; // &nbsp; {intel ? 'INT' : 'SAT'}–{pad(number)}</span>
        <i
            ><b
                style:width={(100 * elapsed) /
                    (first + (maps.length - 1) * next) +
                    '%'}
            ></b></i
        >
        <span
            >{intel
                ? 'SIG 100%'
                : Math.round(408 * (1 - (elapsed / 4) ** 2)) + ' KM'}</span
        >
    </div>
</div>

<style>
    .film {
        position: relative;
        isolation: isolate;
        container-type: size;
        display: grid;
        place-items: center;
        width: 100%;
        height: 100%;
        min-height: 0;
        overflow: hidden;
        background: radial-gradient(
            ellipse at 50% 45%,
            #144466 0,
            #071625 48%,
            #02050a 88%
        );
        color: #abfaff;
    }
    .film > * {
        position: absolute;
        pointer-events: none;
    }
    canvas,
    .shade,
    .clouds {
        inset: 0;
        width: 100%;
        height: 100%;
    }
    .stars {
        inset: -20%;
        background:
            radial-gradient(circle, #bdefff 0.65px, transparent 1px) 0 0/83px
                59px,
            radial-gradient(circle, #c6dfff 0.5px, transparent 1px) 15px
                4px/43px 101px;
        opacity: 0.45;
    }
    svg {
        width: 93cqmin;
        filter: drop-shadow(0 0 4px #0be9ff66);
    }
    .planet {
        width: 71cqmin;
        aspect-ratio: 1;
        border-radius: 50%;
        background:
            repeating-radial-gradient(
                ellipse 52% 100%,
                transparent 0 12%,
                #8aefff55 12.2% 12.6%
            ),
            repeating-linear-gradient(#72f1ff44 0 1px, transparent 1px 6%),
            #105170;
        box-shadow:
            inset -14cqmin -9cqmin 18cqmin #020712,
            inset 1cqmin 0 4cqmin #85f3ff,
            0 0 7cqmin #16caff88;
    }
    .wire {
        width: 190%;
        height: 150%;
        transform: perspective(50cqh) rotateX(55deg) rotateZ(-18deg);
        background:
            linear-gradient(90deg, #69f8ff55 1px, transparent 1px),
            linear-gradient(#69f8ff55 1px, transparent 1px);
        background-size: 6cqmin 6cqmin;
    }
    .clouds {
        background:
            radial-gradient(
                ellipse at 64% 36%,
                #fff,
                #cce6ef 21%,
                transparent 56%
            ),
            radial-gradient(
                ellipse at 18% 74%,
                white,
                #b2d7e9 22%,
                transparent 56%
            ),
            #85b5c8;
    }
    .shade {
        background:
            linear-gradient(
                #020810d9,
                transparent 23%,
                transparent 74%,
                #020810f0
            ),
            repeating-linear-gradient(#02070b12 0 1px, transparent 1px 4px);
    }
    .phase,
    .intel span,
    .telemetry {
        font:
            600 clamp(10px, 2.55cqmin, 16px) ui-monospace,
            monospace;
        text-transform: uppercase;
        letter-spacing: 0.17em;
        text-shadow: 0 2px 6px #000;
    }
    .phase {
        top: 8%;
        display: flex;
        align-items: center;
        gap: 1em;
    }
    .phase::before,
    .phase::after {
        content: '';
        width: 6cqmin;
        height: 1px;
        background: currentColor;
    }
    .intel {
        width: 100%;
        text-align: center;
        text-shadow: 0 2px 20px #02070a;
    }
    .intel:not(:empty) {
        background: linear-gradient(
            transparent,
            #03111feb 30% 70%,
            transparent
        );
        padding: 10cqh 3cqw;
    }
    .intel span {
        display: inline-block;
        color: #ffdf88;
        border-inline: 2px solid currentColor;
        padding-inline: 1em;
    }
    strong {
        display: block;
        text-transform: uppercase;
        color: #fff;
        font-weight: 900;
        line-height: 1.1;
        letter-spacing: -0.035em;
        margin-top: 2cqh;
        overflow-wrap: anywhere;
    }
    .telemetry {
        bottom: 7%;
        width: 87%;
        display: flex;
        align-items: center;
        gap: 1em;
        letter-spacing: 0.08em;
    }
    i {
        height: 2px;
        flex: 1;
        background: #67e8f933;
    }
    b {
        display: block;
        height: 100%;
        background: #ffe498;
        box-shadow: 0 0 8px #ffc341;
    }
</style>
