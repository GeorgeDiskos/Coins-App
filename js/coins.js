/**
 * Highlights in the sidebar the country that is currently visible
 * while the user scrolls through the coins page.
 */
(function () {
    const links = document.querySelectorAll('.countryNav a');
    const sections = document.querySelectorAll('.countrySection');

    if (!links.length || !('IntersectionObserver' in window)) {
        return;
    }

    function setActive(id) {
        links.forEach(function (link) {
            const isActive = link.getAttribute('href') === '#' + id;
            link.classList.toggle('active', isActive);

            if (isActive) {
                keepVisible(link);
            }
        });
    }

    // Scrolls only the sidebar (vertical on desktop, horizontal on mobile), never the page
    function keepVisible(link) {
        const sidebar = document.querySelector('.sidebar');
        const nav = link.parentElement;

        if (sidebar.scrollHeight > sidebar.clientHeight) {
            sidebar.scrollTop = link.offsetTop - sidebar.clientHeight / 2;
        }

        if (nav.scrollWidth > nav.clientWidth) {
            nav.scrollLeft = link.offsetLeft - nav.offsetLeft - nav.clientWidth / 2;
        }
    }

    // A section counts as "current" when it crosses the upper part of the screen
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                setActive(entry.target.id);
            }
        });
    }, { rootMargin: '-20% 0px -70% 0px' });

    sections.forEach(function (section) {
        observer.observe(section);
    });
})();
