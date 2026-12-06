<?php
// Closes the layout opened by header.php.
// To show an error pop-up (like the UI design), set $popup = 'Message here'; before including this file.
?>
  </main>
</div>

<?php if (!empty($popup)): ?>
<div class="overlay" id="popupBox">
  <div class="dialog" role="alertdialog" aria-labelledby="popupMsg">
    <div class="icon" aria-hidden="true">!</div>
    <b id="popupMsg"><?= htmlspecialchars($popup) ?></b>
    <button class="btn" type="button" onclick="document.getElementById('popupBox').remove()">OK</button>
  </div>
</div>
<?php endif; ?>
</body>
</html>