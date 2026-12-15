import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Disable submit buttons on submit to stop double posts (server-side checks come later).
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.noDisable !== undefined) {
        return;
    }

    // A disabled button's name/value is not sent, so carry the clicked one over in a hidden field
    // (e.g. decision=approve) before disabling the buttons.
    const submitter = event.submitter;
    if (submitter && submitter.name) {
        const carry = document.createElement('input');
        carry.type = 'hidden';
        carry.name = submitter.name;
        carry.value = submitter.value;
        form.appendChild(carry);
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
        plugins: select.multiple ? ['remove_button'] : [],
        // Open the list on the page body so a section or table edge never cuts it off.
        dropdownParent: 'body',
    });
});

// Drag-and-drop ordering (departments' items, workflow sequence).
import Sortable from 'sortablejs';

window.Sortable = Sortable;

// Small toast for AJAX results: window.showToast('Saved.', 'success').
window.showToast = (message, variant = 'success') => {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${variant} border-0`;
    toast.setAttribute('role', 'status');
    toast.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
    toast.querySelector('.toast-body').textContent = message;
    container.appendChild(toast);
    new bootstrap.Toast(toast, { delay: 2500 }).show();
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
};
