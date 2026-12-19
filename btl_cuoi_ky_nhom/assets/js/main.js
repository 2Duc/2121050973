document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('#app-sidebar');
    const toggle = document.querySelector('.sidebar-toggle');

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!window.confirm(button.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.deadline-item.danger-item, .overdue-task, .overdue-row').forEach((element) => {
        element.classList.add('overdue-highlight');
    });

    if (sidebar && toggle) {
        toggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', (event) => {
            if (window.innerWidth > 900 || !sidebar.classList.contains('open')) {
                return;
            }
            if (!sidebar.contains(event.target) && !toggle.contains(event.target)) {
                sidebar.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
});
