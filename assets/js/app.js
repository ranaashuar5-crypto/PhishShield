'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', (event) => {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open') && !sidebar.contains(event.target) && event.target !== toggle) {
                sidebar.classList.remove('open');
            }
        });
    }

    document.querySelectorAll('.alert-close').forEach((button) => {
        button.addEventListener('click', () => button.closest('.alert')?.remove());
    });

    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            if (!window.confirm(element.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.textContent = input.type === 'password' ? 'Show' : 'Hide';
        });
    });

    const score = document.querySelector('[data-risk-score]');
    if (score) {
        const value = Number(score.dataset.riskScore || 0);
        score.style.setProperty('--score', `${Math.max(0, Math.min(100, value)) * 3.6}deg`);
    }

    const typeSwitcher = document.querySelector('[data-analysis-switcher]');
    if (typeSwitcher) {
        typeSwitcher.addEventListener('change', () => {
            window.location.href = typeSwitcher.value;
        });
    }
});
