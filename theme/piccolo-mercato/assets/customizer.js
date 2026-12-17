wp.customize.control('pm_chat_questions', (control) => {
    control.deferred.embedded.done(() => {
        const container = control.container[0];
        const rows = container.querySelector('.pm-chat-rows');
        const add = container.querySelector('.pm-chat-add');
        const setting = control.setting;
        const initial = JSON.parse(setting.get() || '[]');

        const save = () => {
            const values = [...rows.children].map((row) => ({
                question: row.querySelector('input').value,
                reply: row.querySelector('textarea').value,
            }));
            setting.set(JSON.stringify(values));
            add.disabled = values.length >= 50;
        };

        const field = (tag, title, value, maxLength) => {
            const label = document.createElement('label');
            const input = document.createElement(tag);
            input.value = value;
            input.maxLength = maxLength;
            input.addEventListener('input', save);
            label.append(title, input);
            return label;
        };

        const addRow = ({ question, reply }) => {
            const row = document.createElement('fieldset');
            row.style.marginBottom = '1em';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'button';
            remove.textContent = 'Rimuovi domanda';
            remove.addEventListener('click', () => {
                row.remove();
                save();
                add.focus();
            });

            row.append(field('input', 'Domanda', question, 240), field('textarea', 'Risposta', reply, 2000), remove);
            rows.append(row);
            return row;
        };

        initial.forEach(addRow);
        add.disabled = initial.length >= 50;
        add.addEventListener('click', () => {
            addRow({ question: '', reply: '' }).querySelector('input').focus();
            save();
        });
    });
});