(() => {
    const panel = document.querySelector('.chat-panel');
    if (!panel) return;

    const actions = panel.querySelector('.chat-actions');
    const input = panel.querySelector('#pm-chat-message');
    const send = panel.querySelector('#pm-chat-send');
    const clear = panel.querySelector('.chat-clear');
    const error = panel.querySelector('#pm-chat-error');
    const log = panel.querySelector('.chat-log');
    const suggestions = [...panel.querySelectorAll('.chat-suggestion')];
    const fallback = panel.dataset.fallback;
    let pendingReply;

    const appendMessage = (className, name, message) => {
        const bubble = document.createElement('p');
        bubble.className = className;
        const speaker = document.createElement('strong');
        speaker.textContent = name;
        bubble.append(speaker, document.createTextNode(message));
        log.append(bubble);
    };

    const hideError = () => {
        error.hidden = true;
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-errormessage');
    };

    const respond = (question, reply) => {
        window.clearTimeout(pendingReply);
        hideError();
        input.value = '';
        appendMessage('chat-user', 'Tu', question);
        send.disabled = true;
        suggestions.forEach((suggestion) => { suggestion.disabled = true; });
        clear.hidden = false;
        pendingReply = window.setTimeout(() => {
            appendMessage('chat-reply', panel.dataset.speaker, reply);
            send.disabled = false;
            suggestions.forEach((suggestion) => { suggestion.disabled = false; });
        }, 650);
    };

    const sendMessage = () => {
        if (send.disabled) return;
        const question = input.value.trim();
        if (!question) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-errormessage', error.id);
            error.hidden = false;
            input.focus();
            return;
        }

        respond(question, fallback);
        input.focus();
    };

    suggestions.forEach((suggestion) => {
        suggestion.addEventListener('click', () => {
            respond(suggestion.dataset.question, suggestion.dataset.reply);
            input.focus();
        });
    });
    input.addEventListener('input', hideError);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) sendMessage();
    });
    send.addEventListener('click', sendMessage);
    clear.addEventListener('click', () => {
        window.clearTimeout(pendingReply);
        log.replaceChildren();
        input.value = '';
        hideError();
        send.disabled = false;
        suggestions.forEach((suggestion) => { suggestion.disabled = false; });
        clear.hidden = true;
        input.focus();
    });

    actions.hidden = false;
})();