document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  var revealTargets = document.querySelectorAll(
    '.storefront-hero, .catalog-shell, .products .card, .hero, .section-title, .card-form'
  );

  revealTargets.forEach(function (el) {
    el.classList.add('reveal');
  });

  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('in-view');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.15 }
    );

    revealTargets.forEach(function (el) {
      observer.observe(el);
    });
  } else {
    revealTargets.forEach(function (el) {
      el.classList.add('in-view');
    });
  }

  var heroSlider = document.querySelector('[data-hero-slider]');
  if (heroSlider) {
    var slides = Array.prototype.slice.call(heroSlider.querySelectorAll('[data-slide]'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('[data-dot]'));
    var current = 0;
    var timer = null;

    function showSlide(index) {
      if (!slides.length) {
        return;
      }
      current = (index + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        slide.classList.toggle('active', i === current);
      });
      dots.forEach(function (dot, i) {
        dot.classList.toggle('active', i === current);
      });
    }

    function nextSlide() {
      showSlide(current + 1);
    }

    function startAuto() {
      stopAuto();
      timer = setInterval(nextSlide, 3000);
    }

    function stopAuto() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-dot') || '0', 10);
        showSlide(idx);
        startAuto();
      });
    });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        stopAuto();
      } else {
        startAuto();
      }
    });

    if (slides[0]) {
      slides[0].classList.add('no-transition');
      setTimeout(function () {
        slides[0].classList.remove('no-transition');
      }, 900);
    }

    showSlide(0);
    startAuto();
  }

  var menuToggle = document.querySelector('[data-menu-toggle]');
  var menuBackdrop = document.querySelector('[data-menu-backdrop]');
  var menuPanel = document.querySelector('[data-menu-panel]');

  if (menuToggle && menuPanel) {
    function setMenu(open) {
      document.body.classList.toggle('menu-open', open);
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    menuToggle.addEventListener('click', function () {
      var open = !document.body.classList.contains('menu-open');
      setMenu(open);
    });

    if (menuBackdrop) {
      menuBackdrop.addEventListener('click', function () {
        setMenu(false);
      });
    }

    menuPanel.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 900px)').matches) {
          setMenu(false);
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        setMenu(false);
      }
    });
  }

  var searchForm = document.querySelector('[data-search-form]');
  var searchToggle = document.querySelector('[data-search-toggle]');
  if (searchForm && searchToggle) {
    var input = searchForm.querySelector('input[name="q"]');
    var isDesktop = window.matchMedia('(min-width: 901px)');

    searchToggle.addEventListener('click', function () {
      if (!isDesktop.matches) {
        return;
      }
      var open = searchForm.classList.toggle('open');
      if (open && input) {
        input.focus();
      }
    });

    searchForm.addEventListener('submit', function (e) {
      if (!isDesktop.matches) {
        return;
      }
      var open = searchForm.classList.contains('open');
      if (!open) {
        e.preventDefault();
        searchForm.classList.add('open');
        if (input) {
          input.focus();
        }
        return;
      }
      if (input && input.value.trim() === '') {
        e.preventDefault();
        input.focus();
      }
    });

    document.addEventListener('click', function (e) {
      if (!isDesktop.matches) {
        return;
      }
      if (!searchForm.contains(e.target)) {
        searchForm.classList.remove('open');
      }
    });
  }
});
