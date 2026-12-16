// VAO - page "Nos marques" : la carte "Voir tout" d'un bloc affiche tous ses produits à la place de l'aperçu,
// "Replier" revient à l'aperçu. Un seul bloc déplié à la fois : la page restait très longue sinon (retour client).
(function () {
  var moreButtons = Array.prototype.slice.call(document.querySelectorAll('.gmore[aria-controls]'));

  function zoneOf(btn) { return document.getElementById(btn.getAttribute('aria-controls')); }

  function setOpen(btn, open) {
    var zone = zoneOf(btn);
    if (!zone) return;
    zone.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    var block = btn.closest('.gblock');
    if (block) block.classList.toggle('is-open', open);
  }

  // 120 px : place pour l'en-tête fixe au-dessus du bloc.
  function scrollToBlock(block) {
    window.scrollTo({ top: block.getBoundingClientRect().top + window.pageYOffset - 120, behavior: 'smooth' });
  }

  function open(btn) {
    var block = btn.closest('.gblock');
    var before = block ? block.getBoundingClientRect().top : 0;
    // Les autres blocs se replient : sans compensation, un bloc refermé plus haut ferait sauter la page.
    moreButtons.forEach(function (other) {
      if (other !== btn && other.getAttribute('aria-expanded') === 'true') setOpen(other, false);
    });
    if (block) {
      var shift = block.getBoundingClientRect().top - before;
      if (shift) window.scrollBy({ top: shift, behavior: 'instant' });
    }
    setOpen(btn, true);
    var title = zoneOf(btn) && zoneOf(btn).querySelector('.gblock-all-title');
    if (title) {
      title.setAttribute('tabindex', '-1');
      title.focus({ preventScroll: true });
    }
  }

  moreButtons.forEach(function (btn) {
    btn.addEventListener('click', function () { open(btn); });
  });

  document.querySelectorAll('.gless[data-target]').forEach(function (less) {
    var btn = document.querySelector('.gmore[aria-controls="' + less.getAttribute('data-target') + '"]');
    if (!btn) return;
    less.addEventListener('click', function () {
      setOpen(btn, false);
      var block = btn.closest('.gblock');
      if (block) scrollToBlock(block);
      btn.focus({ preventScroll: true });
    });
  });

  // Arrivée depuis la recherche (#produit-123) : le produit est dans la grille complète, masquée ;
  // on déplie son bloc, puis on centre et met en évidence le produit.
  function reveal() {
    var id = window.location.hash.slice(1);
    if (id.indexOf('produit-') !== 0) return;
    var card = document.getElementById(id);
    if (!card) return;
    var zone = card.closest('.gblock-all');
    if (zone && zone.hidden) {
      var btn = document.querySelector('.gmore[aria-controls="' + zone.id + '"]');
      if (btn) open(btn);
    }
    card.scrollIntoView({ block: 'center' });
    card.classList.remove('is-found');
    void card.offsetWidth;
    card.classList.add('is-found');
  }
  window.addEventListener('hashchange', reveal);
  // Après le chargement des images : avant, leur hauteur inconnue fausse la position.
  if (document.readyState === 'complete') reveal();
  else window.addEventListener('load', reveal);
})();
