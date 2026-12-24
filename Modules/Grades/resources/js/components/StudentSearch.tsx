import { useState, type ReactNode } from 'react';

import { Button, Form, TextField } from '@/ui';

import { useGradesT } from './words';

import './gradebook.css';

export function StudentSearch({ value, onSearch }: { readonly value: string; readonly onSearch: (text: string) => void }): ReactNode {
    const t = useGradesT();
    const [text, setText] = useState(value);

    return (
        <Form
            onSubmit={() => {
                onSearch(text.trim());
            }}
        >
            <div className="k-find">
                <TextField
                    type="search"
                    label={t('grades.find_student')}
                    value={text}
                    onChange={(event) => {
                        setText(event.target.value);
                    }}
                />
                <Button type="submit" icon="search">
                    {t('grades.search')}
                </Button>
            </div>
        </Form>
    );
}
