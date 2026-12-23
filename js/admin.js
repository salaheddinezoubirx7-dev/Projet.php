document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Confirmer ?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-table-search]').forEach((input) => {
        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            const table = document.getElementById(input.dataset.tableSearch);
            table?.querySelectorAll('tbody tr').forEach((row) => {
                row.hidden = query !== '' && !row.innerText.toLowerCase().includes(query);
            });
        });
    });
});
