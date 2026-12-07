(() => {
    const section = document.querySelector('[data-ppg-details]');
    const template = section?.querySelector('[data-ppg-template]');
    if (!template) return;

    const container = section.querySelector('[data-ppg-rows]');
    let index = container.children.length;
    const add = section.querySelector('[data-ppg-add]');

    add.addEventListener('click', () => {
        if (container.children.length >= 60) return;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index++)));
        container.lastElementChild.querySelector('[data-ppg-kind]').focus();
        add.disabled = container.children.length >= 60;
    });
    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ppg-remove]');
        if (!button) return;
        button.closest('[data-ppg-detail]').remove();
        add.disabled = false;
        add.focus();
    });
    container.addEventListener('change', (event) => {
        if (!event.target.matches('[data-ppg-kind]')) return;
        const kind = event.target.value;
        for (const boundary of event.target.closest('[data-ppg-detail]').querySelectorAll('[data-ppg-boundary]')) {
            const input = boundary.querySelector('input');
            boundary.hidden = input.disabled = kind === 'RINCIAN';
            input.max = kind === 'JUZ' ? '30' : '114';
        }
    });
})();
