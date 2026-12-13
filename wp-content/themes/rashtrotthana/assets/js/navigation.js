document.addEventListener('DOMContentLoaded', function () {
  const button = document.querySelector('.rs-menu-toggle');
  const menu = document.querySelector('.rs-navigation');
  const header = document.querySelector('.rs-site-header');

  if (button && menu) {
    function setNavState(isOpen) {
      menu.classList.toggle('is-open', isOpen);
      button.setAttribute('aria-expanded', String(isOpen));
      button.classList.toggle('is-active', isOpen);
      document.body.classList.toggle('rs-nav-open', isOpen);
    }

    button.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      const isOpen = !menu.classList.contains('is-open');
      setNavState(isOpen);
    });

    // Handle tapping navigation links
    menu.querySelectorAll('.rs-nav-link').forEach(function (link) {
      link.addEventListener('click', function (e) {
        var href = link.getAttribute('href');
        var isLocalAnchor = href && (href.startsWith('#') || (href.includes('#') && href.split('#')[0] === window.location.pathname));
        if (isLocalAnchor) {
          setNavState(false);
        } else {
          // For full page transitions, do not set display:none synchronously
          // so that touch/mobile browsers do not abort the navigation
          button.setAttribute('aria-expanded', 'false');
          button.classList.remove('is-active');
        }
      });
    });

    // Close on click outside
    document.addEventListener('click', function (e) {
      if (menu.classList.contains('is-open') && header && !header.contains(e.target)) {
        setNavState(false);
      }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.classList.contains('is-open')) {
        setNavState(false);
        button.focus();
      }
    });

    // Close when window resized to desktop
    window.addEventListener('resize', function () {
      if (window.innerWidth > 992 && menu.classList.contains('is-open')) {
        setNavState(false);
      }
    }, { passive: true });
  }

  const innerPage = document.querySelector('body:not(.home) main[class$="-page"]');
  if (innerPage && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const revealItems = innerPage.querySelectorAll('section, article, .rs-container > h1, .rs-container > h2');
    const revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.08 });
    revealItems.forEach(function (item, index) {
      var rect = item.getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.95) {
        item.classList.add('rs-page-reveal', 'is-visible');
      } else {
        item.classList.add('rs-page-reveal');
        item.style.setProperty('--reveal-delay', String(Math.min(index * 25, 150)) + 'ms');
        revealObserver.observe(item);
      }
    });
  }

  const slideshow = document.querySelector('.rs-hero-slideshow');
  if (slideshow) {

  const slides = Array.from(slideshow.querySelectorAll('.rs-hero-slide'));
  const dots = Array.from(slideshow.querySelectorAll('.rs-hero-slide-dots button'));
  const interval = Number(slideshow.dataset.slideInterval) || 4500;
  let current = 0;
  let prevIndex = -1;
  let timer = null;
  let cleanupTimeout = null;

  function showSlide(index) {
    const nextIndex = (index + slides.length) % slides.length;
    if (nextIndex === current && prevIndex !== -1) return;

    prevIndex = current;
    current = nextIndex;

    slides.forEach(function (slide, i) {
      if (i === current) {
        slide.classList.remove('is-previous');
        slide.classList.add('is-active');
      } else if (i === prevIndex) {
        slide.classList.remove('is-active');
        slide.classList.add('is-previous');
      } else {
        slide.classList.remove('is-active');
        slide.classList.remove('is-previous');
      }
    });

    dots.forEach(function (dot, dotIndex) {
      const active = dotIndex === current;
      dot.classList.toggle('is-active', active);
      dot.setAttribute('aria-current', active ? 'true' : 'false');
    });

    if (cleanupTimeout) clearTimeout(cleanupTimeout);
    cleanupTimeout = setTimeout(function () {
      slides.forEach(function (slide, i) {
        if (i !== current) {
          slide.classList.remove('is-previous');
        }
      });
    }, 1300);
  }

  function startSlideshow() {
    window.clearInterval(timer);
    timer = window.setInterval(function () {
      showSlide(current + 1);
    }, interval);
  }

  dots.forEach(function (dot, dotIndex) {
    dot.addEventListener('click', function () {
      showSlide(dotIndex);
      startSlideshow();
    });
  });

  slideshow.addEventListener('mouseenter', function () {
    window.clearInterval(timer);
  });
  slideshow.addEventListener('mouseleave', startSlideshow);
  showSlide(0);
  startSlideshow();
  }

  const eventPage = document.querySelector('.rs-events-page');
  if (eventPage) {
    const eventSearch = eventPage.querySelector('.rs-event-search input');
    const eventSearchButton = eventPage.querySelector('.rs-event-search button');
    const eventCategory = eventPage.querySelector('.rs-events-filter select');
    const eventCards = Array.from(eventPage.querySelectorAll('.rs-event-list-card'));
    const filterEvents = function () {
      const query = eventSearch ? eventSearch.value.toLowerCase().trim() : '';
      const category = eventCategory ? eventCategory.value.toLowerCase() : 'all categories';
      eventCards.forEach(function (card) {
        const matchesQuery = !query || card.textContent.toLowerCase().includes(query);
        const matchesCategory = category === 'all categories' || card.textContent.toLowerCase().includes(category);
        card.hidden = !(matchesQuery && matchesCategory);
      });
    };
    if (eventSearch) eventSearch.addEventListener('input', filterEvents);
    if (eventCategory) eventCategory.addEventListener('change', filterEvents);
    if (eventSearchButton) eventSearchButton.addEventListener('click', filterEvents);
  }



  const galleryPage = document.querySelector('.rs-gallery-page');
  if (galleryPage) {
    const photoItems = Array.from(galleryPage.querySelectorAll('.rs-photo-grid .rs-media-item'));
    const loadPhotos = galleryPage.querySelector('.rs-load-photos');
    if (loadPhotos) {
      photoItems.slice(6).forEach(function (item) { item.hidden = true; });
      loadPhotos.hidden = photoItems.length <= 6;
      loadPhotos.addEventListener('click', function () {
        photoItems.forEach(function (item) { item.hidden = false; });
        loadPhotos.hidden = true;
      });
    }
  }

  // Toggle "Show More" / "Show Less" on Yoga Program cards with > 6 batches
  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('.rs-yoga-batches-toggle');
    if (!toggleBtn) return;

    const card = toggleBtn.closest('.rs-yoga-program-card');
    if (!card) return;

    const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
    const nextExpanded = !isExpanded;
    toggleBtn.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');

    card.querySelectorAll('.rs-yoga-batch-extra').forEach(function (row) {
      row.hidden = !nextExpanded;
    });

    const textEl = toggleBtn.querySelector('.rs-yoga-batches-toggle-text');
    if (textEl) {
      const moreLbl = toggleBtn.getAttribute('data-more-label') || 'Show More';
      const lessLbl = toggleBtn.getAttribute('data-less-label') || 'Show Less';
      textEl.textContent = nextExpanded ? lessLbl : moreLbl;
    }
  });
});
