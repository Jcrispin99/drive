import { readonly, ref } from 'vue';
import drive from '@/routes/drive';
import type { DriveItemRef } from '@/types';

type Phase = 'idle' | 'preparing' | 'done' | 'failed';

const COOKIE = 'drive_download_token';
const GIVE_UP_AFTER_MS = 15 * 60 * 1000;

// One download at a time for the whole app: the server answers through a
// single cookie, so two zips in flight would read each other's signal.
const phase = ref<Phase>('idle');
const label = ref('');
const source = ref<string | null>(null);
let frame: HTMLIFrameElement | null = null;
let poll: number | undefined;
let giveUp: number | undefined;

function readCookie(): string | null {
    const match = document.cookie.match(
        new RegExp(`(?:^|; )${COOKIE}=([^;]*)`),
    );

    return match ? decodeURIComponent(match[1]) : null;
}

function clearCookie(): void {
    document.cookie = `${COOKIE}=; Max-Age=0; path=/`;
}

function finish(next: Phase): void {
    window.clearInterval(poll);
    window.clearTimeout(giveUp);
    phase.value = next;
}

function hiddenFrame(): HTMLIFrameElement {
    if (frame) {
        return frame;
    }

    frame = document.createElement('iframe');
    frame.hidden = true;
    frame.title = 'Descarga';
    document.body.appendChild(frame);

    // A file download never fires "load"; a page does. If the frame shows a
    // page while we wait, the server answered with an error instead of a zip.
    frame.addEventListener('load', () => {
        const shown = frame?.contentWindow?.location.href;

        if (phase.value === 'preparing' && shown !== 'about:blank') {
            finish('failed');
        }
    });

    return frame;
}

/**
 * Asks the server to pack folders and files into one .zip and follows it
 * until the browser starts saving it.
 */
export function useZipDownload() {
    function download(items: DriveItemRef[], what: string, from: string): void {
        if (phase.value === 'preparing' || items.length === 0) {
            return;
        }

        const token =
            Math.random().toString(36).slice(2) + Date.now().toString(36);
        const idsOf = (type: DriveItemRef['type']) =>
            items.filter((item) => item.type === type).map((item) => item.id);

        clearCookie();
        phase.value = 'preparing';
        label.value = what;
        source.value = from;

        hiddenFrame().src = drive.download.url({
            query: { folders: idsOf('folder'), files: idsOf('file'), token },
        });

        poll = window.setInterval(() => {
            if (readCookie() === token) {
                clearCookie();
                finish('done');
            }
        }, 400);
        giveUp = window.setTimeout(() => finish('failed'), GIVE_UP_AFTER_MS);
    }

    function dismiss(): void {
        if (phase.value !== 'preparing') {
            phase.value = 'idle';
            source.value = null;
        }
    }

    return {
        phase: readonly(phase),
        label: readonly(label),
        source: readonly(source),
        download,
        dismiss,
    };
}
