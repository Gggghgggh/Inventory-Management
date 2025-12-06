    <!-- Action Buttons -->
    <?php if(basename($_SERVER['PHP_SELF']) == 'dashboard.php'): ?>
    <div class="actions">
        <a href="manage_users.php" class="btn btn-primary"><i class="fas fa-users"></i> Manage Users</a>
        <a href="manage_inventory.php" class="btn btn-primary"><i class="fas fa-boxes"></i> Manage Inventory</a>
        <a href="manage_suppliers.php" class="btn btn-primary"><i class="fas fa-truck"></i> Manage Suppliers</a>
        <a href="view_reports.php" class="btn btn-primary"><i class="fas fa-chart-pie"></i> View Reports</a>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("closed");
    document.getElementById("main").classList.toggle("full");
}

// Confirm before delete
function confirmDelete() {
    return confirm("Are you sure you want to delete this item? This action cannot be undone.");
}

// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.className === 'modal') {
        event.target.style.display = 'none';
    }
}
</script>
</body>
</html>