<style>
    input[type="date"][aria-label="Tanggal Upload"] {
        position: relative;
    }

    input[type="date"][aria-label="Tanggal Upload"]::-webkit-calendar-picker-indicator {
        position: absolute;
        top: 50%;
        right: 12px;
        margin: 0;
        transform: translateY(-50%);
    }
</style>

<script nonce="{{ app('csp.nonce') }}">
    document.querySelectorAll('input[type="date"]').forEach((dateFilter) => {
        const form = dateFilter.closest('form');
        if (!form || form.method.toLowerCase() !== 'get') return;

        const placeholder = dateFilter.parentElement.querySelector('[data-date-placeholder]');
        const updatePlaceholder = () => {
            if (!placeholder) return;

            const showDateText = dateFilter.value !== '' || document.activeElement === dateFilter;
            dateFilter.classList.toggle('text-transparent', !showDateText);
            dateFilter.classList.toggle('text-gray-700', showDateText);
            placeholder.classList.toggle('hidden', showDateText);
        };

        dateFilter.addEventListener('focus', updatePlaceholder);
        dateFilter.addEventListener('blur', updatePlaceholder);
        dateFilter.addEventListener('input', updatePlaceholder);
        dateFilter.addEventListener('change', updatePlaceholder);
        updatePlaceholder();

        dateFilter.addEventListener('click', () => {
            dateFilter.focus();
            updatePlaceholder();

            if (typeof dateFilter.showPicker === 'function') dateFilter.showPicker();
        });
    });
</script>
