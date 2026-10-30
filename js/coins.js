/**
 * Highlights in the sidebar the country that is currently visible
 * while the user scrolls through the coins page.
 */
(function () {
    const links = document.querySelectorAll('.countryNav a');
    const sections = document.querySelectorAll('.countrySection');

    if (!links.length || !sections.length) {
        return;
    }

    // Country picked from the sidebar. The last countries can never reach the top
    // of the screen (the page ends first), so we trust the click while at the bottom.
    let clickedId = null;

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

    // Same breakpoint as coins.css: below it the country list is a sticky bar on top
    const mobileLayout = window.matchMedia('(max-width: 800px)');

    // Space covered by the sticky elements at the top of the screen
    function stickyHeight() {
        const selector = mobileLayout.matches ? 'header, .categoryBar, .sidebar' : 'header, .categoryBar';
        let height = 0;

        document.querySelectorAll(selector).forEach(function (element) {
            height += element.offsetHeight;
        });

        return height;
    }

    function isAtPageBottom() {
        return window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
    }

    // The current country is the last one whose title has passed below the sticky bars
    function findCurrentId() {
        const limit = stickyHeight() + 40;
        let currentId = sections[0].id;

        sections.forEach(function (section) {
            if (section.getBoundingClientRect().top <= limit) {
                currentId = section.id;
            }
        });

        return currentId;
    }

    function update() {
        if (isAtPageBottom()) {
            setActive(clickedId || sections[sections.length - 1].id);
            return;
        }

        clickedId = null;
        setActive(findCurrentId());
    }

    links.forEach(function (link) {
        link.addEventListener('click', function () {
            clickedId = link.getAttribute('href').slice(1);
            setActive(clickedId);
        });
    });

    // Run the check at most once per frame while scrolling
    let ticking = false;

    window.addEventListener('scroll', function () {
        if (ticking) {
            return;
        }

        ticking = true;

        requestAnimationFrame(function () {
            update();
            ticking = false;
        });
    });

    update();
})();

/**
 * "+ Add" and "Remove" buttons of the coin cards.
 * Add: opens the camera; with the photo the coin goes into my collection (a photo is
 * required, it proves I own the coin). The card turns light green and opens the coin page.
 *
 * Needs js/photo.js (resizePhoto) to be loaded first.
 * Remove: the coin leaves my collection and my photo of it is deleted.
 * The page is never reloaded.
 */
(function () {
    const API_URL = 'backend/api/collection.php';
    const MAX_PHOTO_SIZE = 1280;

    // One hidden camera input for the whole page; "pending" remembers which card asked for it
    const photoInput = document.getElementById('addPhotoInput');
    let pending = null;

    if (photoInput) {
        photoInput.addEventListener('change', function () {
            const file = photoInput.files[0];
            photoInput.value = '';

            if (file && pending) {
                addCoin(pending.card, pending.button, file);
            }

            pending = null;
        });
    }

    // One listener for all buttons (there can be hundreds of coins on the page)
    document.addEventListener('click', function (event) {
        const addButton = event.target.closest('.addButton');
        const removeButton = event.target.closest('.removeButton');

        if (addButton && photoInput) {
            // Opening the camera must happen right in the click
            pending = { card: addButton.closest('.coinItem'), button: addButton };
            photoInput.click();
        } else if (removeButton) {
            removeCoin(removeButton.closest('.coinItem'), removeButton);
        }
    });

    async function addCoin(card, button, file) {
        setBusy(button, 'Adding...');

        try {
            const form = new FormData();
            form.append('catalog_id', card.dataset.catalogId);
            form.append('photo', await resizePhoto(file, MAX_PHOTO_SIZE), 'coin.jpg');

            const response = await fetch(API_URL, { method: 'POST', body: form });

            // Session ended: the login page opens
            if (redirectIfLoggedOut(response)) {
                return;
            }

            // 409 = it was already in the collection (e.g. added from the phone): same result
            if (!response.ok && response.status !== 409) {
                throw new Error('HTTP ' + response.status);
            }

            showOwned(card);
        } catch (error) {
            showRetry(button, error);
        }
    }

    async function removeCoin(card, button) {
        const name = card.querySelector('img').alt;
        const question = 'Remove ' + name + ' from your collection?\n'
            + 'If you took a photo of it, the photo will be deleted too.';

        if (!confirm(question)) {
            return;
        }

        setBusy(button, 'Removing...');

        try {
            const response = await fetch(API_URL + '?catalog_id=' + encodeURIComponent(card.dataset.catalogId), {
                method: 'DELETE'
            });

            // Session ended: the login page opens
            if (redirectIfLoggedOut(response)) {
                return;
            }

            // 404 = it was not in the collection anymore: same result
            if (!response.ok && response.status !== 404) {
                throw new Error('HTTP ' + response.status);
            }

            showNotOwned(card);
        } catch (error) {
            showRetry(button, error);
        }
    }

    function showOwned(card) {
        const badge = document.createElement('span');
        badge.className = 'ownedBadge';
        badge.title = 'In my collection';
        badge.textContent = '✓';

        card.prepend(badge);
        card.classList.add('owned');
        replaceButton(card, 'removeButton', 'Remove');
    }

    function showNotOwned(card) {
        const badge = card.querySelector('.ownedBadge');

        if (badge) {
            badge.remove();
        }

        card.classList.remove('owned');
        replaceButton(card, 'addButton', '+ Add');
    }

    function replaceButton(card, className, text) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = text;

        card.querySelector('.addButton, .removeButton').replaceWith(button);
    }

    function setBusy(button, text) {
        button.disabled = true;
        button.textContent = text;
    }

    function showRetry(button, error) {
        button.disabled = false;
        button.textContent = 'Retry';
        button.title = 'Something went wrong (' + error.message + ')';
    }
})();
