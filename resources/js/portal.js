export function setupDirectorySearch() {
    const dialog = document.getElementById('directory-dialog');
    if (!dialog?.showModal) return;

    const trigger = document.querySelector('.search-trigger');
    const input = dialog.querySelector('input[type="search"]');
    const sharedSearch = dialog.open;
    dialog.removeAttribute('open');
    const fallback = document.querySelector('form.searchbox');
    if (fallback) fallback.hidden = true;
    let opener = trigger;

    function openSearch() {
        dialog.showModal();
        input.focus({ preventScroll: true });
        input.select();
    }

    document.querySelectorAll('button[aria-controls="directory-dialog"]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => {
            opener = button;
            openSearch();
        });
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !event.isComposing) {
            event.preventDefault();
            dialog.close();
        }
    });
    dialog.querySelector('[data-close-search]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog || event.target.closest('a[href="#bantuan"]')) dialog.close();
    });
    dialog.addEventListener('close', () => opener.focus({ preventScroll: true }));
    if (sharedSearch) openSearch();
}

export function setupPortal() {
    document.addEventListener('focusin', ({ target }) => {
        const help = document.querySelector('.help');
        if (!help || target.closest('dialog') || help.contains(target) || !target.matches(':focus-visible')) return;

        const control = target.getBoundingClientRect();
        const button = help.getBoundingClientRect();
        if (control.bottom > button.top && control.right > button.left) {
            target.scrollIntoView({ block: 'center' });
        }
    });

    const header = document.querySelector('header');
    const links = [...header.querySelectorAll('nav a')].filter(link => link.hash && link.pathname === location.pathname);
    const sections = links.map(link => document.getElementById(link.hash.slice(1)));

    function updateNavigation() {
        const scrolled = window.scrollY > 36;
        header.classList.toggle('scrolled', scrolled);
        const atEnd = window.scrollY + innerHeight >= document.documentElement.scrollHeight - 2;
        const active = atEnd ? sections.at(-1) : sections.findLast(section => section && section.getBoundingClientRect().top <= 130);
        links.forEach((link, index) => {
            if (active && sections[index] === active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    updateNavigation();
    window.addEventListener('scroll', updateNavigation, { passive: true });
    window.addEventListener('resize', updateNavigation);

    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const letters = document.querySelectorAll('.word [aria-hidden] > span');
    function animateTitle() {
        const cycle = 4320;
        letters.forEach((letter, index) => {
            letter.getAnimations().forEach(animation => animation.cancel());
            if (motion.matches) return;
            const start = (index + 1) * 180;
            letter.animate([
                { opacity: 0, transform: 'translateY(10px)', offset: 0 },
                { opacity: 0, transform: 'translateY(10px)', offset: start / cycle, easing: 'cubic-bezier(.16,1,.3,1)' },
                { opacity: 1, transform: 'translateY(0)', offset: (start + 500) / cycle },
                { opacity: 1, transform: 'translateY(0)', offset: 1 },
            ], { duration: cycle, iterations: Infinity });
        });
    }
    animateTitle();
    motion.addEventListener('change', animateTitle);
}
