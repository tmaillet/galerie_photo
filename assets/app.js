import './styles/app.css';

const dialog = document.querySelector('#registration-dialog');

if (dialog) {
    document.querySelector('[data-open-registration]').addEventListener('click', () => dialog.showModal());

    dialog.addEventListener('click', (event) => {
        if (event.target.closest('[data-close]')) {
            dialog.close();
        }
    });

    dialog.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.target;
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });

        if (response.status === 201 || response.status === 422) {
            dialog.querySelector('#registration-content').innerHTML = await response.text();
        }
    });
}
