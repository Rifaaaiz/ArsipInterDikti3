{{-- Replaces inline onclick handlers (blocked by the CSP): elements with data-action call the
     matching global function, optionally with data-action-arg as its argument. --}}
<script nonce="{{ app('csp.nonce') }}">
    (() => {
        if (window.__simarsipUiActions) return;
        window.__simarsipUiActions = true;
        const allowed = ['toggleMenuArsip', 'toggleModal'];
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-action]');
            if (!trigger || !allowed.includes(trigger.dataset.action)) return;
            const handler = window[trigger.dataset.action];
            if (typeof handler !== 'function') return;
            if (trigger.dataset.actionArg !== undefined) {
                handler(trigger.dataset.actionArg);
            } else {
                handler();
            }
        });
    })();
</script>
