// Universal BloodSync Mobile Navigation & In-UI Ruby Glass Dialogs
(function() {
    'use strict';

    // 1. Mobile Navigation Toggle & Drawer Handler
    function initMobileNav() {
        document.querySelectorAll('.mobile-nav-toggle').forEach(button => {
            if (button.dataset.navBound === 'true') return;
            button.dataset.navBound = 'true';
            button.addEventListener('click', (e) => {
                e.stopPropagation();
                const navbar = button.closest('.navbar');
                if (!navbar) return;
                const isOpen = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', String(!isOpen));
                button.setAttribute('aria-label', isOpen ? 'Open navigation menu' : 'Close navigation menu');
                const icon = button.querySelector('.mobile-nav-toggle-icon');
                if (icon) icon.textContent = isOpen ? '☰' : '×';
                navbar.classList.toggle('is-menu-open', !isOpen);
            });
        });

        // Close drawer when clicking any link inside navbar-actions
        document.querySelectorAll('.navbar-actions a').forEach(link => {
            if (link.dataset.navLinkBound === 'true') return;
            link.dataset.navLinkBound = 'true';
            link.addEventListener('click', () => {
                const navbar = link.closest('.navbar');
                if (navbar && navbar.classList.contains('is-menu-open')) {
                    const toggle = navbar.querySelector('.mobile-nav-toggle');
                    if (toggle) {
                        toggle.setAttribute('aria-expanded', 'false');
                        toggle.setAttribute('aria-label', 'Open navigation menu');
                        const icon = toggle.querySelector('.mobile-nav-toggle-icon');
                        if (icon) icon.textContent = '☰';
                    }
                    navbar.classList.remove('is-menu-open');
                }
            });
        });
    }

    // Close mobile menu on outside tap
    document.addEventListener('click', (e) => {
        document.querySelectorAll('.navbar.is-menu-open').forEach(navbar => {
            if (!navbar.contains(e.target)) {
                navbar.classList.remove('is-menu-open');
                const toggle = navbar.querySelector('.mobile-nav-toggle');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'Open navigation menu');
                    const icon = toggle.querySelector('.mobile-nav-toggle-icon');
                    if (icon) icon.textContent = '☰';
                }
            }
        });
    });

    // Helper: Safely escape string for HTML insertion
    function escapeText(str) {
        return String(str !== undefined && str !== null ? str : '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Helper: Unlock background scroll when no modals are open
    function checkAndUnlockBodyScroll() {
        if (!document.body) return;
        const openModals = document.querySelectorAll('.logout-modal.is-open, .app-alert.is-open');
        if (openModals.length === 0) {
            document.body.classList.remove('has-ruby-modal-open');
        }
    }

    // Close on Escape key
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        // Close mobile drawer
        document.querySelectorAll('.mobile-nav-toggle[aria-expanded="true"]').forEach(button => {
            button.setAttribute('aria-expanded', 'false');
            button.setAttribute('aria-label', 'Open navigation menu');
            const icon = button.querySelector('.mobile-nav-toggle-icon');
            if (icon) icon.textContent = '☰';
            const nav = button.closest('.navbar');
            if (nav) nav.classList.remove('is-menu-open');
            button.focus();
        });

        // Dismiss any open app-alert by clicking its button so callbacks fire
        document.querySelectorAll('.app-alert').forEach(a => {
            const btn = a.querySelector('.app-alert-btn');
            if (btn) btn.click();
            else a.remove();
        });

        // Close action confirm modal
        if (typeof window.closeActionConfirm === 'function') {
            window.closeActionConfirm();
        }

        // Close other potential modals
        if (typeof window.closeLogoutModal === 'function') {
            window.closeLogoutModal();
        }
        if (typeof window.closeInventoryModal === 'function') {
            window.closeInventoryModal();
        }
        if (typeof window.closeApprovalModal === 'function') {
            window.closeApprovalModal();
        }
        if (typeof window.closeUserNotifModal === 'function') {
            window.closeUserNotifModal();
        }

        checkAndUnlockBodyScroll();
    });

    // 2. Elimination of Android Native Dialog Popups (window.alert, window.confirm, window.prompt)
    window.showRubyAlert = function(message, title, icon, onOk) {
        document.querySelectorAll('.app-alert').forEach(a => a.remove());

        const overlay = document.createElement('div');
        overlay.className = 'app-alert ruby-glass-alert is-open';
        overlay.setAttribute('role', 'alertdialog');
        overlay.setAttribute('aria-modal', 'true');
        const alertIcon = icon || '🩸';
        const alertTitle = title || 'BloodSync Notice';
        overlay.innerHTML = `
            <div class="app-alert-dialog" onclick="event.stopPropagation()">
                <div class="app-alert-icon">${alertIcon}</div>
                <h2>${escapeText(alertTitle)}</h2>
                <p></p>
                <div style="margin-top:16px;">
                    <button type="button" class="btn btn-primary app-alert-btn">Got it</button>
                </div>
            </div>
        `;
        overlay.querySelector('p').textContent = String(message !== undefined && message !== null ? message : '');
        
        function dismiss() {
            overlay.remove();
            checkAndUnlockBodyScroll();
            if (typeof onOk === 'function') onOk();
        }

        const btn = overlay.querySelector('.app-alert-btn');
        if (btn) btn.onclick = dismiss;
        overlay.onclick = (e) => { if (e.target === overlay) dismiss(); };
        
        if (document.body) {
            document.body.appendChild(overlay);
            document.body.classList.add('has-ruby-modal-open');
        }
        if (btn) btn.focus();
    };

    window.alert = function(message) {
        window.showRubyAlert(message);
    };

    window.confirm = function(message, onConfirm) {
        console.warn('Native confirm() intercepted to prevent Android system popup: ' + message);
        if (typeof onConfirm === 'function') {
            window.openActionConfirm(message, onConfirm);
            return false;
        }
        return new Promise((resolve) => {
            window.openActionConfirm(message, () => resolve(true), {
                onCancel: () => resolve(false)
            });
        });
    };

    window.prompt = function(message, defaultValue) {
        console.warn('Native prompt() intercepted to prevent Android system popup: ' + message);
        window.showRubyToast(message || 'Prompts are not supported.', 'warning');
        return defaultValue !== undefined ? defaultValue : null;
    };

    // 3. In-UI Ruby Glass Toast System
    window.showRubyToast = function(message, type = 'info', duration = 3500) {
        if (!message) return;
        let container = document.getElementById('rubyToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'rubyToastContainer';
            container.className = 'ruby-toast-container';
            if (document.body) document.body.appendChild(container);
            else return;
        }

        // Limit to max 3 toasts to prevent mobile viewport spam
        while (container.children.length >= 3) {
            container.removeChild(container.children[0]);
        }

        const toast = document.createElement('div');
        toast.className = `ruby-toast ruby-toast-${type}`;
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        const icons = {
            success: '✓',
            warning: '⚠️',
            error: '!',
            info: '🩸'
        };
        const icon = icons[type] || '🩸';
        toast.innerHTML = `<span class="ruby-toast-icon">${icon}</span><span class="ruby-toast-msg"></span>`;
        toast.querySelector('.ruby-toast-msg').textContent = String(message || '');
        toast.onclick = () => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 220);
        };
        container.appendChild(toast);
        setTimeout(() => {
            if (toast.parentNode) {
                toast.classList.add('is-leaving');
                setTimeout(() => toast.remove(), 220);
            }
        }, duration);
    };

    // 4. Universal Action Confirm Modal Handler
    window.pendingAction = null;
    window.pendingCancelAction = null;

    window.openActionConfirm = function(message, action, options = {}) {
        let modal = document.getElementById('actionConfirmModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'actionConfirmModal';
            modal.className = 'logout-modal';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-labelledby', 'actionConfirmTitle');
            modal.innerHTML = `
                <div class="logout-dialog" onclick="event.stopPropagation()">
                    <div class="logout-icon" id="actionConfirmIcon">✓</div>
                    <h2 id="actionConfirmTitle">Confirm Action</h2>
                    <p id="actionConfirmMessage"></p>
                    <div class="logout-actions">
                        <button type="button" class="logout-cancel" onclick="closeActionConfirm()">Cancel</button>
                        <button type="button" class="logout-confirm" id="actionConfirmBtn" onclick="runConfirmedAction()">✓ Confirm</button>
                    </div>
                </div>
            `;
            modal.onclick = (e) => { if (e.target === modal) window.closeActionConfirm(); };
            if (document.body) document.body.appendChild(modal);
        }

        window.pendingAction = typeof action === 'function' ? action : null;
        window.pendingCancelAction = typeof options.onCancel === 'function' ? options.onCancel : null;

        const msgEl = document.getElementById('actionConfirmMessage');
        if (msgEl) msgEl.textContent = message || '';

        const titleEl = document.getElementById('actionConfirmTitle');
        if (titleEl) titleEl.textContent = options.title || 'Confirm Action';

        const iconEl = document.getElementById('actionConfirmIcon');
        if (iconEl) iconEl.textContent = options.icon || (options.isDanger ? '⚠️' : '✓');

        const btnEl = document.getElementById('actionConfirmBtn');
        if (btnEl) {
            btnEl.textContent = options.confirmText || '✓ Confirm';
            if (options.btnClass) btnEl.className = options.btnClass;
            else btnEl.className = 'logout-confirm';
        }

        modal.classList.add('is-open');
        if (document.body) document.body.classList.add('has-ruby-modal-open');

        const cancelBtn = modal.querySelector('.logout-cancel');
        if (cancelBtn) cancelBtn.focus();
    };

    window.closeActionConfirm = function(event) {
        if (event && event.target !== event.currentTarget) return;
        if (typeof window.pendingCancelAction === 'function') {
            const cancelFn = window.pendingCancelAction;
            window.pendingCancelAction = null;
            cancelFn();
        }
        window.pendingAction = null;
        const modal = document.getElementById('actionConfirmModal');
        if (modal) modal.classList.remove('is-open');
        checkAndUnlockBodyScroll();
    };

    window.runConfirmedAction = function() {
        const action = window.pendingAction;
        window.pendingAction = null;
        window.pendingCancelAction = null;
        window.closeActionConfirm();
        if (typeof action === 'function') action();
    };

    // Auto-init on load and DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileNav);
    } else {
        initMobileNav();
    }
})();
