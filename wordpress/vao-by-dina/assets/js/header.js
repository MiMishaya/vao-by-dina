// VAO - comportements de l'en-tête (le HTML est généré par header.php).
(function () {
  var burger = document.getElementById('burger');
  var nav = document.getElementById('site-nav');
  if (burger && nav) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('nav-open', open);
    });
  }

  // Sous-menus sur mobile (sur grand écran ils s'ouvrent au survol, en CSS).
  document.querySelectorAll('.nav-sub-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      var sub = toggle.nextElementSibling;
      var open = sub.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  var search = document.getElementById('site-search');
  var searchToggle = document.getElementById('search-toggle');
  var searchInput = document.getElementById('search-input');
  if (search && searchToggle && searchInput) {
    searchToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      // Champ déjà ouvert et rempli : le bouton lance la recherche.
      if (search.classList.contains('open') && searchInput.value.trim() !== '') {
        search.submit();
        return;
      }
      var open = search.classList.toggle('open');
      searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        searchInput.focus();
      }
    });
    document.addEventListener('click', function (e) {
      if (!search.contains(e.target)) {
        search.classList.remove('open');
        searchToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // En-tête toujours visible (retour client), compacté une fois la page défilée ; bouton « retour en haut ».
  var header = document.querySelector('.site-header');
  var toTop = document.getElementById('to-top');
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ticking = false;

  function onScroll() {
    var y = window.scrollY;
    // Seuils différents à l'aller et au retour : sans cet écart, le changement de hauteur de l'en-tête
    // pouvait faire osciller la classe autour de la limite.
    if (header) {
      if (y > 80) header.classList.add('is-scrolled');
      else if (y < 20) header.classList.remove('is-scrolled');
    }
    if (toTop) toTop.classList.toggle('visible', y > 600);
    ticking = false;
  }
  window.addEventListener('scroll', function () {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(onScroll);
    }
  }, { passive: true });
  onScroll();

  if (toTop) {
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    });
  }
})();
