    </div> <!-- Close container -->

    <!-- Footer -->
    <footer class="footer py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-city"></i> Juba Smart City Portal</h5>
                    <p class="text-muted">
                        A digital platform for citizens to report municipal issues and track their resolution.
                    </p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): ?>
                            <!-- Admin-specific quick links -->
                            <li><a href="<?php echo SITE_URL; ?>admin/admin_dashboard.php" class="text-light">Dashboard</a></li>
                            <li><a href="<?php echo SITE_URL; ?>admin/manage_requests.php" class="text-light">Manage Requests</a></li>
                            <li><a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="text-light">Manage Users</a></li>
                            <li><a href="<?php echo SITE_URL; ?>admin/reports.php" class="text-light">Reports</a></li>
                            <li><a href="<?php echo SITE_URL; ?>admin/settings.php" class="text-light">Settings</a></li>
                        <?php else: ?>
                            <!-- User/Guest quick links -->
                            <li><a href="<?php echo SITE_URL; ?>index.php" class="text-light">Home</a></li>
                            <li><a href="<?php echo SITE_URL; ?>pages/submit_request.php" class="text-light">Submit Request</a></li>
                            <li><a href="<?php echo SITE_URL; ?>pages/view_requests.php" class="text-light">View Requests</a></li>
                            <li><a href="#" class="text-light">Contact Us</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact Information</h5>
                    <ul class="list-unstyled text-light">
                        <li><i class="fas fa-map-marker-alt me-2"></i> Juba City Council, South Sudan</li>
                        <li><i class="fas fa-phone me-2"></i> +211 912 345 678</li>
                        <li><i class="fas fa-envelope me-2"></i> info@jubacity.gov.ss</li>
                    </ul>
                </div>
            </div>
            <hr class="bg-light">
            <div class="text-center">
                <p class="mb-0">
                    &copy; <?php echo date('Y'); ?> University of Juba - College of Computer Science and IT. 
                    Final Year Project - Smart City Service Request Portal.
                </p>
                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): ?>
                    <small class="text-muted">Admin Panel v1.0</small>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>assets/js/script.js"></script>
    
    <script>
        // Auto-dismiss alerts
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
    </script>
</body>
</html>