document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    const submitter = event.submitter instanceof HTMLButtonElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');

    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');

    if (submitter) {
        submitter.disabled = true;
        submitter.dataset.loadingDisabled = 'true';
        const feedback = document.createElement('span');
        feedback.className = 'submit-feedback';
        feedback.setAttribute('role', 'status');
        feedback.textContent = 'Traitement en cours…';
        submitter.insertAdjacentElement('afterend', feedback);
    }
});

const accountMobileNavigation = document.querySelector('.account-mobile-nav');
if (accountMobileNavigation instanceof HTMLDetailsElement) {
    const mobileViewport = window.matchMedia('(max-width: 800px)');
    const syncNavigation = () => {
        accountMobileNavigation.open = !mobileViewport.matches;
    };

    syncNavigation();
    mobileViewport.addEventListener('change', syncNavigation);
}

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
        form.removeAttribute('aria-busy');
        delete form.dataset.submitting;
        form.querySelectorAll('.submit-feedback').forEach((feedback) => feedback.remove());
        form.querySelectorAll('[data-loading-disabled="true"]').forEach((submitter) => {
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                submitter.disabled = false;
                delete submitter.dataset.loadingDisabled;
            }
        });
    });
});
