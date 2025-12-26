<?php 
require 'includes/session.php';
require 'includes/header.php';
?>

<style>
    /* Render full height without padding for the iframe */
    body {
        overflow: hidden; /* Prevent double scrollbars */
    }
    .main-content {
        padding: 0 !important;
        /* Let header.php handle width/margin so sidebar collapse works */
        height: 100vh;
        overflow: hidden;
    }
    .container-fluid {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: none !important;
        height: 100%;
    }
</style>

<iframe src="profile_content.php" 
        style="width: 100%; height: 100%; border: none; display: block;" 
        id="profileIframe"
        name="profileIframe">
</iframe>

<script>
    const iframe = document.getElementById('profileIframe');
    iframe.onload = function() {
        try {
            const doc = iframe.contentDocument || iframe.contentWindow.document;
            const style = doc.createElement('style');
            style.textContent = `
                .container, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
                    max-width: 100% !important;
                    width: 100% !important;
                    padding-left: 15px !important;
                    padding-top: 25px !important;
                    padding-right: 15px !important;
                    margin: 0 !important;
                }
                body {
                    background-color: transparent !important; /* optional integration tweak */
                }
            `;
            doc.head.appendChild(style);
        } catch (e) {
            console.error("Could not inject styles into iframe (likely cross-origin restriction):", e);
        }
    };
</script>

<?php require 'includes/footer.php'; ?>
