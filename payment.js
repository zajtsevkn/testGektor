(() => {
    const button = document.getElementById('payment-button');
    if (!button) {
        return;
    }

    const feedback = document.getElementById('payment-feedback');

    button.addEventListener('click', async () => {
        // Disable immediately to prevent duplicate payment requests.
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(button.dataset.paymentUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || result.success !== true) {
                throw new Error(result.error || 'Не удалось перейти к оплате.');
            }
        } catch (error) {
            if (feedback) {
                feedback.textContent = `${error.message} Кнопка станет доступна после перезагрузки страницы.`;
            }
        }
    });
})();
