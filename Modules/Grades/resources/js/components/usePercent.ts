import { useFormat } from '@/i18n';

/** "86.4%", with the decimals of the gradebook. A dash when there is nothing to count yet. */
export function usePercent(decimals = 2): (percent: string | null | undefined) => string {
    const { number } = useFormat();

    return (percent) => (percent === null || percent === undefined ? '–' : `${number(Number(percent), decimals)}%`);
}
