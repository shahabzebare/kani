import { useState, type ReactNode } from 'react';

import {
    Alert,

    Avatar,
    Badge,
    Button,
    Card,
    Checkbox,
    ChoiceGroup,
    ConfirmDialog,
    CourseCardSkeletons,
    EmptyState,
    FileDrop,
    FileRow,
    IconButton,
    Loading,
    Menu,
    Meter,
    PageHeader,
    ProgressBar,
    Radio,
    RadioCard,
    Row,
    Select,
    Stack,
    StatusBadge,
    Steps,
    Switch,
    TextArea,
    TextField,
    Tooltip,
    useToast,
    type AlertTone,
    type Status,
} from '@/ui';

import { useSample } from '../text';
import { Discussion } from './Discussion';

const statuses: readonly Status[] = ['new', 'due_soon', 'overdue', 'submitted', 'late', 'missing', 'graded', 'returned', 'draft', 'closed', 'done'];
const tones: readonly AlertTone[] = ['info', 'success', 'warning', 'danger'];
const megabyte = 1024 ** 2;

function Buttons(): ReactNode {
    const s = useSample();
    const [asking, setAsking] = useState(false);

    return (
        <Card title={s('buttons')}>
            <Stack gap={4}>
                <Row>
                    <Button variant="primary">{s('submitQuiz')}</Button>
                    <Button>{s('save')}</Button>
                    <Button variant="ghost">{s('preview')}</Button>
                    <Button
                        variant="danger"
                        onClick={() => {
                            setAsking(true);
                        }}
                    >
                        {s('remove')}
                    </Button>
                </Row>
                <Row>
                    <Button size="sm">{s('save')}</Button>
                    <Button disabled>{s('save')}</Button>
                    <Button variant="primary" busyLabel={s('saving')}>
                        {s('save')}
                    </Button>
                    <Tooltip text={s('preview')}>{(props) => <IconButton icon="search" label={s('preview')} {...props} />}</Tooltip>
                    <Menu
                        label={s('assignment3')}
                        items={[
                            { key: 'preview', label: s('preview'), icon: 'search', onSelect: () => undefined },
                            {
                                key: 'remove',
                                label: s('remove'),
                                danger: true,
                                separated: true,
                                onSelect: () => {
                                    setAsking(true);
                                },
                            },
                        ]}
                    />
                </Row>
            </Stack>
            <ConfirmDialog
                open={asking}
                destructive
                title={`${s('remove')}: ${s('assignment3')}`}
                confirmLabel={s('remove')}
                onClose={() => {
                    setAsking(false);
                }}
                onConfirm={() => {
                    setAsking(false);
                }}
            />
        </Card>
    );
}

function Forms(): ReactNode {
    const s = useSample();

    return (
        <Card title={s('forms')}>
            <Stack gap={4}>
                <TextField label={s('fullName')} defaultValue={s('avin')} />
                <TextField label={s('email')} type="email" dir="ltr" defaultValue="avin@" error={s('emailError')} />
                <Select
                    label={s('group')}
                    options={[
                        { value: 'a', label: `${s('group')} A` },
                        { value: 'b', label: `${s('group')} B` },
                    ]}
                />
                <TextArea label={s('comment')} rows={3} defaultValue={s('postText')} />
                <ChoiceGroup legend={s('style')}>
                    <RadioCard name="look" value="classic" label={s('classic')} defaultChecked />
                    <RadioCard name="look" value="modern" label={s('modern')} />
                </ChoiceGroup>
                <ChoiceGroup legend={s('theme')}>
                    <Radio name="paper" value="paper" label={s('paper')} defaultChecked />
                    <Radio name="paper" value="night" label={s('night')} />
                </ChoiceGroup>
                <Checkbox label={s('emailMe')} defaultChecked />
                <Switch label={s('emailMe')} defaultChecked />
            </Stack>
        </Card>
    );
}

function Feedback(): ReactNode {
    const s = useSample();
    const toast = useToast();

    return (
        <Card title={s('feedback')}>
            <Stack gap={4}>
                <Row>
                    {statuses.map((status) => (
                        <StatusBadge key={status} status={status} />
                    ))}
                    <Badge tone="accent">3</Badge>
                </Row>
                {tones.map((tone) => (
                    <Alert key={tone} tone={tone} title={tone === 'danger' ? s('failed') : s('sent')}>
                        {s('replyText')}
                    </Alert>
                ))}
                <ProgressBar label={s('databases')} value={0.64} />
                <Meter label={s('grades')} value={0.85} text="17 / 20" />
                <Steps steps={[s('content'), s('grades'), s('preview')]} current={1} />
                <EmptyState title={s('emptyTitle')} actions={<Button>{s('preview')}</Button>}>
                    {s('emptyText')}
                </EmptyState>
                <Loading label={s('loading')}>
                    <CourseCardSkeletons label={s('loading')} count={2} />
                </Loading>
                <Button
                    onClick={() => {
                        toast({ text: s('sent') });
                    }}
                >
                    {s('preview')}
                </Button>
            </Stack>
        </Card>
    );
}

function Files(): ReactNode {
    const s = useSample();
    const [problem, setProblem] = useState<string | null>(null);
    const [files, setFiles] = useState<readonly File[]>([]);

    return (
        <Card title={s('files')}>
            <Stack gap={4}>
                <FileDrop
                    accept=".pdf,.docx"
                    maxBytes={20 * megabyte}
                    rule={s('fileRule')}
                    onFiles={(next) => {
                        setProblem(null);
                        setFiles(next);
                    }}
                    onReject={setProblem}
                />
                {problem === null ? null : <Alert tone="danger" title={problem} />}
                {files.map((file) => (
                    <FileRow
                        key={file.name}
                        name={file.name}
                        bytes={file.size}
                        onRemove={() => {
                            setFiles([]);
                        }}
                    />
                ))}
                <FileRow name="subnetting-report.pdf" bytes={3.4 * megabyte} progress={0.6} />
                <FileRow name="network-diagram.docx" bytes={1.2 * megabyte} error={s('failed')} onRemove={() => undefined} />
            </Stack>
        </Card>
    );
}

export function Components(): ReactNode {
    const s = useSample();

    return (
        <Stack>
            <PageHeader title={s('components')} />
            <Buttons />
            <Feedback />
            <Forms />
            <Files />
            <Card title={s('people')}>
                <Stack gap={4}>
                    <Row>
                        <Avatar name={s('avin')} initials="A" size="sm" />
                        <Avatar name={s('zana')} initials="Z" />
                        <Avatar name={s('rezan')} initials="R" size="lg" teacher />
                    </Row>
                    <Discussion />
                </Stack>
            </Card>
        </Stack>
    );
}
