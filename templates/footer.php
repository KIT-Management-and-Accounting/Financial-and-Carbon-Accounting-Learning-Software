<?php
// ------------------------------------------
// Footer auf Public Pages ausblenden,
// ABER Materialize JS trotzdem laden!
// ------------------------------------------
if (!isset($pageIsPublic)) {
    $pageIsPublic = false;
}

$hideFooter = ($pageIsPublic === true);

// Session starten ist im Footer eigentlich nicht nötig,
// aber wenn du es behalten willst, dann so:
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
?>

<?php if (!$hideFooter): ?>
<footer style="
    background: rgba(255,255,255,0.4);
    backdrop-filter: blur(8px);
    padding: 18px 0;
    text-align: center;
    color: #009682;
    font-size: 0.95rem;
    width: 100%;
    border-top: 1px solid rgba(0,0,0,0.05);
">
    © <?php echo date('Y'); ?> KIT Financial Accounting.
</footer>
<?php endif; ?>

<!-- Materialize JS: MUSS auch auf Login/Register geladen werden -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

  // Sidenav nur initialisieren, wenn vorhanden
  var elems = document.querySelectorAll('.sidenav');
  if (window.M && elems.length) {
    M.Sidenav.init(elems);
  }

  // WICHTIG: Materialize Labels richtig setzen (Login/Register/Autofill)
  if (window.M && typeof M.updateTextFields === "function") {
    M.updateTextFields();
  }

});
</script>

</body>
</html>
