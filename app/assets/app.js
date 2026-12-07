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
