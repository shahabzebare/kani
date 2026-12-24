import type { SharedProps } from './shell/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
        flashDataType: { toast?: string; temporaryPassword?: string; whatsApp?: { text: string; url: string } };
    }
}
