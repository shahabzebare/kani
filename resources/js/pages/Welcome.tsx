import { usePage } from '@inertiajs/react';

export default function Welcome() {
    const { university } = usePage<{ university: { name: string } }>().props;

    return (
        <main>
            <h1>{university.name}</h1>
        </main>
    );
}
