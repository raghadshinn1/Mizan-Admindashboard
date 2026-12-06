document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.tz-root');
    if (!root) return;

    const nav = document.getElementById('tzNav');
    const progress = document.getElementById('tzProgress');
    const updateScroll = () => {
        nav?.classList.toggle('scrolled', window.scrollY > 24);
        if (progress) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progress.style.transform = `scaleX(${max > 0 ? window.scrollY / max : 0})`;
        }
    };
    window.addEventListener('scroll', updateScroll, { passive: true });
    updateScroll();

    const productsButton = document.getElementById('productsButton');
    const productsPanel = document.getElementById('productsPanel');
    productsButton?.addEventListener('click', () => {
        const open = productsPanel.classList.toggle('open');
        productsButton.setAttribute('aria-expanded', String(open));
    });

    const burger = document.getElementById('tzBurger');
    const sheet = document.getElementById('tzMobileSheet');
    burger?.addEventListener('click', () => {
        const open = sheet.classList.toggle('open');
        burger.setAttribute('aria-expanded', String(open));
        burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });

    const bars = document.querySelectorAll('.tz-chart-bars i');
    const device = document.querySelector('.tz-device');
    const deviceWrap = document.querySelector('.tz-device-wrap');
    if (device && deviceWrap) {
        const tilt = () => {
            const rect = deviceWrap.getBoundingClientRect();
            const visible = Math.max(0, Math.min(1, (window.innerHeight - rect.top) / (window.innerHeight + rect.height)));
            device.style.transform = `perspective(1400px) rotateX(${(1 - visible) * 10}deg) scale(${0.94 + visible * 0.06})`;
        };
        window.addEventListener('scroll', tilt, { passive: true });
        tilt();
    }

    const balances = { operating: 18976800, market: 41113950, vault: 3165250 };
    const names = { operating: 'Operating', market: 'Money market', vault: 'Vault' };
    const fmt = (n) => 'JOD ' + n.toLocaleString('en-US', { maximumFractionDigits: 2 });
    const transfer = document.getElementById('tzTransfer');
    const total = document.getElementById('tzTotal');
    const message = document.getElementById('tzTransferMessage');

    transfer?.addEventListener('submit', (event) => {
        event.preventDefault();
        const from = document.getElementById('fromAccount').value;
        const to = document.getElementById('toAccount').value;
        const amount = Number(document.getElementById('transferAmount').value);
        if (!amount || amount <= 0) {
            message.textContent = 'Enter an amount.';
            return;
        }
        if (from === to) {
            message.textContent = 'Pick two different accounts.';
            return;
        }
        if (amount > balances[from]) {
            message.textContent = `That's more than ${names[from]} holds.`;
            return;
        }
        balances[from] -= amount;
        balances[to] += amount;
        Object.entries(balances).forEach(([id, value]) => {
            const el = document.getElementById(`bal-${id}`);
            if (el) el.textContent = fmt(value);
        });
        const sum = Object.values(balances).reduce((a, b) => a + b, 0);
        total.textContent = fmt(sum);
        document.getElementById('tzFloatAmount').textContent = fmt(amount);
        message.textContent = 'Transfer completed successfully.';
    });

    document.querySelectorAll('.tz-range button').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.tz-range button').forEach((item) => item.classList.remove('active'));
            button.classList.add('active');
            bars.forEach((bar, index) => {
                bar.style.setProperty('--h', `${35 + ((index * 13 + button.textContent.length * 19) % 66)}%`);
            });
        });
    });

    const slider = document.getElementById('coverageSlider');
    const coverageAmount = document.getElementById('coverageAmount');
    const coveredAmount = document.getElementById('coveredAmount');
    const excessAmount = document.getElementById('excessAmount');
    const programBanks = document.getElementById('programBanks');
    const dots = document.getElementById('coverageDots');
    if (dots) {
        for (let i = 0; i < 500; i++) dots.appendChild(document.createElement('i'));
    }
    const compact = (n) => n === 0 ? 'JOD 0' : (n >= 1e6 ? `JOD ${(n / 1e6).toFixed(n % 1e6 ? 1 : 0)}M` : `JOD ${(n / 1e3).toFixed(0)}K`);
    const updateCoverage = () => {
        const deposit = Number(slider.value);
        const limit = 125000000;
        const covered = Math.min(deposit, limit);
        const excess = Math.max(0, deposit - limit);
        coverageAmount.textContent = compact(deposit);
        coveredAmount.textContent = compact(covered);
        excessAmount.textContent = compact(excess);
        programBanks.textContent = String(Math.ceil(covered / 250000));
        const lit = Math.round((covered / limit) * 500);
        dots?.querySelectorAll('i').forEach((dot, i) => dot.classList.toggle('on', i < lit));
    };
    slider?.addEventListener('input', updateCoverage);
    updateCoverage();

    document.querySelectorAll('.tz-questions article button').forEach((button) => {
        button.addEventListener('click', () => {
            const article = button.closest('article');
            article.classList.toggle('open');
            button.querySelector('span').textContent = article.classList.contains('open') ? '−' : '+';
        });
    });

    document.getElementById('tzAddon')?.addEventListener('click', () => {
        document.getElementById('tzAddonCopy').classList.toggle('open');
    });

    document.getElementById('tzSignup')?.addEventListener('submit', (event) => {
        event.preventDefault();
        document.getElementById('tzSignupStatus').textContent = 'Thanks. We’ll be in touch shortly.';
    });

    document.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const id = link.getAttribute('href');
            if (!id || id === '#') return;
            const target = document.querySelector(id);
            if (target) {
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                sheet?.classList.remove('open');
            }
        });
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) entry.target.classList.add('visible');
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('.tz-sec, .tz-feature-copy article').forEach((element) => observer.observe(element));
});
