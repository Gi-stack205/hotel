// LORENCE spatial layer: pointer tilt on cards, hero depth parallax, 3D scroll-in.
// Purely visual; every page works without it.
(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const all = (s) => [...document.querySelectorAll(s)];

  // 3D scroll-in for room cards and dashboard tiles
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((es) => es.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }), { threshold: 0.1 });
    all('.room-wide, .stat-card').forEach((el) => { el.classList.add('reveal'); io.observe(el); });
  }
  if (!fine) return;

  // Pointer tilt with a moving highlight. [selector, max degrees]
  [['.room-wide', 3], ['.stat-card', 7], ['.features > div', 7], ['.confirm-card', 4], ['.receipt-sheet', 2]]
    .forEach(([sel, max]) => all(sel).forEach((el) => {
      el.classList.add('tilt');
      el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        el.classList.add('is-live');
        el.style.setProperty('--ry', ((x - 0.5) * 2 * max).toFixed(2) + 'deg');
        el.style.setProperty('--rx', ((0.5 - y) * 2 * max).toFixed(2) + 'deg');
        el.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
        el.style.setProperty('--my', (y * 100).toFixed(1) + '%');
      });
      el.addEventListener('pointerleave', () => {
        el.classList.remove('is-live');
        el.style.setProperty('--rx', '0deg');
        el.style.setProperty('--ry', '0deg');
      });
    }));

  // Hero: the glass panes shift at different depths as the pointer moves
  const hero = document.querySelector('.hero');
  if (hero) {
    hero.addEventListener('pointermove', (e) => {
      const r = hero.getBoundingClientRect();
      hero.style.setProperty('--px', (((e.clientX - r.left) / r.width) * 2 - 1).toFixed(3));
      hero.style.setProperty('--py', (((e.clientY - r.top) / r.height) * 2 - 1).toFixed(3));
    });
    hero.addEventListener('pointerleave', () => {
      hero.style.setProperty('--px', 0); hero.style.setProperty('--py', 0);
    });
  }
})();
