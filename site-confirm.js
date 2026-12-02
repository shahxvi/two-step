document.addEventListener('submit', (event) => {
    if (!(event.target instanceof HTMLFormElement)) return;

    const confirmationMessage = event.target.dataset.confirm;
    if (confirmationMessage && !window.confirm(confirmationMessage)) {
        event.preventDefault();
    }
});
