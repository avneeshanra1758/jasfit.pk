(() => {
  if (typeof gsap === 'undefined') return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  gsap.registerPlugin?.(ScrollTrigger);

  const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
  heroTl
    .fromTo('.hero-banner-video, .hero-banner-img', { scale: 1.08, opacity: 0.65 }, { scale: 1, opacity: 1, duration: 1.2, ease: 'power2.out' })
    .fromTo('.hero-kicker', { y: 20, opacity: 0 }, { y: 0, opacity: 1, duration: 0.45 }, '-=0.75')
    .fromTo('.hero h1 .hero-line', { y: 30, opacity: 0 }, { y: 0, opacity: 1, stagger: 0.08, duration: 0.55 }, '-=0.25')
    .fromTo('.hero-copy', { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.4 }, '-=0.25')
    .fromTo('.hero-actions a', { y: 16, opacity: 0 }, { y: 0, opacity: 1, stagger: 0.1, duration: 0.4, clearProps: 'transform' }, '-=0.2')
    .fromTo('.hero-features li', { x: 22, opacity: 0 }, { x: 0, opacity: 1, stagger: 0.1, duration: 0.4 }, '-=0.3')
    .fromTo('.hero-chip', { y: 28, opacity: 0 }, { y: 0, opacity: 1, stagger: 0.07, duration: 0.4 }, '-=0.25')
    .fromTo('.hero-chip-product img', { y: 18, scale: .86 }, { y: 0, scale: 1, stagger: 0.07, duration: 0.45, ease: 'back.out(1.4)' }, '-=0.55')
    .fromTo('.hero-streak', { opacity: 0 }, { opacity: 0.8, duration: 0.55 }, '-=0.7');

  gsap.utils.toArray('.reveal').forEach((el) => {
    gsap.from(el, {
      scrollTrigger: { trigger: el, start: 'top 85%' },
      y: 36,
      opacity: 0,
      duration: 0.7,
      ease: 'power2.out',
    });
  });

  gsap.utils.toArray('.product-card, .category-card, .cat-pro-card').forEach((card, i) => {
    gsap.from(card, {
      scrollTrigger: { trigger: card, start: 'top 90%' },
      y: 28,
      opacity: 0,
      duration: 0.55,
      delay: (i % 4) * 0.05,
      ease: 'power2.out',
    });
  });

  if (document.querySelector('.scp-banner')) {
    gsap.from('.scp-banner-copy > *', {
      scrollTrigger: { trigger: '.scp-banner', start: 'top 80%' },
      y: 24,
      opacity: 0,
      duration: 0.55,
      stagger: 0.08,
      ease: 'power2.out',
    });
  }
})();
