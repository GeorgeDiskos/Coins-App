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

/**
 * Shared by the pages that call the API (header.js is on every page):
 * when the answer is 401 the session has ended, so the login page is opened,
 * and after logging in the browser comes back to this page.
 *
 * @return true when the user is being sent to the login page (stop what you were doing)
 */
function redirectIfLoggedOut(response) {
    if (response.status !== 401) {
        return false;
    }

    const page = location.pathname.split('/').pop() + location.search;
    location.href = 'login.php?next=' + encodeURIComponent(page);
    return true;
}
