import { useState, type ReactNode } from 'react';

import { Button, Form, Row, TextField } from '@/ui';

import { useCourseT } from './words';

import './list.css';

interface SearchFormProps {
    readonly label: string;
    readonly value: string;
    readonly onSearch: (text: string) => void;
    /** Other filters, on the same line where there is room. */
    readonly children?: ReactNode;
}

export function SearchForm({ label, value, onSearch, children }: SearchFormProps): ReactNode {
    const t = useCourseT();
    const [text, setText] = useState(value);

    return (
        <Form
            onSubmit={() => {
                onSearch(text.trim());
            }}
        >
            <div className="k-filters">
                <div className="k-filters__search">
                    <TextField
                        type="search"
                        label={label}
                        value={text}
                        onChange={(event) => {
                            setText(event.target.value);
                        }}
                    />
                    <Button type="submit" icon="search">
                        {t('courses.search')}
                    </Button>
                </div>
                {children === undefined ? null : <Row>{children}</Row>}
            </div>
        </Form>
    );
}
