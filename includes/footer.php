        </div> <!-- End Content -->
    </div> <!-- End Wrapper -->
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Universal script for handling AJAX actions if needed
        async function postData(url = '', data = {}) {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            return response.json();
        }
    </script>
</body>
</html>

