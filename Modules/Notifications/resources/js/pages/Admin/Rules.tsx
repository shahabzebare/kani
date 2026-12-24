import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, ButtonLink, DataTable, Icon, PageHeader, Stack, Switch } from '@/ui';

import { channels, type Category, type Channel } from '../../components/types';
import { useNotificationsT } from '../../components/useNotificationsT';

/** As they are stored, from least to most. */
const rules = { disallowed: 'off', permitted_off: 'default_off', permitted_on: 'default_on', forced: 'required' } as const;

type Rule = keyof typeof rules;

interface TypeRules {
    readonly key: string;
    readonly name: string;
    readonly category: Category;
    readonly isOn: boolean;
    /** Without the channels that this type can't use. */
    readonly rules: Partial<Record<Channel, Rule>>;
}

interface RulesProps {
    readonly types: readonly TypeRules[];
    /** Whether each one is set up and works. */
    readonly channels: Readonly<Record<Channel, boolean>>;
    readonly rulesUrl: string;
    readonly typesUrl: string;
    readonly logUrl: string;
}

const ruleKeys = ['disallowed', 'permitted_off', 'permitted_on', 'forced'] as const satisfies readonly Rule[];

export default function Rules({ types, channels: working, rulesUrl, typesUrl, logUrl }: RulesProps): ReactNode {
    const t = useNotificationsT();
    const categories = [...new Set(types.map((type) => type.category))];

    return (
        <Stack>
            <Head title={t('notifications.rules.title')} />
            <PageHeader title={t('notifications.rules.title')} actions={<ButtonLink href={logUrl}>{t('notifications.rules.log')}</ButtonLink>} />
            <p>{t('notifications.rules.intro')}</p>
            {channels.map((channel) => (working[channel] ? null : <Alert key={channel} tone="warning" title={t(`notifications.rules.missing_${channel}`)} />))}
            {categories.map((category) => (
                <DataTable
                    key={category}
                    cards
                    caption={t(`notifications.category.${category}`)}
                    rows={types.filter((type) => type.category === category)}
                    rowKey={(type) => type.key}
                    columns={[
                        { key: 'name', header: t('notifications.settings.what'), cell: (type) => type.name },
                        {
                            key: 'on',
                            header: t('notifications.rules.sent'),
                            cell: (type) => (
                                <Switch
                                    label=""
                                    aria-label={t('notifications.rules.sent_type', { type: type.name })}
                                    checked={type.isOn}
                                    onChange={(event) => {
                                        router.put(typesUrl, { type: type.key, enabled: event.target.checked }, { preserveScroll: true });
                                    }}
                                />
                            ),
                        },
                        ...channels.map((channel) => ({
                            key: channel,
                            header: t(`notifications.channel.${channel}`),
                            cell: (type: TypeRules) => <RuleSelect type={type} channel={channel} url={rulesUrl} />,
                        })),
                    ]}
                />
            ))}
        </Stack>
    );
}

function RuleSelect({ type, channel, url }: { readonly type: TypeRules; readonly channel: Channel; readonly url: string }): ReactNode {
    const t = useNotificationsT();
    const rule = type.rules[channel];

    if (rule === undefined) {
        return t('notifications.rules.not_offered');
    }

    return (
        <span className="k-select-wrap">
            <select
                className="k-select"
                aria-label={t('notifications.settings.switch', { type: type.name, channel: t(`notifications.channel.${channel}`) })}
                value={rule}
                disabled={!type.isOn}
                onChange={(event) => {
                    router.put(url, { type: type.key, channel, rule: event.target.value }, { preserveScroll: true });
                }}
            >
                {/* Nobody can be made to use WhatsApp. */}
                {ruleKeys
                    .filter((key) => channel !== 'whatsapp' || key !== 'forced')
                    .map((key) => (
                        <option key={key} value={key}>
                            {t(`notifications.rules.${rules[key]}`)}
                        </option>
                    ))}
            </select>
            <Icon name="chevron-down" />
        </span>
    );
}
