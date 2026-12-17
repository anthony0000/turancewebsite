(() => {
    const modelContext = document.modelContext || navigator.modelContext;
    if (!modelContext || typeof modelContext.registerTool !== 'function') return;

    Promise.resolve(modelContext.registerTool({
        name: 'get_turance_overview',
        description: 'Read Turance Technologies company information, services, process, contact and legal links as concise Markdown.',
        inputSchema: {
            type: 'object',
            properties: {},
            additionalProperties: false,
        },
        annotations: { readOnlyHint: true },
        async execute() {
            const response = await fetch('/home.md', { headers: { Accept: 'text/markdown' } });
            if (!response.ok) throw new Error('Could not load the company overview.');
            return response.text();
        },
    })).catch(() => {
        // The API is experimental; normal site navigation remains available.
    });
})();
