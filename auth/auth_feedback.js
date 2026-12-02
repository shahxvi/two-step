const { alert: alertMessage, redirect } = document.body.dataset;

if (alertMessage) {
    window.alert(alertMessage);
}

if (redirect) {
    window.location.assign(redirect);
}
