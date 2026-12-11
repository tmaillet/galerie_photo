import './styles/app.css';

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open]');
    if (opener) {
        document.querySelector(opener.dataset.open).showModal();
    }
    if (event.target.closest('[data-close]')) {
        event.target.closest('dialog').close();
    }
});

document.querySelector('#upload-dialog')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });

    if (response.status === 201) {
        location.reload();
    } else if (response.status === 422) {
        document.querySelector('#upload-content').innerHTML = await response.text();
    } else {
        form.insertAdjacentHTML('afterbegin', '<p class="error">Envoi impossible : fichier trop volumineux ou erreur serveur.</p>');
    }
});

document.querySelector('#registration-dialog')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });

    if (response.status === 201 || response.status === 422) {
        document.querySelector('#registration-content').innerHTML = await response.text();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('.position input[name="position"]')) {
        event.target.form.requestSubmit();
    }
});

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !confirm(message)) {
        event.preventDefault();
    }
});
