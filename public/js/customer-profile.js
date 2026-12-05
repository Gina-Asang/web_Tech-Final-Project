// Preview a chosen picture locally before upload; the server still validates
// the actual file type and size when the profile form is submitted.
document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('profilePhotoInput');
    const preview = document.getElementById('profilePhotoPreview');
    const fallback = document.getElementById('profilePhotoFallback');
    const removeCheckbox = document.getElementById('removeProfilePhoto');

    if (!fileInput || !preview || !fallback) {
        return;
    }

    let previewObjectUrl = null;

    fileInput.addEventListener('change', function () {
        const selectedFile = fileInput.files && fileInput.files[0];
        if (!selectedFile) {
            return;
        }

        if (removeCheckbox) {
            removeCheckbox.checked = false;
        }

        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
        }

        previewObjectUrl = URL.createObjectURL(selectedFile);
        preview.src = previewObjectUrl;
        preview.classList.remove('d-none');
        fallback.classList.add('d-none');
    });

    if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function () {
            if (removeCheckbox.checked && !fileInput.files.length) {
                preview.classList.add('d-none');
                fallback.classList.remove('d-none');
            } else if (!removeCheckbox.checked && !fileInput.files.length) {
                const savedPhoto = preview.dataset.savedPhoto;
                if (savedPhoto) {
                    preview.src = savedPhoto;
                    preview.classList.remove('d-none');
                    fallback.classList.add('d-none');
                }
            }
        });
    }
});
