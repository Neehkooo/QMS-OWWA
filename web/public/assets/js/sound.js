// assets/js/sound.js - Audio Chime & Web Speech TTS Announcement
class QueueAudio {
    constructor() {
        this.audioCtx = null;
        this.synth = window.speechSynthesis || null;
        this.isAudioEnabled = false;
    }

    // AudioContext requires a user gesture once in modern browsers
    enableAudio() {
        try {
            if (!this.audioCtx) {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                this.audioCtx = new AudioContext();
            }
            if (this.audioCtx.state === 'suspended') {
                this.audioCtx.resume();
            }
            this.isAudioEnabled = true;
            return true;
        } catch (e) {
            console.warn('AudioContext init error:', e);
            return false;
        }
    }

    // Synthesize airport/station chime (Ding-Dong: D5 -> A5)
    playChime() {
        if (!this.audioCtx) {
            this.enableAudio();
        }
        if (!this.audioCtx) return;

        try {
            const ctx = this.audioCtx;
            const now = ctx.currentTime;

            // Tone 1: 587.33 Hz (D5)
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, now);
            gain1.gain.setValueAtTime(0, now);
            gain1.gain.linearRampToValueAtTime(0.3, now + 0.05);
            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 0.6);

            // Tone 2: 880 Hz (A5)
            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(880, now + 0.35);
            gain2.gain.setValueAtTime(0, now + 0.35);
            gain2.gain.linearRampToValueAtTime(0.4, now + 0.4);
            gain2.gain.exponentialRampToValueAtTime(0.001, now + 1.2);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now + 0.35);
            osc2.stop(now + 1.3);

        } catch (err) {
            console.error('Error playing chime:', err);
        }
    }

    // Announce ticket using browser's built-in Text-To-Speech
    speak(ticketNum, firstName, counterId, isPriority = false, priorityType = '') {
        if (!this.synth) return;

        // Cancel previous speech if still talking
        this.synth.cancel();

        // Delay speech slightly to let the chime play first
        setTimeout(() => {
            const counterDestination = (Number(counterId) === 3) ? 'Cash Counter' : `Counter ${counterId}`;
            const prefix = isPriority ? 'Priority ticket number' : 'Ticket number';
            const text = `${prefix} ${ticketNum}. ${firstName}. Please proceed to ${counterDestination}.`;
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 0.95; // slightly slower for clarity
            utterance.pitch = 1.05;
            utterance.volume = 1.0;

            // Try to find an English / clear voice
            const voices = this.synth.getVoices();
            const preferredVoice = voices.find(v => (v.lang.startsWith('en') || v.lang.includes('PH')) && !v.name.includes('Google') === false) 
                                || voices.find(v => v.lang.startsWith('en'));
            if (preferredVoice) {
                utterance.voice = preferredVoice;
            }

            this.synth.speak(utterance);
        }, 1100);
    }

    // Play chime + speak
    announce(ticketNum, firstName, counterId, isPriority = false, priorityType = '') {
        this.playChime();
        this.speak(ticketNum, firstName, counterId, isPriority, priorityType);
    }
}

window.queueAudio = new QueueAudio();
