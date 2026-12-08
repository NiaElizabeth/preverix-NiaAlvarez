'use strict';

document.querySelectorAll('[data-char-count]').forEach((field) => {
    const counter = field.parentElement.querySelector('[data-counter]');
    if (!counter) return;
    const update = () => {
        counter.textContent = `${field.value.length} caracteres`;
    };
    field.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-processing-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const button = form.querySelector('[data-processing-button]');
        if (!button) return;
        if (button.dataset.submitted === 'true') {
            event.preventDefault();
            return;
        }
        button.dataset.submitted = 'true';
        button.disabled = true;
        button.textContent = button.dataset.processingLabel || 'Procesando...';
        const status = form.querySelector('[data-processing-status]');
        if (status) {
            status.hidden = false;
        }
    });
});

document.querySelectorAll('[data-source-select]').forEach((select) => {
    const details = document.querySelector('[data-source-details]');
    if (!details) return;
    const update = () => {
        const option = select.selectedOptions[0];
        if (!option || !option.value) {
            details.hidden = true;
            return;
        }
        details.hidden = false;
        details.querySelector('[data-source-code]').textContent = option.dataset.code || '';
        details.querySelector('[data-source-provenance]').textContent = option.dataset.provenance || '';
        details.querySelector('[data-source-nature]').textContent = option.dataset.nature || '';
        details.querySelector('[data-source-date]').textContent = option.dataset.date || '';
        details.querySelector('[data-source-checked]').textContent = option.dataset.checked || '';
    };
    select.addEventListener('change', update);
});
