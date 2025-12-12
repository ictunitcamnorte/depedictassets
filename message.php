<?php if (isset($_SESSION['message'])) : ?>
    <div class="alert alert-warning fade show floating-alert text-center" role="alert">
        <?= htmlspecialchars($_SESSION['message']); ?>!    
    </div>

    <style>
        /* Floating alert - top center, rounded, centered text */
        .floating-alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            min-width: 300px;
            max-width: 90%;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            opacity: 0.95;
            text-align: center;      
            display: flex;            
            justify-content: center;
            align-items: center;
        }
    </style>

    <script>
        // Auto-hide after 4 seconds
        setTimeout(() => {
            const alert = document.querySelector('.floating-alert');
            if (alert) {
                alert.classList.remove('show');
                alert.classList.add('hide');
                alert.style.transition = "opacity 0.5s";
                alert.style.opacity = 0;
                setTimeout(() => alert.remove(), 500); // remove after fade
            }
        }, 2000);
    </script>

<?php 
    unset($_SESSION['message']);
endif;
?>