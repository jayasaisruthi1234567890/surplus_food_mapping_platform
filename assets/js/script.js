// assets/js/script.js
$(document).ready(function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Form validation
    $('form').on('submit', function(e) {
        let isValid = true;
        $(this).find('[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });
    
    // Confirm delete
    $('.delete-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // Image preview
    $('#food_image').on('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#image-preview').attr('src', e.target.result).show();
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Search functionality
    $('#search-input').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.searchable-item').each(function() {
            const text = $(this).text().toLowerCase();
            if (text.indexOf(searchTerm) === -1) {
                $(this).hide();
            } else {
                $(this).show();
            }
        });
    });
    
    // Load notifications
    if ($('#notifications-list').length) {
        loadNotifications();
    }
});

function loadNotifications() {
    $.ajax({
        url: '../api/get-notifications.php',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const notifications = response.data;
                const list = $('#notifications-list');
                const count = $('#notification-count');
                
                list.empty();
                if (notifications.length === 0) {
                    list.append('<div class="text-center p-3">No notifications</div>');
                } else {
                    notifications.forEach(function(notification) {
                        const item = $('<div>')
                            .addClass('notification-item')
                            .addClass(notification.is_read ? '' : 'unread')
                            .html(`
                                <div class="notification-title">${notification.title}</div>
                                <div class="notification-message">${notification.message}</div>
                                <small class="text-muted">${new Date(notification.created_at).toLocaleString()}</small>
                            `);
                        list.append(item);
                    });
                }
                
                const unreadCount = notifications.filter(n => !n.is_read).length;
                if (unreadCount > 0) {
                    count.text(unreadCount).show();
                } else {
                    count.hide();
                }
            }
        }
    });
}

function markNotificationRead(id) {
    $.ajax({
        url: '../api/mark-notification-read.php',
        method: 'POST',
        data: { id: id },
        success: function(response) {
            if (response.success) {
                loadNotifications();
            }
        }
    });
}