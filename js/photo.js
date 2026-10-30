/**
 * Shared by the pages that upload photos (identify.html, coin.php).
 * Contains resizePhoto() and choosePhoto().
 *
 * Shrinks a photo so its longest side is at most maxSize pixels and returns it as a JPEG Blob.
 * Phone photos are often 4000px / 5 MB: this makes the upload much faster.
 */
function resizePhoto(file, maxSize) {
    return new Promise(function (resolve, reject) {
        const image = new Image();
        const url = URL.createObjectURL(file);

        image.onload = function () {
            const scale = Math.min(1, maxSize / Math.max(image.naturalWidth, image.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.naturalWidth * scale);
            canvas.height = Math.round(image.naturalHeight * scale);
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);

            canvas.toBlob(function (blob) {
                blob ? resolve(blob) : reject(new Error('Could not process the photo'));
            }, 'image/jpeg', 0.85);
        };

        image.onerror = function () {
            URL.revokeObjectURL(url);
            reject(new Error('This file is not an image'));
        };

        image.src = url;
    });
}

/**
 * Asks where the photo should come from (camera or gallery) in a pop-up
 * and resolves with the chosen File, or with null when the user cancels.
 *
 *     const file = await choosePhoto('Replace photo');
 *
 * The pop-up is built once and reused. Its style is in style/photo-dialog.css.
 */
const choosePhoto = (function () {
    let dialog = null;
    let finish = null;

    // The only difference between the two inputs is "capture":
    // with it phones open the camera, without it the gallery / file picker
    function createOption(text, iconClass, useCamera) {
        const option = document.createElement('label');
        option.className = 'dialogOption';
        option.tabIndex = 0;

        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.hidden = true;

        if (useCamera) {
            input.setAttribute('capture', 'environment');
        }

        const icon = document.createElement('span');
        icon.className = iconClass;
        icon.setAttribute('aria-hidden', 'true');

        option.append(input, icon, text);

        input.addEventListener('change', function () {
            const file = input.files[0] || null;
            input.value = '';

            if (file) {
                done(file);
            }
        });

        // Enter / Space open the option for keyboard users
        option.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                input.click();
            }
        });

        return option;
    }

    function createDialog() {
        dialog = document.createElement('dialog');
        dialog.className = 'photoDialog';
        dialog.setAttribute('aria-labelledby', 'photoDialogTitle');

        const title = document.createElement('h2');
        title.id = 'photoDialogTitle';

        const question = document.createElement('p');
        question.textContent = 'Where should the photo come from?';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'dialogCancel';
        cancel.textContent = 'Cancel';
        cancel.addEventListener('click', function () {
            done(null);
        });

        dialog.append(
            title,
            question,
            createOption('Take a new photo', 'navCameraIcon', true),
            createOption('Choose from gallery', 'galleryIcon', false),
            cancel
        );

        // A click on the dark background (outside the box) cancels too
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                done(null);
            }
        });

        // Escape closes the dialog by itself: treat it as cancel
        dialog.addEventListener('close', function () {
            done(null);
        });

        document.body.appendChild(dialog);
    }

    function done(file) {
        if (!finish) {
            return;
        }

        const resolve = finish;
        finish = null;

        if (dialog.open) {
            dialog.close();
        }

        resolve(file);
    }

    return function (titleText) {
        if (!dialog) {
            createDialog();
        }

        dialog.querySelector('h2').textContent = titleText;
        dialog.showModal();

        return new Promise(function (resolve) {
            finish = resolve;
        });
    };
})();
