import { ref } from 'vue';

let context: AudioContext | null = null;

/** The real state of the browser audio: it starts blocked until the user clicks. */
export const isSoundOn = ref(false);

/** Creates the audio once. Some browsers already allow it without a click. */
export function prepareSound(): AudioContext {
    if (context === null) {
        const created = new AudioContext();
        const sync = () => (isSoundOn.value = created.state === 'running');
        created.addEventListener('statechange', sync);
        context = created;
        sync();
    }

    return context;
}

export async function toggleSound(): Promise<void> {
    const audio = prepareSound();

    if (audio.state === 'running') {
        await audio.suspend();

        return;
    }

    await audio.resume();
    playAlert();
}

/** Two short beeps. Does nothing while the sound is off, or they would all play together later. */
export function playAlert(): void {
    if (context?.state !== 'running') {
        return;
    }

    for (const [delay, frequency] of [
        [0, 880],
        [0.25, 1175],
    ]) {
        const start = context.currentTime + delay;
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0.4, start);
        gain.gain.exponentialRampToValueAtTime(0.001, start + 0.2);
        oscillator.connect(gain).connect(context.destination);
        oscillator.start(start);
        oscillator.stop(start + 0.2);
    }
}
