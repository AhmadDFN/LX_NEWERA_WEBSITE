/** Every sound of the draft. Synthesized here, so there is no file to load. */
export type Cue =
    | 'tick'
    | 'ping'
    | 'shuffle'
    | 'flick'
    | 'lock'
    | 'whoosh'
    | 'engine'
    | 'ramp'
    | 'ready'
    | 'go'
    | 'wind'
    | 'jet'
    | 'thud'
    | 'party';

type Tone = {
    type?: OscillatorType;
    from: number;
    to?: number;
    at?: number;
    seconds: number;
    gain: number;
    attack?: number;
};
type Noise = Omit<Tone, 'type'> & { filter?: BiquadFilterType; q?: number };

/** Two clicks closer together than this sound like one buzz. */
const TICK_GAP = 0.03;
const VOLUME = 1.5;

export class DraftSound {
    #audio: AudioContext | null = null;
    #master: GainNode | null = null;
    /** The sounds of one film, so a skipped film can go silent at once. */
    #bus: GainNode | null = null;
    #hiss: AudioBuffer | null = null;
    #ticked = -1;
    #waking = false;
    #on: boolean;

    constructor(on: boolean) {
        this.#on = on;
    }

    /** Browsers only allow sound that starts from a press. */
    wake() {
        if (!this.#on) {
            return;
        }

        try {
            this.#audio ??= this.#build();
            this.#waking = true;
            void this.#audio
                .resume()
                .catch(() => {})
                .then(() => (this.#waking = false));
        } catch {
            // No Web Audio here: the draft goes on in silence.
            this.#on = false;
        }
    }

    set on(on: boolean) {
        this.#on = on;
        this.#master?.gain.setTargetAtTime(
            on ? VOLUME : 0,
            this.#audio!.currentTime,
            0.02,
        );
        this.wake();
    }

    /** Fades out what is playing; later sounds are not affected. */
    stop() {
        if (!this.#audio || !this.#bus) {
            return;
        }

        const old = this.#bus;
        old.gain.setTargetAtTime(0, this.#audio.currentTime, 0.03);
        setTimeout(() => old.disconnect(), 400);
        this.#bus = this.#audio.createGain();
        this.#bus.connect(this.#master!);
    }

    close() {
        void this.#audio?.close();
        this.#audio = null;
        this.#on = false;
    }

    /** `seconds` is for the sounds that last as long as a scene. */
    play(cue: Cue, seconds = 1) {
        // A context that sleeps would play everything at once when it wakes.
        if (
            !this.#on ||
            !this.#audio ||
            (this.#audio.state !== 'running' && !this.#waking)
        ) {
            return;
        }

        CUES[cue](this, seconds);
    }

    tick() {
        const now = this.#audio!.currentTime;

        if (now - this.#ticked < TICK_GAP) {
            return;
        }

        this.#ticked = now;
        this.tone({
            type: 'triangle',
            from: 1900,
            to: 900,
            seconds: 0.035,
            gain: 0.8,
        });
        this.noise({ from: 3200, seconds: 0.02, gain: 0.7, q: 1.5 });
    }

    tone({
        type = 'sine',
        from,
        to = from,
        at = 0,
        seconds,
        gain,
        attack = 0.004,
    }: Tone) {
        const source = this.#audio!.createOscillator();
        const start = this.#audio!.currentTime + at;
        source.type = type;
        source.frequency.setValueAtTime(from, start);
        source.frequency.exponentialRampToValueAtTime(to, start + seconds);
        this.#shape(source, source, start, seconds, gain, attack);
    }

    noise({
        filter = 'bandpass',
        q = 0.8,
        from,
        to = from,
        at = 0,
        seconds,
        gain,
        attack = 0.004,
    }: Noise) {
        const source = this.#audio!.createBufferSource();
        const shape = this.#audio!.createBiquadFilter();
        const start = this.#audio!.currentTime + at;
        source.buffer = this.#hiss;
        source.loop = true;
        shape.type = filter;
        shape.Q.value = q;
        shape.frequency.setValueAtTime(from, start);
        shape.frequency.exponentialRampToValueAtTime(to, start + seconds);
        source.connect(shape);
        this.#shape(source, shape, start, seconds, gain, attack);
    }

    #shape(
        source: AudioScheduledSourceNode,
        from: AudioNode,
        start: number,
        seconds: number,
        gain: number,
        attack: number,
    ) {
        const level = this.#audio!.createGain();
        level.gain.setValueAtTime(0.0001, start);
        level.gain.exponentialRampToValueAtTime(gain, start + attack);
        level.gain.exponentialRampToValueAtTime(0.0001, start + seconds);
        from.connect(level).connect(this.#bus!);
        source.start(start);
        source.stop(start + seconds + 0.02);
    }

    #build() {
        const audio = new AudioContext();
        const rate = audio.sampleRate;
        this.#hiss = audio.createBuffer(1, rate * 2, rate);
        const hiss = this.#hiss.getChannelData(0);

        for (let i = 0; i < hiss.length; i++) {
            hiss[i] = Math.random() * 2 - 1;
        }

        // A short tail of fading noise is enough for a sense of space.
        const tail = audio.createBuffer(2, rate * 1.4, rate);

        for (const channel of [0, 1]) {
            const data = tail.getChannelData(channel);

            for (let i = 0; i < data.length; i++) {
                data[i] =
                    (Math.random() * 2 - 1) * (1 - i / data.length) ** 3.2;
            }
        }

        const space = audio.createConvolver();
        space.buffer = tail;
        const wet = audio.createGain();
        wet.gain.value = 0.22;
        // Ten landings at once must not distort.
        const limit = audio.createDynamicsCompressor();
        limit.threshold.value = -14;
        limit.ratio.value = 12;
        limit.attack.value = 0.002;
        this.#master = audio.createGain();
        this.#master.gain.value = VOLUME;
        this.#bus = audio.createGain();
        this.#bus.connect(this.#master);
        this.#master.connect(limit);
        this.#master.connect(space).connect(wet).connect(limit);
        limit.connect(audio.destination);

        return audio;
    }
}

/** Bright major chord, one octave above middle C. */
const CHORD = [523.25, 659.25, 783.99, 1046.5];

const CUES: Record<Cue, (sound: DraftSound, seconds: number) => void> = {
    tick: (sound) => sound.tick(),
    ping(sound) {
        sound.tone({ from: 1180, to: 1120, seconds: 0.9, gain: 0.2 });
        sound.tone({
            from: 1180,
            to: 1120,
            at: 0.24,
            seconds: 0.7,
            gain: 0.06,
        });
        sound.tone({
            from: 90,
            to: 60,
            seconds: 0.4,
            gain: 0.25,
            attack: 0.02,
        });
    },
    shuffle(sound, seconds) {
        for (let i = 0; i < 14; i++) {
            sound.noise({
                from: 2400 + (i % 4) * 500,
                at: (i / 14) * seconds,
                seconds: 0.05,
                gain: 0.5 + (i % 3) * 0.15,
                q: 1.2,
            });
        }
    },
    flick(sound) {
        sound.noise({
            from: 1400,
            to: 5200,
            seconds: 0.09,
            gain: 0.84,
            q: 1.4,
            attack: 0.02,
        });
        sound.tone({
            type: 'triangle',
            from: 320,
            to: 180,
            at: 0.05,
            seconds: 0.06,
            gain: 0.42,
        });
    },
    lock(sound) {
        CHORD.forEach((from, index) => {
            sound.tone({
                type: 'triangle',
                from,
                at: index * 0.055,
                seconds: 0.85,
                gain: 0.17,
            });
            sound.tone({
                from: from * 2,
                at: index * 0.055,
                seconds: 0.5,
                gain: 0.05,
            });
        });
        sound.tone({ from: 220, to: 50, seconds: 0.45, gain: 0.5 });
        sound.noise({
            filter: 'highpass',
            from: 5000,
            seconds: 0.5,
            gain: 0.07,
        });
    },
    whoosh(sound) {
        sound.noise({
            from: 300,
            to: 2600,
            seconds: 0.5,
            gain: 0.54,
            attack: 0.25,
        });
    },
    engine(sound, seconds) {
        // Louder as the plane comes near, lower once it has passed.
        const near = seconds * 0.35;
        sound.noise({
            filter: 'lowpass',
            from: 520,
            to: 190,
            seconds,
            gain: 0.5,
            attack: near,
        });
        sound.tone({
            type: 'sawtooth',
            from: 92,
            to: 58,
            seconds,
            gain: 0.12,
            attack: near,
        });
        sound.tone({
            type: 'sawtooth',
            from: 139,
            to: 88,
            seconds,
            gain: 0.06,
            attack: near,
        });
    },
    ramp(sound) {
        sound.tone({
            type: 'sawtooth',
            from: 130,
            to: 210,
            seconds: 0.3,
            gain: 0.05,
            attack: 0.05,
        });
        sound.noise({ from: 420, at: 0.26, seconds: 0.2, gain: 0.5, q: 3 });
        sound.tone({ from: 110, to: 55, at: 0.26, seconds: 0.3, gain: 0.4 });
        sound.noise({ from: 620, at: 0.46, seconds: 0.1, gain: 0.2, q: 3 });
    },
    ready(sound) {
        sound.tone({ type: 'square', from: 620, seconds: 0.1, gain: 0.21 });
    },
    go(sound) {
        sound.tone({ type: 'square', from: 930, seconds: 0.1, gain: 0.14 });
        sound.tone({
            type: 'square',
            from: 1240,
            at: 0.1,
            seconds: 0.2,
            gain: 0.14,
        });
    },
    wind(sound, seconds) {
        sound.noise({
            from: 380,
            to: 1700,
            seconds,
            gain: 0.6,
            attack: seconds * 0.7,
            q: 0.6,
        });
        sound.tone({
            type: 'sawtooth',
            from: 620,
            to: 190,
            seconds,
            gain: 0.03,
            attack: 0.15,
        });
    },
    jet(sound) {
        sound.noise({
            filter: 'lowpass',
            from: 2200,
            to: 420,
            seconds: 0.5,
            gain: 0.81,
            attack: 0.05,
        });
    },
    thud(sound) {
        sound.tone({ from: 230, to: 45, seconds: 0.5, gain: 0.75 });
        sound.noise({
            filter: 'lowpass',
            from: 1500,
            to: 160,
            seconds: 0.35,
            gain: 0.45,
        });
        sound.tone({ type: 'triangle', from: 880, seconds: 0.35, gain: 0.07 });
    },
    party(sound) {
        // Three short notes, then the whole chord.
        [0, 0.14, 0.28].forEach((at, index) =>
            sound.tone({
                type: 'triangle',
                from: CHORD[index],
                at,
                seconds: 0.22,
                gain: 0.22,
            }),
        );
        CHORD.forEach((from) => {
            sound.tone({
                type: 'triangle',
                from,
                at: 0.44,
                seconds: 1.7,
                gain: 0.15,
            });
            sound.tone({
                type: 'sawtooth',
                from: from / 2,
                at: 0.44,
                seconds: 1.1,
                gain: 0.03,
            });
        });

        for (const at of [0.1, 0.35, 0.8]) {
            sound.tone({ from: 260, to: 60, at, seconds: 0.18, gain: 0.45 });
            sound.noise({
                filter: 'highpass',
                from: 2500,
                at,
                seconds: 0.7,
                gain: 0.09,
            });
        }
    },
};
