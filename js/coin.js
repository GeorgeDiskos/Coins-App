/**
 * Coin page buttons: add the coin (with a photo, required), replace my photo, remove the coin.
 * After each change the page is reloaded, so it always shows what is in the database.
 *
 * Needs js/photo.js (resizePhoto, choosePhoto) to be loaded first.
 */
(function () {
    const page = document.getElementById('coinPage');

    if (!page) {
        return;
    }

    const catalogId = page.dataset.catalogId;
    const name = page.dataset.name;
    const statusBox = document.getElementById('pageStatus');
    const replacePhotoButton = document.getElementById('replacePhotoButton');
    const addPhotoInput = document.getElementById('addPhotoInput');
    const removeButton = document.getElementById('removeButton');
    const deleteFromCatalogButton = document.getElementById('deleteFromCatalogButton');

    // Longest side of the uploaded photo
    const MAX_PHOTO_SIZE = 1280;

    if (addPhotoInput) {
        addPhotoInput.addEventListener('change', function () {
            const file = addPhotoInput.files[0];

            if (!file) {
                return;
            }

            run('Adding...', async function () {
                return send('backend/api/collection.php', {
                    method: 'POST',
                    body: await photoForm(file)
                }, [409]);
            });
        });
    }

    // Only for coins I added to the catalog myself, e.g. by mistake
    if (deleteFromCatalogButton) {
        deleteFromCatalogButton.addEventListener('click', function () {
            if (!confirm('Delete ' + name + ' from the catalog?\nUse this only for a coin added by mistake.')) {
                return;
            }

            run('Deleting...', function () {
                return send('backend/api/catalog.php?id=' + encodeURIComponent(catalogId), { method: 'DELETE' });
            }, page.dataset.backLink);
        });
    }

    if (removeButton) {
        removeButton.addEventListener('click', function () {
            if (!confirm('Remove ' + name + ' from your collection?\nIf you took a photo of it, the photo will be deleted too.')) {
                return;
            }

            run('Removing...', function () {
                return send('backend/api/collection.php?catalog_id=' + encodeURIComponent(catalogId), {
                    method: 'DELETE'
                }, [404]);
            });
        });
    }

    // "Replace photo" asks: new photo from the camera, or one from the gallery
    if (replacePhotoButton) {
        replacePhotoButton.addEventListener('click', async function () {
            const file = await choosePhoto('Replace photo');

            if (!file) {
                return;
            }

            run('Uploading photo...', async function () {
                return send('backend/api/photo.php', { method: 'POST', body: await photoForm(file) });
            });
        });
    }

    // Form with this coin's id and the resized photo
    async function photoForm(file) {
        const form = new FormData();
        form.append('catalog_id', catalogId);
        form.append('photo', await resizePhoto(file, MAX_PHOTO_SIZE), 'coin.jpg');
        return form;
    }

    /**
     * Shows a waiting message, runs the action and, when it worked, reloads the page
     * (or opens nextUrl, e.g. when the coin itself was deleted).
     */
    async function run(message, action, nextUrl) {
        setButtonsDisabled(true);
        showStatus(message, false);

        try {
            await action();

            if (nextUrl) {
                location.href = nextUrl;
            } else {
                location.reload();
            }
        } catch (error) {
            setButtonsDisabled(false);
            showStatus(error.message, true);
        }
    }

    /**
     * Sends a request; throws an Error with the server's message unless the answer
     * is OK or one of the accepted statuses (e.g. 409 "already owned" when adding).
     */
    async function send(url, options, acceptedStatuses) {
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

        if (response.ok || (acceptedStatuses || []).includes(response.status)) {
            return;
        }

        const data = await response.json().catch(function () {
            return null;
        });

        throw new Error((data && data.message) || 'Something went wrong (HTTP ' + response.status + ')');
    }

    function setButtonsDisabled(disabled) {
        document.querySelectorAll('.coinPage button, .coinPage input').forEach(function (element) {
            element.disabled = disabled;
        });
    }

    function showStatus(text, isError) {
        statusBox.textContent = text;
        statusBox.className = 'pageStatus' + (isError ? ' error' : '');
        statusBox.hidden = false;
    }
})();
