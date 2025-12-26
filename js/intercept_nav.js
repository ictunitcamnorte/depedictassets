/**
 * Navigation Interceptor
 * Prevents accidental navigation when a page is "dirty" (has unsaved changes).
 * Logic:
 * 1. Listen for all clicks on <a> tags.
 * 2. If global isPageDirty() returns true, show a confirmation modal.
 * 3. Only proceed with navigation if user confirms.
 */

document.addEventListener('click', function (e) {
    // Find the closest anchor tag
    const link = e.target.closest('a');

    // If it's a link and has an href and is not just a '#' or javascript:
    if (link && link.href && !link.href.startsWith('javascript:') && !link.getAttribute('href').startsWith('#') && !link.target) {

        // Use existing showCustomModal if available, otherwise check dirty flag
        if (typeof isPageDirty === 'function' && isPageDirty()) {

            // Check if showCustomModal exists (found in asset_add.php and asset_view.php)
            if (typeof showCustomModal === 'function') {
                e.preventDefault();
                const targetUrl = link.href;

                showCustomModal(
                    'Discard Changes?',
                    'You have unsaved changes. Are you sure you want to leave this page?',
                    'Yes, Discard',
                    'btn-danger',
                    function () {
                        // Mark as clean so we don't trigger beforeunload if implemented or intercept again
                        if (typeof markPageClean === 'function') markPageClean();
                        window.location.href = targetUrl;
                    }
                );
            }
        }
    }
});


