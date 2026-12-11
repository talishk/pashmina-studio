/**
 * @file
 * The Pashmina Studio — motion & interactions.
 *
 * GSAP + ScrollTrigger + Lenis come from the pashmina/vendor.motion library.
 * Without them, or with prefers-reduced-motion, the page stays fully usable
 * and static (see the inline bootstrap in html.html.twig).
 */

((Drupal, once) => {
  'use strict';

  /**
   * Site motion: preloader, smooth scroll, scroll-triggered reveals, cursor.
   *
   * Runs once per page on <html>. Every section is optional, so inner pages
   * without the hero/collection/etc. get only what applies to them.
   */
  Drupal.behaviors.pashminaMotion = {
    attach(context) {
      once('pashmina-motion', 'html', context).forEach(init);
    },
  };

  function init() {
    const root = document.documentElement;
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';
    const motion = hasGsap && !reduceMotion && root.classList.contains('motion');

    window.__psReady = true;
    let lenis = null;

    if (!motion) root.classList.remove('motion', 'is-loading');

    /* ---------- Always-on behaviour ---------- */
    initNav();
    initMenu();
    initForm();
    initAnchors();

    if (!motion) return;

    /* ---------- Motion ---------- */
    try {
      gsap.registerPlugin(ScrollTrigger);
      if ($('.preloader')) {
        // The intro choreography assumes the page starts at the top.
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        window.scrollTo(0, 0);
      }

      lenis = initLenis();
      initIntro();
      initHeroScroll();
      initMarquee();
      initCollection();   // creates the pin first so later triggers account for its spacing
      initReveals();
      initExchange();
      initFooter();
      initMagnetic();
      initEmblemTilt();
      initCursor();

      const refresh = () => ScrollTrigger.refresh();
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(refresh);
      window.addEventListener('load', refresh);
    } catch (err) {
      // Fail safe: never leave the visitor behind a preloader or with hidden content.
      console.error('[Pashmina] motion disabled:', err);
      ScrollTrigger.getAll().forEach(t => t.kill());
      if (lenis) lenis.destroy();
      gsap.set($$('[style]'), { clearProps: 'all' });
      root.classList.remove('motion', 'is-loading', 'has-cursor');
      const pl = $('.preloader');
      if (pl) pl.remove();
    }

    /* =======================================================
       Helpers
       ======================================================= */

    /** Split a heading into masked words; keeps inline elements (e.g. <em>) intact. */
    function splitWords(el) {
      el.setAttribute('aria-label', el.textContent.trim().replace(/\s+/g, ' '));
      const nodes = Array.from(el.childNodes);
      const inners = [];
      el.textContent = '';
      const add = (content) => {
        const outer = document.createElement('span');
        outer.className = 'w';
        outer.setAttribute('aria-hidden', 'true');
        const inner = document.createElement('span');
        inner.className = 'wi';
        if (typeof content === 'string') inner.textContent = content;
        else inner.appendChild(content);
        outer.appendChild(inner);
        el.appendChild(outer);
        inners.push(inner);
      };
      nodes.forEach(node => {
        if (node.nodeType === Node.TEXT_NODE) {
          node.textContent.split(/(\s+)/).forEach(part => {
            if (!part) return;
            if (/^\s+$/.test(part)) el.appendChild(document.createTextNode(' '));
            else add(part);
          });
        } else if (node.nodeType === Node.ELEMENT_NODE) {
          add(node);
        }
      });
      return inners;
    }

    /** Split an element's text into characters. */
    function splitChars(el) {
      const text = el.textContent;
      el.textContent = '';
      return Array.from(text).map(c => {
        const s = document.createElement('span');
        s.className = 'ch';
        s.textContent = c === ' ' ? ' ' : c;
        el.appendChild(s);
        return s;
      });
    }

    /* =======================================================
       Nav, menu, anchors, form
       ======================================================= */

    function initNav() {
      const nav = $('#nav');
      if (!nav) return;
      let lastY = window.scrollY;
      const onScroll = () => {
        const y = window.scrollY;
        nav.classList.toggle('is-solid', y > 40);
        if (Math.abs(y - lastY) > 4) {
          const goingDown = y > lastY;
          const menuOpen = root.classList.contains('menu-open');
          nav.classList.toggle('is-hidden', !menuOpen && goingDown && y > window.innerHeight * 0.6);
          lastY = y;
        }
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    }

    function setMenu(open) {
      const btn = $('#navToggle');
      const menu = $('#menu');
      if (!btn || !menu) return;
      root.classList.toggle('menu-open', open);
      btn.setAttribute('aria-expanded', String(open));
      btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      menu.setAttribute('aria-hidden', String(!open));
      if (lenis) open ? lenis.stop() : lenis.start();
      if (open) {
        const first = $('a', menu);
        if (first) setTimeout(() => first.focus({ preventScroll: true }), 300);
      }
    }

    function initMenu() {
      const btn = $('#navToggle');
      if (!btn) return;
      btn.addEventListener('click', () => setMenu(!root.classList.contains('menu-open')));
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && root.classList.contains('menu-open')) {
          setMenu(false);
          btn.focus();
        }
      });
      window.addEventListener('resize', () => {
        if (window.innerWidth > 960 && root.classList.contains('menu-open')) setMenu(false);
      });
    }

    function initAnchors() {
      document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href^="#"]');
        if (!a) return;
        const href = a.getAttribute('href');
        if (href.length < 2) { e.preventDefault(); return; }
        const target = document.getElementById(href.slice(1));
        if (!target) return;
        e.preventDefault();
        const wasOpen = root.classList.contains('menu-open');
        if (wasOpen) setMenu(false);
        const go = () => {
          if (lenis) lenis.scrollTo(target, { duration: 1.6, easing: t => 1 - Math.pow(1 - t, 4) });
          else target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
        };
        // let the menu curtain start closing before travelling
        wasOpen ? setTimeout(go, 250) : go();
      });
    }

    function initForm() {
      const form = $('.cta-form');
      const msg = $('.cta-success');
      if (!form || !msg) return;
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!form.checkValidity()) { form.reportValidity(); return; }
        // TODO: wire to the mailing-list provider (Klaviyo / Mailchimp / etc.).
        const show = () => {
          form.hidden = true;
          msg.hidden = false;
          if (motion) gsap.from(msg, { autoAlpha: 0, y: 20, duration: 1, ease: 'expo.out' });
        };
        if (motion) gsap.to(form, { autoAlpha: 0, y: -10, duration: .4, ease: 'power2.in', onComplete: show });
        else show();
      });
    }

    /* =======================================================
       Smooth scroll
       ======================================================= */

    function initLenis() {
      if (typeof window.Lenis === 'undefined') return null;
      const l = new window.Lenis({ lerp: 0.09, smoothWheel: true });
      l.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(time => l.raf(time * 1000));
      gsap.ticker.lagSmoothing(0);
      return l;
    }

    /* =======================================================
       Preloader → hero intro
       ======================================================= */

    function initIntro() {
      const pl = $('.preloader');
      if (!pl || !$('.hero')) {
        if (pl) pl.remove();
        root.classList.remove('is-loading');
        return;
      }
      const countEl = $('.pl-count span');
      const heroChars = $$('.hero-line').flatMap(splitChars);
      const fadeIns = ['.hero-eyebrow', '.hero-tagline', '.hero-desc', '.hero-ctas', '.hero-scroll', '.hero-caption'];

      if (lenis) lenis.stop();

      gsap.set(heroChars, { yPercent: 115 });
      gsap.set(fadeIns, { autoAlpha: 0, y: 24 });
      gsap.set('.nav', { autoAlpha: 0 });
      gsap.set('.hero-seal', { clipPath: 'circle(0% at 50% 50%)' });
      gsap.set('.hero-seal img', { scale: 1.4, rotate: -12 });
      gsap.set('.emblem-ring', { autoAlpha: 0, scale: .82, rotate: -120 });
      gsap.set('.pl-seal', { clipPath: 'circle(0% at 50% 50%)' });
      gsap.set('.pl-seal img', { scale: 1.3 });

      const counter = { v: 0 };
      const tl = gsap.timeline({ paused: true, defaults: { ease: 'expo.out' } });

      tl.to('.pl-mono .draw', { strokeDashoffset: 0, duration: 1.4, stagger: .12, ease: 'power2.inOut' }, 0)
        .to(counter, {
          v: 100, duration: 1.9, ease: 'power2.inOut',
          onUpdate: () => { if (countEl) countEl.textContent = Math.round(counter.v); }
        }, 0)
        .to('.pl-seal', { clipPath: 'circle(50% at 50% 50%)', duration: 1.3, ease: 'expo.inOut' }, .45)
        .to('.pl-seal img', { scale: 1, duration: 1.8, ease: 'expo.out' }, .6)
        .from('.pl-word', { autoAlpha: 0, letterSpacing: '0.8em', duration: 1.3, ease: 'power3.out' }, .7)
        .to(['.pl-inner', '.pl-count'], { autoAlpha: 0, y: -30, duration: .6, ease: 'power2.in' }, '+=0.15')
        .to(pl, { clipPath: 'inset(0% 0% 100% 0%)', duration: 1.15, ease: 'expo.inOut' }, '-=0.1')
        .add(() => {
          if (pl) pl.remove();
          root.classList.remove('is-loading');
          if (lenis) lenis.start();
        })
        .to(heroChars, { yPercent: 0, duration: 1.4, stagger: .032 }, '-=0.6')
        .to('.hero-seal', { clipPath: 'circle(50% at 50% 50%)', duration: 1.6, ease: 'expo.inOut', clearProps: 'clipPath' }, '<-0.1')
        .to('.hero-seal img', { scale: 1, rotate: 0, duration: 2.4 }, '<0.15')
        .to('.nav', { autoAlpha: 1, duration: 1, clearProps: 'opacity,visibility' }, '<0.3')
        .to(fadeIns, { autoAlpha: 1, y: 0, duration: 1.1, stagger: .08 }, '<')
        .to('.emblem-ring', { autoAlpha: 1, scale: 1, rotate: 0, duration: 2 }, '<-0.3');

      const fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
      Promise.race([fontsReady, new Promise(r => setTimeout(r, 1500))]).then(() => tl.play());
    }

    function initHeroScroll() {
      if (!$('.hero')) return;
      const st = { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true };
      gsap.to('.hero-copy', { yPercent: -14, ease: 'none', scrollTrigger: st });
      gsap.to('.hero-emblem', { yPercent: 12, scale: .9, ease: 'none', scrollTrigger: st });
      gsap.to('.emblem-ring', { rotate: 90, ease: 'none', scrollTrigger: st });
    }

    /* =======================================================
       Marquee — base drift + scroll velocity, reverses with direction
       ======================================================= */

    function initMarquee() {
      const track = $('.marquee-track');
      const group = $('.marquee-group');
      if (!track || !group) return;
      track.style.animation = 'none';
      let width = group.offsetWidth;
      let x = 0;
      window.addEventListener('resize', () => { width = group.offsetWidth; });

      gsap.ticker.add((time, delta) => {
        const v = lenis ? Math.min(Math.abs(lenis.velocity), 60) : 0;
        const dir = lenis && lenis.direction === -1 ? 1 : -1;
        x += (0.035 * delta + v * 0.45) * dir;
        if (x <= -width) x += width;
        if (x > 0) x -= width;
        track.style.transform = `translate3d(${x}px,0,0)`;
      });
    }

    /* =======================================================
       Collection — pinned horizontal gallery (desktop)
       ======================================================= */

    function initCollection() {
      const section = $('.collection');
      const track = $('.collection-track');
      if (!section || !track) return;
      const mm = gsap.matchMedia();

      mm.add('(min-width: 960px)', () => {
        const distance = () => Math.max(0, track.scrollWidth - window.innerWidth);

        const tween = gsap.to(track, {
          x: () => -distance(),
          ease: 'none',
          scrollTrigger: {
            trigger: section,
            start: 'top top',
            end: () => '+=' + distance(),
            pin: true,
            scrub: 1,
            anticipatePin: 1,
            invalidateOnRefresh: true,
          },
        });

        gsap.to('.collection-progress span', {
          scaleX: 1, ease: 'none',
          scrollTrigger: { trigger: section, start: 'top top', end: () => '+=' + distance(), scrub: true, invalidateOnRefresh: true },
        });

        $$('.card', track).forEach(card => {
          const frame = $('.card-frame', card);
          const media = $('.card-media', card);
          const body = $('.card-body', card);

          gsap.fromTo(frame, { clipPath: 'inset(14% 14% 14% 14%)' }, {
            clipPath: 'inset(0% 0% 0% 0%)', ease: 'none',
            scrollTrigger: { trigger: card, containerAnimation: tween, start: 'left 100%', end: 'left 50%', scrub: true },
          });
          gsap.fromTo(media, { xPercent: -7 }, {
            xPercent: 7, ease: 'none',
            scrollTrigger: { trigger: card, containerAnimation: tween, start: 'left right', end: 'right left', scrub: true },
          });
          gsap.from(body.children, {
            y: 30, autoAlpha: 0, duration: 1, stagger: .07, ease: 'expo.out',
            scrollTrigger: { trigger: card, containerAnimation: tween, start: 'left 80%', toggleActions: 'play none none reverse' },
          });
        });

        const end = $('.collection-end', track);
        if (end) {
          gsap.from(end.children, {
            y: 40, autoAlpha: 0, duration: 1.1, stagger: .1, ease: 'expo.out',
            scrollTrigger: { trigger: end, containerAnimation: tween, start: 'left 85%', toggleActions: 'play none none reverse' },
          });
        }
      });

      mm.add('(max-width: 959px)', () => {
        $$('.card, .collection-end', track).forEach(el => {
          gsap.from(el, {
            y: 60, autoAlpha: 0, duration: 1.2, ease: 'expo.out',
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
          });
        });
        $$('.card-media', track).forEach(media => {
          gsap.fromTo(media, { yPercent: -7 }, {
            yPercent: 7, ease: 'none',
            scrollTrigger: { trigger: media.closest('.card'), start: 'top bottom', end: 'bottom top', scrub: true },
          });
        });
      });
    }

    /* =======================================================
       Generic reveals: headings, blocks, hairlines, counters, icons
       ======================================================= */

    function initReveals() {
      $$('[data-split="words"]').forEach(el => {
        const words = splitWords(el);
        gsap.from(words, {
          yPercent: 110, rotate: 3, duration: 1.3, stagger: .07, ease: 'expo.out',
          scrollTrigger: { trigger: el, start: 'top 86%', once: true },
        });
      });

      const blocks = $$('[data-reveal]');
      gsap.set(blocks, { autoAlpha: 0, y: 40 });
      ScrollTrigger.batch(blocks, {
        start: 'top 90%',
        once: true,
        onEnter: batch => gsap.to(batch, { autoAlpha: 1, y: 0, duration: 1.2, stagger: .1, ease: 'expo.out' }),
      });

      $$('[data-line]').forEach(el => {
        gsap.from(el, {
          scaleX: 0, duration: 1.8, ease: 'expo.inOut',
          scrollTrigger: { trigger: el, start: 'top 92%', once: true },
        });
      });

      $$('.counter[data-target]').forEach(el => {
        const target = parseInt(el.dataset.target, 10);
        const suffix = el.dataset.suffix || '';
        const o = { v: 0 };
        el.textContent = '0' + suffix;
        gsap.to(o, {
          v: target, duration: 2.4, ease: 'power3.out',
          scrollTrigger: { trigger: el, start: 'top 88%', once: true },
          onUpdate: () => { el.textContent = Math.round(o.v) + suffix; },
        });
      });

      const big = $('.stat-big');
      if (big) {
        gsap.from(big, {
          yPercent: 30, autoAlpha: 0, duration: 1.6, ease: 'expo.out',
          scrollTrigger: { trigger: big, start: 'top 90%', once: true },
        });
      }

      $$('.trust-item').forEach(item => {
        const paths = $$('.draw', item);
        gsap.set(paths, { strokeDasharray: 1, strokeDashoffset: 1 });
        gsap.to(paths, {
          strokeDashoffset: 0, duration: 1.6, stagger: .15, ease: 'power2.inOut', delay: .3,
          scrollTrigger: { trigger: item, start: 'top 88%', once: true },
        });
      });

      if ($('.cta-seal')) gsap.from('.cta-seal', {
        rotate: -180, scale: .6, autoAlpha: 0, duration: 1.8, ease: 'expo.out',
        scrollTrigger: { trigger: '.cta', start: 'top 75%', once: true },
      });
    }

    /* =======================================================
       Exchange — progress line + step activation
       ======================================================= */

    function initExchange() {
      const steps = $('.steps');
      if (!steps) return;

      gsap.fromTo('.steps-line span', { scaleY: 0 }, {
        scaleY: 1, ease: 'none',
        scrollTrigger: { trigger: steps, start: 'top 55%', end: 'bottom 70%', scrub: true },
      });

      $$('.step', steps).forEach(step => {
        ScrollTrigger.create({
          trigger: step,
          start: 'top 62%',
          onEnter: () => step.classList.add('is-active'),
          onLeaveBack: () => step.classList.remove('is-active'),
        });
      });

      gsap.fromTo('.exchange-figure', { yPercent: 25 }, {
        yPercent: -10, ease: 'none',
        scrollTrigger: { trigger: '.exchange', start: 'top bottom', end: 'bottom top', scrub: true },
      });
    }

    /* =======================================================
       Footer wordmark
       ======================================================= */

    function initFooter() {
      const seal = $('.footer-seal');
      if (!seal) return;
      gsap.from(seal, {
        scale: .5, rotate: -180, autoAlpha: 0, duration: 1.6, ease: 'expo.out',
        scrollTrigger: { trigger: seal, start: 'top 95%', once: true },
      });
    }

    /* =======================================================
       Pointer niceties (desktop only)
       ======================================================= */

    function initMagnetic() {
      if (!finePointer) return;
      $$('.magnetic').forEach(el => {
        const xTo = gsap.quickTo(el, 'x', { duration: .7, ease: 'power3.out' });
        const yTo = gsap.quickTo(el, 'y', { duration: .7, ease: 'power3.out' });
        el.addEventListener('mousemove', (e) => {
          const r = el.getBoundingClientRect();
          xTo((e.clientX - r.left - r.width / 2) * .3);
          yTo((e.clientY - r.top - r.height / 2) * .4);
        });
        el.addEventListener('mouseleave', () => { xTo(0); yTo(0); });
      });
    }

    /** Subtle 3D tilt of the hero emblem toward the pointer. */
    function initEmblemTilt() {
      if (!finePointer) return;
      const seal = $('.hero-seal');
      const hero = $('.hero');
      if (!seal || !hero) return;
      const rx = gsap.quickTo(seal, 'rotationX', { duration: 1.2, ease: 'power3.out' });
      const ry = gsap.quickTo(seal, 'rotationY', { duration: 1.2, ease: 'power3.out' });
      hero.addEventListener('mousemove', (e) => {
        const r = seal.getBoundingClientRect();
        const nx = (e.clientX - (r.left + r.width / 2)) / window.innerWidth;
        const ny = (e.clientY - (r.top + r.height / 2)) / window.innerHeight;
        ry(nx * 18);
        rx(-ny * 18);
      });
      hero.addEventListener('mouseleave', () => { rx(0); ry(0); });
    }

    function initCursor() {
      if (!finePointer) return;
      const dot = $('.cursor-dot');
      const ring = $('.cursor-ring');
      if (!dot || !ring) return;

      gsap.set([dot, ring], { xPercent: -50, yPercent: -50 });
      const dx = gsap.quickTo(dot, 'x', { duration: .12, ease: 'power3' });
      const dy = gsap.quickTo(dot, 'y', { duration: .12, ease: 'power3' });
      const rx = gsap.quickTo(ring, 'x', { duration: .55, ease: 'power3' });
      const ry = gsap.quickTo(ring, 'y', { duration: .55, ease: 'power3' });
      let shown = false;

      window.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        if (!shown) {
          shown = true;
          root.classList.add('has-cursor');
          gsap.set([dot, ring], { x: e.clientX, y: e.clientY });
        }
        root.classList.remove('cursor-out');
        dx(e.clientX); dy(e.clientY); rx(e.clientX); ry(e.clientY);
      }, { passive: true });

      document.addEventListener('mouseleave', () => root.classList.add('cursor-out'));

      document.addEventListener('pointerover', (e) => {
        const t = e.target;
        ring.classList.toggle('is-text', !!t.closest('input, textarea'));
        ring.classList.toggle('is-link', !!t.closest('a, button, .card'));
      });
    }
  }
})(Drupal, once);
