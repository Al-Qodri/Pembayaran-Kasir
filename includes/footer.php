</div> <footer style="text-align: center; padding: 20px; color: #999; font-size: 12px; margin-top: auto;">
        &copy; <?php echo date('Y'); ?> Sistem Kasir Pro - Built with PHP
    </footer>

    <script>
        // --- LOGIKA LOADING ANIMATION ---
        window.addEventListener("load", function() {
            const preloader = document.getElementById('preloader');
            const body = document.body;

            // Beri sedikit delay agar animasi terlihat halus (opsional 500ms)
            setTimeout(function() {
                if (preloader) {
                    preloader.style.opacity = '0';
                    preloader.style.visibility = 'hidden';
                    body.classList.remove('loading'); // Kembalikan scrollbar
                }
            }, 500);
        });

        // --- LOGIKA SIDEBAR ---
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');

            if (sidebar.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = 'auto';
            }
        }
    </script>
</body>
</html>