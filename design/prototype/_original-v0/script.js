/* ============================================
   THE PASHMINA STUDIO - ANIMATIONS & INTERACTIONS
   ============================================ */

document.addEventListener('DOMContentLoaded', () => {

  // --- NAV: scroll shrink + mobile toggle ---
  const nav = document.getElementById('nav');
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.querySelector('.nav-links');

  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 60);
  }, { passive: true });

  if (navToggle) {
    navToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
  }

  // --- HERO: parallax fade-out on scroll ---
  const hero = document.getElementById('hero');
  const parallaxEls = document.querySelectorAll('.anim-parallax');

  function updateHeroParallax() {
    const scrollY = window.scrollY;
    const heroH = hero ? hero.offsetHeight : 800;
    const progress = Math.min(scrollY / heroH, 1);

    parallaxEls.forEach(el => {
      const speed = parseFloat(el.dataset.speed) || 0.2;
      el.style.transform = `translateY(${scrollY * speed}px)`;
      el.style.opacity = Math.max(0, 1 - progress * 1.4);
    });
  }

  window.addEventListener('scroll', updateHeroParallax, { passive: true });

  // --- SCROLL REVEAL: IntersectionObserver ---
  const reveals = document.querySelectorAll('.reveal');

  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const delay = parseFloat(entry.target.dataset.delay) || 0;
        setTimeout(() => {
          entry.target.classList.add('visible');
        }, delay * 1000);
        revealObserver.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.1,
    rootMargin: '0px 0px -60px 0px'
  });

  reveals.forEach(el => revealObserver.observe(el));

  // --- WORD-BY-WORD REVEAL ---
  const wordEls = document.querySelectorAll('.word-reveal');

  wordEls.forEach(heading => {
    const text = heading.textContent.trim();
    heading.innerHTML = '';

    text.split(/\s+/).forEach((word, i) => {
      const span = document.createElement('span');
      span.className = 'word';
      span.style.transitionDelay = `${i * 0.08}s`;
      span.textContent = word + ' ';
      heading.appendChild(span);
    });

    const wordObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.querySelectorAll('.word').forEach(w => w.classList.add('show'));
          wordObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.3 });

    wordObserver.observe(heading);
  });

  // --- COUNTER ANIMATION ---
  const counters = document.querySelectorAll('.counter[data-target]');

  const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const el = entry.target;
        const target = parseInt(el.dataset.target, 10);
        const suffix = el.dataset.suffix || '';
        const duration = 2000;
        const startTime = performance.now();

        counterObserver.unobserve(el);

        function step(now) {
          const elapsed = now - startTime;
          const progress = Math.min(elapsed / duration, 1);
          // Cubic ease-out
          const eased = 1 - Math.pow(1 - progress, 3);
          const current = Math.round(eased * target);
          el.textContent = current + suffix;
          if (progress < 1) requestAnimationFrame(step);
        }

        requestAnimationFrame(step);
      }
    });
  }, { threshold: 0.5 });

  counters.forEach(el => counterObserver.observe(el));

  // --- SMOOTH SCROLL for anchor links ---
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
      const target = document.querySelector(anchor.getAttribute('href'));
      if (target) {
        e.preventDefault();
        // Close mobile nav
        if (navLinks) navLinks.classList.remove('open');
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

});
