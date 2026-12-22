import { useState, type ReactNode } from 'react';

import { FocusBar } from '@/shell';
import { Button, ButtonLink, Card, ConfirmDialog, QuestionMap, QuizQuestion, QuizTimer, Row, SaveStatus, Stack, useToast } from '@/ui';

import { useSample } from '../text';

const count = 10;

export function Quiz(): ReactNode {
    const s = useSample();
    const toast = useToast();
    const [current, setCurrent] = useState(4);
    const [answers, setAnswers] = useState<Readonly<Record<number, readonly string[]>>>({ 1: ['1'], 2: ['2'], 3: ['3'] });
    const [flags, setFlags] = useState<ReadonlySet<number>>(new Set([2]));
    const [asking, setAsking] = useState(false);

    const flag = (flagged: boolean): void => {
        const next = new Set(flags);

        if (flagged) {
            next.add(current);
        } else {
            next.delete(current);
        }

        setFlags(next);
    };

    return (
        <Stack>
            <FocusBar
                title={s('quiz4')}
                end={
                    <>
                        <QuizTimer deadline={1_126_000} serverNow={0} onExpire={() => undefined} />
                        <ButtonLink href="/course" variant="ghost" size="sm">
                            {s('leave')}
                        </ButtonLink>
                    </>
                }
            />
            <QuizQuestion
                key={current}
                number={current}
                total={count}
                points={2}
                stem={s('question')}
                options={[
                    { value: '1', label: s('firstForm') },
                    { value: '2', label: s('secondForm') },
                    { value: '3', label: s('thirdForm') },
                    { value: '4', label: s('noForm') },
                ]}
                value={answers[current] ?? []}
                onChange={(value) => {
                    setAnswers({ ...answers, [current]: value });
                }}
                flagged={flags.has(current)}
                onFlag={flag}
                footer={
                    <>
                        <SaveStatus text={s('saved')} />
                        <Row>
                            <Button
                                disabled={current === 1}
                                onClick={() => {
                                    setCurrent(current - 1);
                                }}
                            >
                                {s('previous')}
                            </Button>
                            <Button
                                variant="primary"
                                onClick={() => {
                                    if (current === count) {
                                        setAsking(true);
                                    } else {
                                        setCurrent(current + 1);
                                    }
                                }}
                            >
                                {current === count ? s('submitQuiz') : s('next')}
                            </Button>
                        </Row>
                    </>
                }
            />
            <Card title={s('quiz4')}>
                <Stack gap={4}>
                    <QuestionMap
                        current={current}
                        questions={Array.from({ length: count }, (_, index) => ({ answered: (answers[index + 1]?.length ?? 0) > 0, flagged: flags.has(index + 1) }))}
                        onSelect={setCurrent}
                    />
                    <Button
                        onClick={() => {
                            setAsking(true);
                        }}
                    >
                        {s('submitQuiz')}
                    </Button>
                </Stack>
            </Card>
            <ConfirmDialog
                open={asking}
                title={s('submitTitle')}
                description={s('submitText')}
                confirmLabel={s('submitQuiz')}
                onClose={() => {
                    setAsking(false);
                }}
                onConfirm={() => {
                    setAsking(false);
                    toast({ text: s('submitDone') });
                }}
            />
        </Stack>
    );
}
