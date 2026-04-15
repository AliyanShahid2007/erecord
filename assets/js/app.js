// E Record System - Main JavaScript
'use strict';

// ======= GLOBAL APP ======= //
const App = {
    init() {
        this.setupSidebar();
        this.setupModals();
        this.setupDropdowns();
        this.setupToasts();
        this.setupDataTables();
        this.setupForms();
        this.setupCharts();
        this.initAOS();
    },

    // ======= SIDEBAR ======= //
    setupSidebar() {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (toggle) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('open');
                overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('open');
                overlay.style.display = 'none';
            });
        }

        // Active nav
        const currentPath = window.location.pathname;
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
            if (link.getAttribute('href') === currentPath) {
                link.classList.add('active');
            }
        });
    },

    // ======= MODALS ======= //
    setupModals() {
        document.querySelectorAll('[data-modal]').forEach(trigger => {
            trigger.addEventListener('click', e => {
                e.preventDefault();
                const modalId = trigger.getAttribute('data-modal');
                App.openModal(modalId);
            });
        });

        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) App.closeModal(overlay.id);
            });
        });

        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = btn.closest('.modal-overlay');
                if (modal) App.closeModal(modal.id);
            });
        });

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.show').forEach(m => {
                    App.closeModal(m.id);
                });
            }
        });
    },

    openModal(id, data = {}) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';

        // Populate data if provided
        Object.keys(data).forEach(key => {
            const el = modal.querySelector(`[name="${key}"], #${key}`);
            if (el) el.value = data[key];
        });
    },

    closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('show');
        document.body.style.overflow = '';
    },

    // ======= DROPDOWNS ======= //
    setupDropdowns() {
        document.querySelectorAll('[data-dropdown]').forEach(trigger => {
            trigger.addEventListener('click', e => {
                e.stopPropagation();
                const menuId = trigger.getAttribute('data-dropdown');
                const menu = document.getElementById(menuId);
                if (!menu) return;
                const isOpen = menu.classList.contains('show');
                document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
                if (!isOpen) menu.classList.add('show');
            });
        });

        // Close dropdown on outside click, but NOT on dropdown-item clicks (allow navigation)
        document.addEventListener('click', e => {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
            }
        });

        // Allow dropdown-item links to navigate without interference
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.addEventListener('click', e => {
                const item = e.target.closest('.dropdown-item');
                if (item && item.href && item.href !== '#' && !item.href.endsWith('#')) {
                    menu.classList.remove('show');
                    // Navigation happens naturally via href
                }
            });
        });
    },

    // ======= TOASTS ======= //
    setupToasts() {
        if (!document.getElementById('toastContainer')) {
            const container = document.createElement('div');
            container.id = 'toastContainer';
            container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:99999;display:flex;flex-direction:column;gap:10px;';
            document.body.appendChild(container);
        }
    },

    toast(message, type = 'info', duration = 4000) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
        const colors = {
            success: '#10b981', error: '#ef4444',
            warning: '#f59e0b', info: '#6366f1'
        };

        const toast = document.createElement('div');
        toast.style.cssText = `
            background: white;
            border-radius: 12px;
            padding: 14px 18px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            display: flex; align-items: center; gap: 12px;
            min-width: 300px; max-width: 400px;
            border-left: 4px solid ${colors[type]};
            animation: slideInRight 0.3s ease;
            font-size: 13.5px;
            font-family: inherit;
        `;

        toast.innerHTML = `
            <span style="width:22px;height:22px;border-radius:50%;background:${colors[type]};color:white;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:bold;flex-shrink:0;">${icons[type]}</span>
            <span style="flex:1;color:#1e293b;font-weight:500;">${message}</span>
            <button onclick="this.parentElement.remove()" style="border:none;background:none;cursor:pointer;color:#94a3b8;font-size:18px;line-height:1;padding:0;">&times;</button>
        `;

        container.appendChild(toast);
        setTimeout(() => toast.remove(), duration);
    },

    // ======= DATA TABLES ======= //
    setupDataTables() {
        document.querySelectorAll('[data-search]').forEach(searchInput => {
            const targetId = searchInput.getAttribute('data-search');
            const table = document.getElementById(targetId);
            if (!table) return;

            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        });

        // Sort functionality
        document.querySelectorAll('.sortable').forEach(th => {
            th.style.cursor = 'pointer';
            th.addEventListener('click', function() {
                const table = this.closest('table');
                const colIndex = Array.from(this.parentElement.children).indexOf(this);
                const rows = Array.from(table.querySelectorAll('tbody tr'));
                const ascending = this.getAttribute('data-order') !== 'asc';
                this.setAttribute('data-order', ascending ? 'asc' : 'desc');

                rows.sort((a, b) => {
                    const valA = a.cells[colIndex]?.textContent.trim() || '';
                    const valB = b.cells[colIndex]?.textContent.trim() || '';
                    return ascending ? valA.localeCompare(valB) : valB.localeCompare(valA);
                });

                table.querySelector('tbody').append(...rows);
            });
        });
    },

    // ======= FORMS ======= //
    setupForms() {
        // AJAX form submission
        document.querySelectorAll('form[data-ajax]').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = form.querySelector('[type="submit"]');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<span class="spinner"></span> Processing...';
                btn.disabled = true;

                try {
                    const formData = new FormData(form);
                    const response = await fetch(form.action, {
                        method: form.method || 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        App.toast(result.message || 'Saved successfully!', 'success');
                        if (result.redirect) setTimeout(() => window.location.href = result.redirect, 1000);
                        if (result.reload) setTimeout(() => location.reload(), 1000);
                        if (result.closeModal) App.closeModal(result.closeModal);
                    } else {
                        App.toast(result.message || 'An error occurred.', 'error');
                    }
                } catch (err) {
                    App.toast('Network error. Please try again.', 'error');
                } finally {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            });
        });

        // Photo preview
        document.querySelectorAll('[data-photo-preview]').forEach(input => {
            input.addEventListener('change', function() {
                const previewId = this.getAttribute('data-photo-preview');
                const preview = document.getElementById(previewId);
                if (!preview) return;
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = e => {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });
        });
    },

    // ======= CHARTS ======= //
    setupCharts() {
        // Auto-init charts with data attributes
        document.querySelectorAll('[data-chart]').forEach(canvas => {
            try {
                const config = JSON.parse(canvas.getAttribute('data-chart'));
                if (window.Chart) new Chart(canvas, config);
            } catch(e) {}
        });
    },

    // ======= ANIMATIONS ======= //
    initAOS() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.animate').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });
    }
};

// ======= CONFIRM DELETE ======= //
function confirmDelete(url, message = 'Are you sure you want to delete this record?') {
    if (confirm(message)) {
        fetch(url, { method: 'POST' })
            .then(r => r.json())
            .then(data => {
                App.toast(data.message || 'Deleted!', data.success ? 'success' : 'error');
                if (data.success) setTimeout(() => location.reload(), 800);
            })
            .catch(() => App.toast('Error deleting record.', 'error'));
    }
}

// ======= AJAX REQUEST ======= //
async function safeAjax(url, options = {}) {
    try {
        const response = await fetch(url, options);
        const text = await response.text();
        
        if (!response.ok) {
            return { 
                success: false, 
                message: `HTTP ${response.status}: ${response.statusText}`,
                responseText: text.substring(0, 200)
            };
        }
        
        try {
            return JSON.parse(text);
        } catch {
            console.error('Non-JSON Response:', text.substring(0, 500));
            return { 
                success: false,
                message: 'Invalid server response (HTML instead of JSON). Session expired?',
                isHtmlError: true
            };
        }
    } catch (error) {
        return { success: false, message: error.message };
    }
}


// ======= PRINT ======= //
function printElement(id) {
    const content = document.getElementById(id).innerHTML;
    const win = window.open('', '_blank', 'width=800,height=600');
    win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <link rel="stylesheet" href="/assets/css/style.css">
            <style>
                body { padding: 20px; background: white; }
                @media print { .no-print { display: none; } }
            </style>
        </head>
        <body>${content}</body>
        </html>
    `);
    win.document.close();
    win.onload = () => { win.print(); };
}

// ======= CHART HELPERS ======= //
const ChartColors = {
    primary: '#6366f1',
    success: '#10b981',
    warning: '#f59e0b',
    danger: '#ef4444',
    info: '#3b82f6',
    purple: '#8b5cf6',
    pink: '#ec4899',
    gradient(ctx, colors) {
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, colors[0] + '80');
        gradient.addColorStop(1, colors[0] + '05');
        return gradient;
    }
};

// ======= COUNTERS ======= //
function animateCounter(el, target, duration = 1500) {
    let start = 0;
    const increment = target / (duration / 16);
    const timer = setInterval(() => {
        start += increment;
        el.textContent = Math.floor(start).toLocaleString();
        if (start >= target) {
            el.textContent = target.toLocaleString();
            clearInterval(timer);
        }
    }, 16);
}

document.querySelectorAll('[data-counter]').forEach(el => {
    const target = parseInt(el.getAttribute('data-counter'));
    animateCounter(el, target);
});

// ======= STYLE INJECTION ======= //
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .spinner {
        display: inline-block; width: 14px; height: 14px;
        border: 2px solid rgba(255,255,255,0.3);
        border-radius: 50%; border-top-color: white;
        animation: spin 0.7s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
`;
document.head.appendChild(style);

// Initialize
document.addEventListener('DOMContentLoaded', () => App.init());
