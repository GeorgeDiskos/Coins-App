/**
 * My Collection page: "Remove" takes a coin out of the collection (and deletes my photo of it).
 * The card disappears and the totals at the top are updated, without reloading the page.
 */
(function () {
    const API_URL = 'backend/api/collection.php';

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.removeButton');

        if (button) {
            removeCoin(button.closest('.coinItem'), button);
        }
    });

    async function removeCoin(card, button) {
        const name = card.querySelector('img').alt;
        const question = 'Remove ' + name + ' from your collection?\n'
            + 'If you took a photo of it, the photo will be deleted too.';

        if (!confirm(question)) {
            return;
        }

        button.disabled = true;
        button.textContent = 'Removing...';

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

            removeCard(card);
            updateTotals();
        } catch (error) {
            button.disabled = false;
            button.textContent = 'Retry';
            button.title = 'Something went wrong (' + error.message + ')';
        }
    }

    function removeCard(card) {
        const section = card.closest('.valueSection');
        card.remove();

        const left = section.querySelectorAll('.coinItem').length;

        if (left === 0) {
            section.remove();
        } else {
            section.querySelector('.countryCount').textContent = left + (left === 1 ? ' coin' : ' coins');
        }
    }

    // Recomputes the totals from the cards still on the page
    function updateTotals() {
        const cards = document.querySelectorAll('.collectionPage .coinItem');
        const countries = new Set();
        let coins = 0;
        let value = 0;

        cards.forEach(function (card) {
            const quantity = Number(card.dataset.quantity);
            coins += quantity;
            value += quantity * Number(card.dataset.value);
            countries.add(card.dataset.country);
        });

        document.getElementById('totalCoins').textContent = coins;
        document.getElementById('faceValue').textContent = '€' + value.toFixed(2);
        document.getElementById('totalCountries').textContent = countries.size;

        document.getElementById('summary').hidden = coins === 0;
        document.getElementById('emptyCollection').hidden = coins !== 0;
    }
})();
