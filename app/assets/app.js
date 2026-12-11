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

const assistant = document.querySelector('[data-assistant]');
if (assistant) {
    const shell = document.querySelector('.app-shell');
    const panel = assistant.querySelector('.assistant-panel');
    const launch = assistant.querySelector('.assistant-launch');
    const launchLabel = assistant.querySelector('[data-assistant-launch-label]');
    const close = assistant.querySelector('.assistant-close');
    const form = assistant.querySelector('.assistant-form');
    const question = form.elements.pregunta;
    const send = form.querySelector('button[type="submit"]');
    const status = assistant.querySelector('.assistant-status');
    const error = assistant.querySelector('.assistant-error');
    const transcript = assistant.querySelector('.assistant-transcript');
    const context = assistant.querySelector('[data-assistant-context]');
    const shortcuts = [...assistant.querySelectorAll('[data-question]')];
    const mobile = window.matchMedia('(max-width: 680px)');
    let endpoint = assistant.dataset.endpoint;
    let available = false;
    let busy = false;
    let loaded = false;

    function currentMode() {
        const modal = !panel.hidden && mobile.matches;
        shell.inert = modal;
        document.body.classList.toggle('assistant-mobile-open', modal);
        if (modal) {
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            if (!panel.contains(document.activeElement)) close.focus();
        } else {
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
        }
    }

    function setBusy(value, description = '') {
        busy = value;
        status.hidden = !value;
        status.textContent = description;
        send.disabled = value || !available;
        question.readOnly = value;
        shortcuts.forEach(button => { button.disabled = value || !available; });
        form.setAttribute('aria-busy', String(value));
    }

    function showError(message = '') {
        error.hidden = !message;
        error.textContent = message;
    }

    function element(tag, className, value) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (value) node.textContent = value;
        return node;
    }

    function message(speaker, body, fromUser = false) {
        const node = element('div', fromUser ? 'assistant-message assistant-message-user' : 'assistant-message');
        const identity = element('div', 'assistant-speaker');
        if (!fromUser) {
            const avatar = element('img', 'assistant-avatar');
            avatar.src = 'assets/preverix-assistant.svg';
            avatar.alt = '';
            avatar.width = 22;
            avatar.height = 22;
            identity.append(avatar);
        }
        identity.append(document.createTextNode(speaker));
        node.append(identity, element('p', 'assistant-text', body));
        return node;
    }

    function appendTurn(turn) {
        const row = element('article', 'assistant-turn');
        const answer = message('PREVERIX', turn.respuesta);
        row.append(message('Tú', turn.pregunta, true), answer);
        if (turn.referencias.length) {
            const detail = element('details', 'assistant-sources');
            const list = element('ul');
            detail.append(element('summary', '', 'Fuentes verificadas (' + turn.referencias.length + ')'), list);
            for (const source of turn.referencias) {
                const citation = element('li', '', 'ID ' + source.id + ' · ' + source.sujeto + (source.demo ? ' · DEMO' : ''));
                citation.append(document.createElement('br'), document.createTextNode(source.confianza + ' · ' + source.vigencia));
                if (/^https?:\/\//i.test(source.enlace)) {
                    const link = element('a', '', 'Abrir fuente');
                    link.href = source.enlace;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    citation.append(document.createElement('br'), link);
                }
                list.append(citation);
            }
            answer.append(detail);
        }
        transcript.append(row);
    }

    function render(data) {
        available = Boolean(data.contexto);
        if (available) {
            const item = data.contexto;
            context.textContent = item.cliente + ' · Expediente #' + item.id + ' · ' + item.ruta;
            endpoint = 'agente.php?id=' + encodeURIComponent(item.id);
            form.action = endpoint;
            assistant.querySelector('[data-assistant-full]').href = endpoint;
        } else {
            context.textContent = 'Selecciona un expediente';
        }
        transcript.replaceChildren();
        if (!data.historial.length) {
            transcript.append(element('p', 'assistant-intro', available
                ? 'Pregunta por el expediente, las fuentes o los vacíos de investigación.'
                : 'Abre un expediente para iniciar una conversación.'));
        }
        data.historial.forEach(appendTurn);
        transcript.scrollTop = transcript.scrollHeight;
    }

    async function request(options) {
        const response = await fetch(endpoint, {
            ...options,
            headers: {Accept: 'application/json'},
            cache: 'no-store',
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'El asistente no está disponible.');
        return data;
    }

    async function openPanel() {
        panel.hidden = false;
        launch.setAttribute('aria-expanded', 'true');
        launchLabel.textContent = 'Cerrar asistente';
        currentMode();
        close.focus();
        if (loaded || busy) return;
        setBusy(true, 'Cargando conversación…');
        showError();
        try {
            render(await request());
            loaded = true;
        } catch {
            context.textContent = 'Contexto no disponible';
            showError('No se pudo cargar la conversación. Cierra el panel y vuelve a abrirlo.');
        } finally {
            setBusy(false);
        }
    }

    function closePanel() {
        panel.hidden = true;
        launch.setAttribute('aria-expanded', 'false');
        launchLabel.textContent = 'Asistente';
        currentMode();
        launch.focus();
    }

    launch.addEventListener('click', () => panel.hidden ? openPanel() : closePanel());
    close.addEventListener('click', closePanel);
    mobile.addEventListener('change', currentMode);
    document.addEventListener('keydown', event => {
        if (panel.hidden) return;
        if (event.key === 'Escape' && (mobile.matches || panel.contains(document.activeElement) || event.target === launch)) {
            event.preventDefault();
            closePanel();
        }
        if (event.key === 'Tab' && mobile.matches) {
            const focusables = [...panel.querySelectorAll('button, textarea, a[href], summary, [tabindex="0"]')]
                .filter(node => !node.disabled && node.getClientRects().length);
            const first = focusables[0];
            const last = focusables.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    shortcuts.forEach(button => button.addEventListener('click', () => {
        question.value = button.dataset.question;
        question.focus();
    }));

    question.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
        event.preventDefault();
        if (event.repeat || busy || !available || !question.value.trim()) return;
        form.requestSubmit(send);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !available || !question.value.trim()) return;
        const data = new FormData(form);
        const pending = message('Tú', question.value.trim(), true);
        transcript.append(pending);
        transcript.scrollTop = transcript.scrollHeight;
        showError();
        setBusy(true, 'Consultando a Gemini y verificando fuentes…');
        try {
            render(await request({method: 'POST', body: data}));
            question.value = '';
        } catch (failure) {
            pending.remove();
            showError(failure instanceof SyntaxError ? 'No se pudo completar la consulta. Inténtalo de nuevo.' : failure.message);
        } finally {
            setBusy(false);
        }
    });

    assistant.hidden = false;
    setBusy(false);
}
