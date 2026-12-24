/* NTTH Stays — Aurelia UI interactions (zero dependencies) */
(() => {
    // 1. Mobile navigation toggle
    const menuBtn = document.getElementById('auMenuToggle');
    const mobileNav = document.getElementById('auMobileNav');
    if (menuBtn && mobileNav) {
        menuBtn.addEventListener('click', () => {
            const expanded = menuBtn.getAttribute('aria-expanded') === 'true';
            menuBtn.setAttribute('aria-expanded', String(!expanded));
            mobileNav.hidden = expanded;
        });
    }

    // 2. Account dropdown toggle
    const userBtn = document.getElementById('auUserBtn');
    const userDropdown = document.getElementById('auUserDropdown');
    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = userDropdown.hidden;
            userDropdown.hidden = !isHidden;
            userBtn.setAttribute('aria-expanded', String(isHidden));
        });
        document.addEventListener('click', () => {
            userDropdown.hidden = true;
            userBtn.setAttribute('aria-expanded', 'false');
        });
    }

    // 3. Guestbook testimonial carousel
    const quoteEl = document.getElementById('auQuote');
    const metaEl = document.getElementById('auQuoteMeta');
    const dataEl = document.getElementById('auTestimonialsData');
    const dots = document.querySelectorAll('.au-dot[data-quote]');
    if (quoteEl && metaEl && dataEl && dots.length) {
        try {
            const items = JSON.parse(dataEl.textContent || '[]');
            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    const idx = Number(dot.dataset.quote);
                    const item = items[idx];
                    if (!item) return;
                    quoteEl.textContent = `“${item.quote}”`;
                    metaEl.textContent = `${item.name} · ${item.place}`;
                    dots.forEach((d) => d.setAttribute('aria-pressed', String(d === dot)));
                });
            });
        } catch {}
    }

    // 4. Date input min-date guard (check-out > check-in)
    const checkIn = document.getElementById('auCheckIn');
    const checkOut = document.getElementById('auCheckOut');
    if (checkIn && checkOut) {
        const nextDayStr = (iso) => {
            const d = new Date(`${iso}T12:00:00Z`);
            d.setUTCDate(d.getUTCDate() + 1);
            return d.toISOString().slice(0, 10);
        };
        checkIn.addEventListener('change', () => {
            if (!checkIn.value) return;
            const minOut = nextDayStr(checkIn.value);
            checkOut.min = minOut;
            if (!checkOut.value || checkOut.value <= checkIn.value) {
                checkOut.value = minOut;
            }
        });
    }

    // 5. Newsletter form
    const newsletterForm = document.getElementById('auNewsletterForm');
    const newsletterStatus = document.getElementById('auNewsletterStatus');
    if (newsletterForm && newsletterStatus) {
        newsletterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            newsletterStatus.hidden = false;
            newsletterStatus.textContent = 'Cảm ơn bạn đã đăng ký nhận bản tin từ NTTH Stays.';
            const btn = newsletterForm.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
        });
    }
})();
