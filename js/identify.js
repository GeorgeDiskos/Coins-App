/**
 * Identify Coin page:
 * 1. the user takes a photo or picks one from the gallery
 * 2. the photo is resized in the browser and sent to backend/api/identify.php
 * 3. the matching catalog coins are shown, the best match pre-selected
 * 4. the user confirms and the coin is added with backend/api/collection.php
 *
 * Needs js/photo.js (resizePhoto, choosePhoto) to be loaded first.
 */
(function () {
    const API = 'backend/api/';

    // Longest side of the photo sent to the server: enough detail, small upload
    const MAX_PHOTO_SIZE = 1280;

    const cameraButton = document.getElementById('cameraButton');
    const cameraButtonText = document.getElementById('cameraButtonText');
    const preview = document.getElementById('preview');
    const previewImage = document.getElementById('previewImage');
    const statusBox = document.getElementById('status');
    const result = document.getElementById('result');
    const resultMessage = document.getElementById('resultMessage');
    const candidateGrid = document.getElementById('candidateGrid');
    const addButton = document.getElementById('addButton');

    // Answer of identify.php for the current photo
    let identification = null;
    let selected = null;

    // New photo from the camera, or one already in the gallery
    cameraButton.addEventListener('click', async function () {
        const file = await choosePhoto('Identify a coin');

        if (file) {
            identify(file);
        }
    });

    addButton.addEventListener('click', addToCollection);

    async function identify(file) {
        resetResult();
        cameraButtonText.textContent = 'Take another photo';
        showStatus('Preparing photo...', true);

        try {
            const photo = await resizePhoto(file, MAX_PHOTO_SIZE);
            previewImage.src = URL.createObjectURL(photo);
            preview.hidden = false;

            showStatus('Identifying the coin... this can take up to a minute', true);

            const form = new FormData();
            form.append('photo', photo, 'coin.jpg');

            identification = await requestJson(API + 'identify.php', { method: 'POST', body: form });
            hideStatus();
            showIdentification(identification);
        } catch (error) {
            showStatus(error.message, false, true);
        }
    }

    function showIdentification(data) {
        const ai = data.ai || {};

        switch (data.status) {
            case 'not_a_coin':
                showMessage('This does not look like a euro coin. Please try again with a closer photo.', true);
                return;

            case 'common_side':
                showMessage('This is the common side (map of Europe), which is the same for every country. '
                    + 'Turn the coin over and photograph the national side.', true);
                return;

            case 'unknown':
                showMessage('The coin could not be matched with the catalog. '
                    + (ai.description ? 'It looks like: ' + ai.description : ''), true);
                return;
        }

        const best = data.candidates.find(function (coin) {
            return coin.id === data.suggested_id;
        });

        if (data.status === 'found') {
            showMessage('Found: ' + best.country + ' · ' + best.value + ' · ' + best.label + ' (' + data.confidence + '% sure). '
                + 'Tap a different coin if this is not right.');
        } else if (best) {
            showMessage('Not sure about this one. The closest matches are first, '
                + 'the other ' + best.country + ' coins are below. '
                + 'Tip: a close-up photo where the coin fills the frame works best.', true);
        } else {
            showMessage('Select the coin that matches your photo.', true);
        }

        renderCandidates(data.candidates, data.suggested_id);
    }

    /**
     * Best matches (those with a confidence) in a grid, all other coins of the
     * country in a collapsible list below, so the right coin can always be chosen.
     */
    function renderCandidates(candidates, suggestedId) {
        candidateGrid.innerHTML = '';

        const matches = candidates.filter(function (coin) {
            return coin.confidence !== null;
        });
        const others = candidates.filter(function (coin) {
            return coin.confidence === null;
        });

        if (matches.length) {
            candidateGrid.appendChild(createCandidateList(matches, suggestedId, 'Best matches'));
        }

        if (others.length) {
            const list = createCandidateList(others, suggestedId);

            // Without best matches the full list is the only choice, so it starts open
            if (matches.length) {
                const details = document.createElement('details');
                const summary = document.createElement('summary');
                summary.textContent = 'All other coins (' + others.length + ')';
                details.append(summary, list);
                candidateGrid.appendChild(details);
            } else {
                candidateGrid.appendChild(list);
            }
        }

        result.hidden = false;
    }

    function createCandidateList(coins, suggestedId, title) {
        const wrapper = document.createElement('div');

        if (title) {
            const heading = document.createElement('h3');
            heading.className = 'candidateTitle';
            heading.textContent = title;
            wrapper.appendChild(heading);
        }

        const grid = document.createElement('div');
        grid.className = 'candidateList';

        coins.forEach(function (coin) {
            const card = createCandidateCard(coin);
            grid.appendChild(card);

            if (coin.id === suggestedId) {
                select(coin, card);
            }
        });

        wrapper.appendChild(grid);
        return wrapper;
    }

    function createCandidateCard(coin) {
        const card = document.createElement('button');
        card.type = 'button';
        card.className = 'candidate' + (coin.owned ? ' owned' : '');

        const image = document.createElement('img');
        image.src = coin.image;
        image.alt = coin.country + ' ' + coin.value + ' ' + coin.label;
        image.loading = 'lazy';

        const value = document.createElement('span');
        value.className = 'candidateValue';
        value.textContent = coin.value;

        const label = document.createElement('span');
        label.className = 'candidateLabel';
        label.textContent = coin.label;

        const sub = document.createElement('span');
        sub.className = 'candidateSub';
        sub.textContent = coin.owned ? 'In your collection' : coin.sub;

        card.append(image, value, label, sub);

        if (coin.confidence !== null) {
            const confidence = document.createElement('span');
            confidence.className = 'candidateConfidence';
            confidence.textContent = coin.confidence + '%';
            card.appendChild(confidence);
        }

        card.addEventListener('click', function () {
            select(coin, card);
        });

        return card;
    }

    function select(coin, card) {
        selected = coin;

        candidateGrid.querySelectorAll('.candidate').forEach(function (element) {
            element.classList.toggle('selected', element === card);
        });

        addButton.disabled = coin.owned;
        addButton.textContent = coin.owned ? 'Already in your collection' : 'Add to my collection';
    }

    async function addToCollection() {
        if (!selected || !identification) {
            return;
        }

        addButton.disabled = true;
        showStatus('Saving...', true);

        try {
            const data = await requestJson(API + 'collection.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    catalog_id: selected.id,
                    token: identification.token,
                    description: identification.ai ? identification.ai.description : ''
                })
            });

            const coin = data.coin;
            const link = 'coin.php?id=' + encodeURIComponent(selected.id);

            candidateGrid.innerHTML = '';
            addButton.hidden = true;
            hideStatus();
            resultMessage.className = 'resultMessage success';
            resultMessage.innerHTML = '';
            resultMessage.append(
                'Added to your collection: ' + coin.country + ' · ' + coin.label + '. ',
                createLink('Open the coin page', link)
            );
        } catch (error) {
            addButton.disabled = false;
            showStatus(error.message, false, true);
        }
    }

    /**
     * Sends a request and returns the JSON answer.
     * Throws an Error with the server's message when the request fails.
     */
    async function requestJson(url, options) {
        let response;

        try {
            response = await fetch(url, options);
        } catch (error) {
            throw new Error('No connection to the server');
        }

        // Session ended: the login page opens; this promise never ends, so nothing else runs
        if (redirectIfLoggedOut(response)) {
            return new Promise(function () {});
        }

        const data = await response.json().catch(function () {
            return null;
        });

        if (response.status === 409 && data && data.status === 'already_owned') {
            throw new Error('This coin is already in your collection');
        }

        if (!response.ok || !data) {
            throw new Error((data && data.message) || 'Something went wrong (HTTP ' + response.status + ')');
        }

        return data;
    }

    function createLink(text, href) {
        const link = document.createElement('a');
        link.textContent = text;
        link.href = href;
        return link;
    }

    function showMessage(text, isWarning) {
        resultMessage.className = 'resultMessage' + (isWarning ? ' warning' : '');
        resultMessage.textContent = text;
        result.hidden = false;
    }

    function showStatus(text, loading, isError) {
        statusBox.className = 'status' + (loading ? ' loading' : '') + (isError ? ' error' : '');
        statusBox.textContent = text;
        statusBox.hidden = false;
    }

    function hideStatus() {
        statusBox.hidden = true;
    }

    function resetResult() {
        identification = null;
        selected = null;
        result.hidden = true;
        candidateGrid.innerHTML = '';
        addButton.hidden = false;
        addButton.disabled = true;
        addButton.textContent = 'Add to my collection';
    }
})();
