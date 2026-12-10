import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Disable submit buttons on submit to stop double posts (server-side checks come later).
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.noDisable !== undefined) {
        return;
    }

    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = true;
    });
});

// Confirmation dialog for any element with data-confirm="Message".
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');

    if (trigger && ! window.confirm(trigger.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
});

// Searchable dropdowns: any <select data-searchable>.
import TomSelect from 'tom-select';

document.querySelectorAll('select[data-searchable]').forEach((select) => {
    // The empty <option value=""> becomes the placeholder, not a choice.
    new TomSelect(select, {
        placeholder: select.dataset.placeholder || 'Search…',
        maxOptions: 200,
        searchField: ['text'],
    });
});
