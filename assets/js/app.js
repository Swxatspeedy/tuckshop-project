document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Continue?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    const orderForm = document.querySelector('[data-order-form]');
    if (orderForm) {
        const totalOutput = orderForm.querySelector('[data-order-total]');
        const recalculate = () => {
            let total = 0;
            orderForm.querySelectorAll('[data-item-row]').forEach((row) => {
                const price = Number(row.dataset.price || 0);
                const qty = Number(row.querySelector('input[type="number"]').value || 0);
                total += price * qty;
            });
            totalOutput.textContent = `N${total.toFixed(2)}`;
        };
        orderForm.addEventListener('input', recalculate);
        recalculate();
    }
});
