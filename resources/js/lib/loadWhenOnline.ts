/** For parts that load late: without a connection it waits for one, where a plain import would break the page. */
export async function loadWhenOnline<Module>(load: () => Promise<Module>): Promise<Module> {
    try {
        return await load();
    } catch (error) {
        if (navigator.onLine) {
            throw error;
        }

        await new Promise<void>((resolve) => {
            addEventListener(
                'online',
                () => {
                    resolve();
                },
                { once: true },
            );
        });

        return loadWhenOnline(load);
    }
}
