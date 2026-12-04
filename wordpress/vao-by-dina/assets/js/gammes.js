// VAO - page "Nos marques" : le bouton "+" déplie les produits suivants de la gamme, "Replier" (en bas) les referme.
// Une seule zone dépliée à la fois : la page restait très longue quand on en ouvrait plusieurs (retour client).
(function () {
  var plusButtons = Array.prototype.slice.call(document.querySelectorAll('.row-plus[aria-controls]'));

  function zoneOf(btn) { return document.getElementById(btn.getAttribute('aria-controls')); }

  function setOpen(btn, open) {
    var extra = zoneOf(btn);
    if (!extra) return;
    extra.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  // Referme les autres zones d'un coup (sans animation) en gardant le bouton cliqué au même endroit de l'écran :
  // sinon, une zone refermée plus haut ferait sauter la page.
  function closeOthers(current) {
    var before = current.getBoundingClientRect().top;
    var closed = false;
    plusButtons.forEach(function (btn) {
      if (btn === current || btn.getAttribute('aria-expanded') !== 'true') return;
      var extra = zoneOf(btn);
      if (!extra) return;
      extra.style.transition = 'none';
      setOpen(btn, false);
      void extra.offsetHeight;
      extra.style.transition = '';
      closed = true;
    });
    if (!closed) return;
    var shift = current.getBoundingClientRect().top - before;
    if (shift) window.scrollBy({ top: shift, behavior: 'instant' });
  }

  plusButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      if (open) closeOthers(btn);
      setOpen(btn, open);
    });
  });

  // "Replier" : referme et ramène sur la rangée du "+" (le contenu replié est en dessous, sa position ne bouge pas).
  document.querySelectorAll('.row-less[data-target]').forEach(function (less) {
    var btn = document.querySelector('.row-plus[aria-controls="' + less.getAttribute('data-target') + '"]');
    if (!btn) return;
    less.addEventListener('click', function () {
      setOpen(btn, false);
      var row = btn.closest('.prod-row') || btn;
      // 120 px : place pour l'en-tête fixe et le titre de couleur au-dessus de la rangée.
      window.scrollTo({ top: row.getBoundingClientRect().top + window.pageYOffset - 120, behavior: 'smooth' });
      btn.focus({ preventScroll: true });
    });
  });
})();

// Arrivée depuis la recherche (#produit-123) : le produit peut être dans une rangée repliée, où le navigateur
// ne sait pas défiler ; on la déplie, puis on centre et met en évidence le produit une fois l'ouverture finie.
(function () {
  function reveal() {
    var id = window.location.hash.slice(1);
    if (id.indexOf('produit-') !== 0) return;
    var card = document.getElementById(id);
    if (!card) return;
    var extra = card.closest('.extra-rows');
    var delay = 0;
    if (extra && !extra.classList.contains('open')) {
      var btn = document.querySelector('.row-plus[aria-controls="' + extra.id + '"]');
      if (btn) btn.click();
      delay = 400; // durée du dépliage (gammes.css : 0,35 s)
    }
    setTimeout(function () {
      card.scrollIntoView({ block: 'center' });
      card.classList.remove('is-found');
      void card.offsetWidth;
      card.classList.add('is-found');
    }, delay);
  }
  window.addEventListener('hashchange', reveal);
  // Après le chargement des images : avant, leur hauteur inconnue fausse la position.
  if (document.readyState === 'complete') reveal();
  else window.addEventListener('load', reveal);
})();
