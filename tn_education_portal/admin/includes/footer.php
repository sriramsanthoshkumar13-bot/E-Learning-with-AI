        </main>
    </div>
    
    <script>
        // Reveal animations for admin pages
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.reveal').forEach(function(el) {
                el.classList.add('active');
            });
        });

        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
