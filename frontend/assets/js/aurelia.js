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
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !mobileNav.hidden) {
                mobileNav.hidden = true;
                menuBtn.setAttribute('aria-expanded', 'false');
                menuBtn.focus();
            }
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

    // 6. Custom styled dropdowns for filter selects (keeps native <select> synced for form submit)
    const customSelects = [];
    document.querySelectorAll('.au-filter-panel select.au-field').forEach((native) => {
        if (native.dataset.customized) return;
        native.dataset.customized = '1';

        const wrap = document.createElement('div');
        wrap.className = 'au-select';
        native.parentNode.insertBefore(wrap, native);
        wrap.appendChild(native);
        native.classList.add('au-select-native');
        native.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'au-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const labelSpan = document.createElement('span');
        labelSpan.textContent = native.options[native.selectedIndex]?.text || '';
        const chevron = document.createElement('span');
        chevron.className = 'au-select-chevron';
        chevron.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        trigger.append(labelSpan, chevron);

        const menu = document.createElement('ul');
        menu.className = 'au-select-menu';
        menu.setAttribute('role', 'listbox');

        const close = () => {
            wrap.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        };

        const renderOptions = () => {
            menu.replaceChildren();
            Array.from(native.options).forEach((opt) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'none');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'au-select-option';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', String(opt.selected));
                const txt = document.createElement('span');
                txt.textContent = opt.text;
                const chk = document.createElement('span');
                chk.className = 'au-select-check';
                chk.textContent = '✓';
                btn.append(txt, chk);
                btn.addEventListener('click', () => {
                    native.value = opt.value;
                    native.dispatchEvent(new Event('change', { bubbles: true }));
                    labelSpan.textContent = opt.text;
                    renderOptions();
                    close();
                    trigger.focus();
                });
                li.appendChild(btn);
                menu.appendChild(li);
            });
        };

        renderOptions();
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !wrap.classList.contains('is-open');
            customSelects.forEach((c) => c.close());
            if (willOpen) {
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
        wrap.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                close();
                trigger.focus();
            }
        });

        wrap.append(trigger, menu);
        customSelects.push({ close });
    });

    if (customSelects.length) {
        document.addEventListener('click', () => customSelects.forEach((c) => c.close()));
    }
})();
