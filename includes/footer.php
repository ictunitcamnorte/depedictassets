    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
      // Prevent tooltip if sidebar is not collapsed
      tooltipTriggerEl.addEventListener('show.bs.tooltip', function (e) {
          if (!document.getElementById('sidebar').classList.contains('collapsed')) {
              e.preventDefault();
          }
      });
      return new bootstrap.Tooltip(tooltipTriggerEl)
    })

    const sidebar = document.getElementById('sidebar');
    const topbar = document.getElementById('topbar');
    const main = document.getElementById('mainContent');

    const toggleBtn = document.getElementById('sidebarToggleInside');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(){
            sidebar.classList.toggle('collapsed');
            if(topbar) topbar.classList.toggle('collapsed');
            main.classList.toggle('collapsed');
            
            // Save state to localStorage
            localStorage.setItem('sidebarState', sidebar.classList.contains('collapsed'));
        });
    }
})();

function confirmLogout() {
    const logoutModal = new bootstrap.Modal(document.getElementById('logoutConfirmationModal'));
    logoutModal.show();
}
</script>

<!-- Logout Confirmation Modal -->
<div class="modal fade" id="logoutConfirmationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center" style="border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
      <div class="modal-body p-4">
        <div class="mb-3">
            <i class="bi bi-exclamation-circle text-warning" style="font-size: 3rem;"></i>
        </div>
        <h5 class="mb-3">Are you sure you want to log out?</h5>
        <p class="text-muted mb-4">You will need to log back in to access your dashboard.</p>
        <div class="d-flex justify-content-center gap-2 mt-4">
            <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Cancel</button>
            <a href="logout.php" class="btn btn-danger px-4 rounded-pill">Yes, Log Out</a>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
