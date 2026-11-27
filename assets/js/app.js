document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (ev) {
    if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
  });
});
setTimeout(function () {
  var f = document.querySelector('.flash');
  if (f) { f.style.transition = 'opacity .5s'; f.style.opacity = 0; setTimeout(function () { f.remove(); }, 600); }
}, 5000);
