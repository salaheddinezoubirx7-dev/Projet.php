document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('panier-form');
    if (!form) {
        return;
    }
    const totalNode = document.querySelector('[data-total]');
    const format = (amount) => new Intl.NumberFormat('fr-MA', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount) + ' MAD';

    const refresh = () => {
        let total = 0;
        form.querySelectorAll('[data-line]').forEach((line) => {
            const input = line.querySelector('[data-qty]');
            const price = Number(input?.dataset.price || 0);
            const qty = Math.max(0, Number(input?.value || 0));
            const lineTotal = price * qty;
            total += lineTotal;
            const output = line.querySelector('[data-line-total]');
            if (output) {
                output.textContent = format(lineTotal);
            }
        });
        if (totalNode) {
            totalNode.textContent = format(total);
        }
    };

    form.querySelectorAll('[data-qty]').forEach((input) => {
        input.addEventListener('input', refresh);
    });
});
