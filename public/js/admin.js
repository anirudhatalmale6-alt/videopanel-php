/**
 * VideoPanel Admin JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {

    // Confirm delete actions
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            var message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });

    // Form validation - prevent empty required fields
    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var requiredFields = form.querySelectorAll('[required]');
            var isValid = true;
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    field.style.borderColor = '#ef4444';
                    isValid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // Reset border color on input
    document.querySelectorAll('input, textarea, select').forEach(function(field) {
        field.addEventListener('input', function() {
            this.style.borderColor = '';
        });
    });

    // Auto-dismiss flash messages after 5 seconds
    document.querySelectorAll('.flash-message').forEach(function(el) {
        setTimeout(function() {
            el.style.transition = 'opacity 0.3s ease';
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 300);
        }, 5000);
    });

    // Search debounce for admin video search
    var searchInput = document.querySelector('.search-form input[name="q"]');
    if (searchInput) {
        var debounceTimer;
        searchInput.addEventListener('input', function() {
            var input = this;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                // Visual feedback that search is ready
                input.style.borderColor = '#f97316';
                setTimeout(function() {
                    input.style.borderColor = '';
                }, 500);
            }, 500);
        });
    }

    // File input preview
    document.querySelectorAll('input[type="file"][accept="image/*"]').forEach(function(input) {
        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                var fileName = this.files[0].name;
                var fileSize = (this.files[0].size / 1024 / 1024).toFixed(2);
                var info = this.parentElement.querySelector('.file-info');
                if (!info) {
                    info = document.createElement('small');
                    info.className = 'file-info';
                    info.style.color = '#9ca3af';
                    info.style.display = 'block';
                    info.style.marginTop = '4px';
                    this.parentElement.appendChild(info);
                }
                info.textContent = fileName + ' (' + fileSize + ' MB)';
            }
        });
    });

    // Video file info
    document.querySelectorAll('input[type="file"][accept="video/*"]').forEach(function(input) {
        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                var fileName = this.files[0].name;
                var fileSize = this.files[0].size;
                var sizeMB = (fileSize / 1024 / 1024).toFixed(2);
                var sizeText = sizeMB > 1024 ? (fileSize / 1024 / 1024 / 1024).toFixed(2) + ' GB' : sizeMB + ' MB';
                var info = this.parentElement.querySelector('.file-info');
                if (!info) {
                    info = document.createElement('small');
                    info.className = 'file-info';
                    info.style.color = '#9ca3af';
                    info.style.display = 'block';
                    info.style.marginTop = '4px';
                    this.parentElement.appendChild(info);
                }
                info.textContent = fileName + ' (' + sizeText + ')';
            }
        });
    });
});
