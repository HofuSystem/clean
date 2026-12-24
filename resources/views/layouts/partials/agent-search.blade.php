<meta name="agent:endpoint" content="{{ url('/.well-known/search') }}?q={query}">
<meta name="agent:method" content="GET">
<meta name="agent:instructions" content="Search public Clean Station services and prices in Arabic or English.">
<meta name="agent:documentation" content="{{ url('/catalog.openapi.json') }}">
<script>
(() => {
    const context = document.modelContext || window.toolManager || navigator.modelContext;
    if (!context?.registerTool) return;
    const description = 'Search public Clean Station services and prices in Riyadh. Read only.';
    const tool = {
        name: 'search_clean_station',
        description,
        inputSchema: {
            type: 'object',
            properties: { q: { type: 'string', minLength: 1, maxLength: 120 } },
            required: ['q'],
            additionalProperties: false
        },
        annotations: { readOnlyHint: true },
        async execute({ q }) {
            const params = new URLSearchParams({ q, lang: /[\u0600-\u06ff]/.test(q) ? 'ar' : 'en' });
            const result = await fetch('/.well-known/search?' + params, { credentials: 'omit', redirect: 'error' });
            if (!result.ok) throw new Error('Search unavailable');
            return { content: [{ type: 'text', text: await result.text() }] };
        }
    };
    if (context === window.toolManager) {
        tool.naturalLanguageProperties = { title: 'Clean Station', description };
    }
    try {
        Promise.resolve(context.registerTool(tool)).catch(() => {});
    } catch { /* Experimental API unavailable in this browser. */ }
})();
</script>
