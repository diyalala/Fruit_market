    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <?php if (isset($page_scripts)): ?>
    <?php foreach ((array)$page_scripts as $script): ?>
    <script src="<?= BASE_URL ?>/assets/js/<?= $script ?>"></script>
    <?php endforeach; ?>
    <?php endif; ?>

    <script>
// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
  const flashMessages = document.querySelectorAll('.flash-message');
  flashMessages.forEach(msg => {
    setTimeout(() => {
      msg.style.transition = 'opacity 0.5s';
      msg.style.opacity = '0';
      setTimeout(() => msg.remove(), 500);
    }, 5000);

    const closeBtn = msg.querySelector('.close-flash');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => msg.remove());
    }
  });

  // Password expiry warning
  const expiryWarning = document.querySelector('.password-expiry-warning');
  if (expiryWarning) {
    expiryWarning.style.display = 'block';
  }
});
    </script>
    </body>

    </html>