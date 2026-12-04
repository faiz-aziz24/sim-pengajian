window.simNotify = function (message) { console.info(message); };

const sidebar = document.querySelector('.app-sidebar');
if (sidebar) {
    const toggle = sidebar.querySelector('.app-sidebar-toggle');
    const dismiss = sidebar.querySelector('.app-sidebar-dismiss');
    const header = sidebar.querySelector('.app-sidebar-header');
    const backdrop = sidebar.querySelector('.app-sidebar-backdrop');
    const main = document.querySelector('.app-main');
    const mobile = window.matchMedia('(max-width: 767.98px)');

    const setMenuOpen = (open) => {
        sidebar.classList.toggle('app-sidebar-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        header.inert = open;
        main.inert = open;
        if (mobile.matches) (open ? dismiss : toggle).focus();
    };

    toggle.addEventListener('click', () => setMenuOpen(true));
    dismiss.addEventListener('click', () => setMenuOpen(false));
    backdrop.addEventListener('click', () => setMenuOpen(false));
    sidebar.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') setMenuOpen(false);
    });
    mobile.addEventListener('change', () => {
        if (!mobile.matches) setMenuOpen(false);
    });
}

for (const select of document.querySelectorAll('select[data-filtered-by]')) {
    const parent = select.form.elements.namedItem(select.dataset.filteredBy);
    const [prompt, ...options] = Array.from(select.options);
    const chooseOption = prompt.textContent;

    const filterOptions = () => {
        const initialValue = select.value;
        const matches = options.filter(option => option.dataset.parentId === parent.value);
        if (!parent.value) {
            prompt.textContent = `Pilih ${select.dataset.parentLabel} terlebih dahulu`;
        } else {
            prompt.textContent = matches.length ? chooseOption : `Belum ada ${select.dataset.optionLabel} di wilayah ini`;
        }
        select.replaceChildren(prompt, ...matches);
        select.disabled = !parent.value;
        select.value = matches.some(option => option.value === initialValue) ? initialValue : '';
    };

    parent.addEventListener('change', () => {
        filterOptions();
        select.dispatchEvent(new Event('change', { bubbles: true }));
    });
    filterOptions();
}
