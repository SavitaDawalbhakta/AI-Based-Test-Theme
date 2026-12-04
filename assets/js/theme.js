(function () {
  'use strict';
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const slides = Array.from(document.querySelectorAll('.hero-slide'));
  const dots = Array.from(document.querySelectorAll('[data-go-slide]'));
  const counter = document.querySelector('.hero-counter strong');
  let current = 0;
  let timer;
  function showSlide(index) {
    if (!slides.length) return;
    slides[current].classList.remove('is-active');
    slides[current].setAttribute('aria-hidden', 'true');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('is-active');
    slides[current].setAttribute('aria-hidden', 'false');
    dots.forEach((dot, i) => { dot.classList.toggle('is-active', i === current); dot.setAttribute('aria-pressed', i === current ? 'true' : 'false'); });
    if (counter) counter.textContent = String(current + 1).padStart(2, '0');
    if (window.gsap && !reduce) {
      gsap.set(slides[current], { scale: 1.02 });
      gsap.to(slides[current], { scale: 1, duration: 1.2, ease: 'power2.out' });
      gsap.fromTo(slides[current].querySelector('.hero-copy-inner'), { y: 18, opacity: .55 }, { y: 0, opacity: 1, duration: .8, ease: 'power3.out' });
    }
  }
  dots.forEach((dot) => dot.addEventListener('click', () => { showSlide(Number(dot.dataset.goSlide)); restart(); }));
  function restart() { window.clearInterval(timer); if (!reduce && slides.length > 1) timer = window.setInterval(() => showSlide(current + 1), 6500); }
  restart();
  const menu = document.querySelector('.menu-toggle');
  const nav = document.querySelector('#main-nav');
  if (menu && nav) menu.addEventListener('click', () => { const open = menu.getAttribute('aria-expanded') === 'true'; menu.setAttribute('aria-expanded', String(!open)); nav.classList.toggle('is-open', !open); });
  const submenuButton = document.querySelector('.submenu-toggle');
  const submenuItem = submenuButton && submenuButton.closest('.nav-item-has-children');
  function setSubmenu(open) {
    if (!submenuButton || !submenuItem) return;
    submenuButton.setAttribute('aria-expanded', String(open));
    submenuButton.setAttribute('aria-label', open ? 'Close About us submenu' : 'Open About us submenu');
    submenuItem.classList.toggle('is-open', open);
  }
  if (submenuButton && submenuItem) {
    submenuButton.addEventListener('click', () => setSubmenu(submenuButton.getAttribute('aria-expanded') !== 'true'));
    submenuItem.addEventListener('keydown', (event) => { if (event.key === 'Escape') { setSubmenu(false); submenuButton.focus(); } });
    document.addEventListener('click', (event) => { if (!submenuItem.contains(event.target)) setSubmenu(false); });
  }
  if (window.gsap && window.ScrollTrigger && !reduce) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.utils.toArray('.reveal').forEach((el) => gsap.fromTo(el, { y: 22, opacity: 0 }, { y: 0, opacity: 1, duration: .85, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 88%', once: true } }));
  }
})();
