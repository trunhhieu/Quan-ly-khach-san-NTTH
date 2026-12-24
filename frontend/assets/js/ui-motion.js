/* ============================================================================
   NTTH HOTELS & RESORTS — Subtle Micro-Interactions (Zero Dependencies)
   - Sticky header scrolled elevation
   - Gentle scroll-reveal for sections & cards (respects prefers-reduced-motion)
   ============================================================================ */
(() => {
    const prefersReduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    // 1. Header elevation on scroll
    const header = document.querySelector('.main-header');
    if (header) {
        const updateHeader = () => {
            header.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        window.addEventListener('scroll', updateHeader, { passive: true });
        updateHeader();
    }

    // 2. Scroll reveal for key landing blocks
    const targets = document.querySelectorAll(
        '.home-stats, .highlight-card, .service-card, .review-card, .home-cta-card, .hotel-info section, .service-disclosure'
    );
    if (!targets.length) return;

    if (prefersReduced || !('IntersectionObserver' in window)) {
        targets.forEach(el => el.classList.add('is-visible'));
        return;
    }

    targets.forEach(el => el.classList.add('ntth-reveal'));

    const observer = new IntersectionObserver(
        entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -30px 0px' }
    );

    targets.forEach(el => observer.observe(el));
})();
