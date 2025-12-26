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

<?php
// Determine which page to load in the iframe
$iframeSrc = 'i_connection_main.php'; // Default

if (isset($_GET['page']) && $_GET['page'] === 'view' && isset($_GET['id'])) {
    // If viewing a specific internet connection (if implemented later)
    $iframeSrc = 'i_connection_view.php?id=' . urlencode($_GET['id']) . '&origin=dashboard';
} elseif (!empty($_SERVER['QUERY_STRING'])) {
    // Pass through other query params (filters, etc.)
    $iframeSrc .= '?' . $_SERVER['QUERY_STRING'];
}
?>

<iframe id="connectionFrame" src="<?= htmlspecialchars($iframeSrc) ?>" 
        style="width: 100%; height: 100%; border: none; display: block;">
</iframe>

<script>
    const iframe = document.getElementById('connectionFrame');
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
