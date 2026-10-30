/**
 * Phone menu of the header: the button opens and closes the drop-down menu.
 */
(function () {
    const header = document.querySelector('.siteHeader');
    const toggle = document.querySelector('.menuToggle');

    if (!header || !toggle) {
        return;
    }

    function setOpen(open) {
        header.classList.toggle('menuOpen', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }

    toggle.addEventListener('click', function () {
        setOpen(!header.classList.contains('menuOpen'));
    });

    // Close when a link is chosen, when Escape is pressed or when tapping outside the menu
    header.querySelectorAll('.mainNav a').forEach(function (link) {
        link.addEventListener('click', function () {
            setOpen(false);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    document.addEventListener('click', function (event) {
        if (!header.contains(event.target)) {
            setOpen(false);
        }
    });
})();
