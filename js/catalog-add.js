/**
 * "New coin in the catalog" page:
 * 1. choose an image -> backend/api/catalog-analyze.php (Gemini fills in the form)
 * 2. the coins already in the catalog for that value / country / year are shown (no duplicates)
 * 3. save -> backend/api/catalog.php, then the new coin page opens
 *
 * Needs js/photo.js (resizePhoto, choosePhoto) and js/header.js (redirectIfLoggedOut).
 */
(function () {
    const form = document.getElementById('catalogForm');

    if (!form) {
        return;
    }

    const MAX_PHOTO_SIZE = 1280;

    const imagePicker = document.getElementById('imagePicker');
    const imagePreview = document.getElementById('imagePreview');
    const imagePickerText = document.getElementById('imagePickerText');
    const status = document.getElementById('formStatus');
    const typeField = document.getElementById('type');
    const countryField = document.getElementById('country');
    const yearField = document.getElementById('year');
    const commemorativeField = document.getElementById('commemorative');
    const commemorativeLabel = document.getElementById('commemorativeLabel');
    const titleField = document.getElementById('title');
    const similarBox = document.getElementById('similarCoins');
    const similarTitle = document.getElementById('similarTitle');
    const similarList = document.getElementById('similarList');
    const saveButton = document.getElementById('saveButton');
    const saveHint = document.getElementById('saveHint');

    // Pending image on the server, from catalog-analyze.php
    let token = null;

    imagePicker.addEventListener('click', async function () {
        const file = await choosePhoto('Image of the new coin');

        if (file) {
            analyze(file);
        }
    });

    [typeField, countryField, yearField].forEach(function (field) {
        field.addEventListener('change', function () {
            updateCommemorative();
            loadSimilarCoins();
        });
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        save();
    });

    updateCommemorative();

    async function analyze(file) {
        setBusy(true);
        showStatus('Reading the coin... this can take up to a minute', 'loading');

        try {
            const photo = await resizePhoto(file, MAX_PHOTO_SIZE);
            imagePreview.src = URL.createObjectURL(photo);
            imagePreview.hidden = false;
            imagePickerText.hidden = true;

            const body = new FormData();
            body.append('photo', photo, 'coin.jpg');

            const data = await requestJson('backend/api/catalog-analyze.php', { method: 'POST', body: body });
            token = data.token;

            if (data.suggestion) {
                fillForm(data.suggestion);
                showStatus('The form was filled in from the image. Check it before saving.', 'success');
            } else {
                showStatus(data.message || 'Fill in the data of the coin.', 'warning');
            }

            loadSimilarCoins();
        } catch (error) {
            showStatus(error.message, 'error');
        } finally {
            setBusy(false);
        }
    }

    function fillForm(suggestion) {
        if (suggestion.type) {
            typeField.value = suggestion.type;
        }

        if (suggestion.country_code && countryField.querySelector('option[value="' + suggestion.country_code + '"]')) {
            countryField.value = suggestion.country_code;
        }

        yearField.value = suggestion.year || '';
        commemorativeField.checked = suggestion.is_commemorative;
        titleField.value = suggestion.title || '';
        updateCommemorative();
    }

    // Only 2 euro coins can be commemorative
    function updateCommemorative() {
        const twoEuro = typeField.value === '2euro';
        commemorativeField.disabled = !twoEuro;
        commemorativeLabel.classList.toggle('disabled', !twoEuro);

        if (!twoEuro) {
            commemorativeField.checked = false;
        }
    }

    async function loadSimilarCoins() {
        if (!countryField.value) {
            similarBox.hidden = true;
            return;
        }

        const query = new URLSearchParams({ type: typeField.value, country: countryField.value, year: yearField.value });

        try {
            const data = await requestJson('backend/api/catalog.php?' + query, {});
            renderSimilarCoins(data.coins);
        } catch (error) {
            similarBox.hidden = true;
        }
    }

    function renderSimilarCoins(coins) {
        const country = countryField.options[countryField.selectedIndex].text;
        const value = typeField.options[typeField.selectedIndex].text;
        const what = country + ' · ' + value + (yearField.value ? ' · ' + yearField.value : '');

        similarList.innerHTML = '';
        similarTitle.textContent = coins.length
            ? 'Already in the catalog (' + what + '): is your coin one of these?'
            : 'Nothing in the catalog yet for ' + what + '.';
        similarBox.classList.toggle('empty', coins.length === 0);

        coins.forEach(function (coin) {
            const link = document.createElement('a');
            link.className = 'similarCoin';
            link.href = 'coin.php?id=' + coin.id;

            const image = document.createElement('img');
            image.src = coin.image;
            image.alt = coin.country + ' ' + coin.label;
            image.loading = 'lazy';

            const label = document.createElement('span');
            label.textContent = coin.label;

            const sub = document.createElement('small');
            sub.textContent = coin.sub;

            link.append(image, label, sub);
            similarList.appendChild(link);
        });

        similarBox.hidden = false;
    }

    async function save() {
        setBusy(true);
        showStatus('Saving...', 'loading');

        try {
            const data = await requestJson('backend/api/catalog.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    token: token,
                    type: typeField.value,
                    country_code: countryField.value,
                    year: yearField.value,
                    is_commemorative: commemorativeField.checked,
                    title: titleField.value
                })
            });

            // The new coin is in the catalog: open its page
            location.href = 'coin.php?id=' + data.id;
        } catch (error) {
            showStatus(error.message, 'error');
            setBusy(false);
        }
    }

    /**
     * Sends a request and returns the JSON answer; throws an Error with the server's message.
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

        if (!response.ok || !data) {
            throw new Error((data && data.message) || 'Something went wrong (HTTP ' + response.status + ')');
        }

        return data;
    }

    function setBusy(busy) {
        imagePicker.disabled = busy;
        saveButton.disabled = busy || !token;
        saveHint.hidden = Boolean(token);
    }

    function showStatus(text, kind) {
        status.textContent = text;
        status.className = 'pageStatus ' + kind;
        status.hidden = false;
    }
})();
