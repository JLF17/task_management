<script>
// Auto-refresh online status every 30 seconds
function updateOnlineStatus() {
    fetch('online_status.php')
        .then(response => response.json())
        .then(data => {
            data.forEach(user => {
                const badge = document.querySelector(`#user-${user.id} .status-badge`);
                if (badge) {
                    if (user.is_online == 1) {
                        badge.classList.remove('bg-secondary');
                        badge.classList.add('bg-success');
                        badge.textContent = "● Online";
                    } else {
                        badge.classList.remove('bg-success');
                        badge.classList.add('bg-secondary');
                        badge.textContent = "● Offline";
                    }
                }
            });
        });
}

// Run immediately, then every 30s
updateOnlineStatus();
setInterval(updateOnlineStatus, 30000);
</script>
