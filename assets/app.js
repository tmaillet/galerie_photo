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

document.querySelector('#registration-dialog')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });

    if (response.status === 201 || response.status === 422) {
        document.querySelector('#registration-content').innerHTML = await response.text();
    }
});
