import Ajax from 'core/ajax';
import {getString} from 'core/str';

export const init = (rootId) => {
    const root = document.getElementById(rootId);
    const form = root.querySelector('[data-region="form"]');
    const textarea = root.querySelector('textarea');
    const button = root.querySelector('button');
    const messages = root.querySelector('[data-region="messages"]');
    const courseId = parseInt(root.dataset.courseid, 10);

    const scrollToBottom = () => {
        messages.scrollTop = messages.scrollHeight;
    };

    const addMessage = (text, type) => {
        const div = document.createElement('div');
        div.classList.add('coursebot-message', 'coursebot-message-' + type);
        div.textContent = text;
        messages.appendChild(div);
        scrollToBottom();
        return div;
    };

    const addSources = (bubble, sources) => {
        if (!sources || sources.length === 0) {
            return;
        }
        const list = document.createElement('ul');
        list.classList.add('coursebot-sources');
        sources.forEach((source) => {
            const item = document.createElement('li');
            let label = `[${source.number}] ${source.source}`;
            if (source.page) {
                label += `, p. ${source.page}`;
            }
            item.textContent = label;
            list.appendChild(item);
        });
        bubble.appendChild(list);
        scrollToBottom();
    };

    const setBusy = (busy) => {
        textarea.disabled = busy;
        button.disabled = busy;
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const question = textarea.value.trim();
        if (!question) {
            return;
        }

        addMessage(question, 'user');
        textarea.value = '';
        setBusy(true);
        const thinking = addMessage(await getString('thinking', 'block_coursebot'), 'assistant');

        try {
            const result = await Ajax.call([{
                methodname: 'block_coursebot_ask',
                args: {courseid: courseId, question: question},
            }])[0];
            thinking.textContent = result.answer;
            addSources(thinking, result.sources);
        } catch (error) {
            thinking.textContent = error.message || await getString('serviceunavailable', 'block_coursebot');
            thinking.classList.add('coursebot-message-error');
        } finally {
            setBusy(false);
            textarea.focus();
        }
    });
};