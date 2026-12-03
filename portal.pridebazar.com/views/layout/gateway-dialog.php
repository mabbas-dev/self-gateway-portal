<?php
/**
 * Gateway Dialog — reusable confirm & alert modals (replaces window.confirm / window.alert)
 *
 * Declarative (forms & links):
 *   <form data-confirm="Message body" data-confirm-title="Title" data-confirm-variant="danger|warning|default">
 *   <a href="..." data-confirm="Message" data-confirm-title="Title" data-confirm-variant="danger">
 *
 * Programmatic:
 *   GatewayDialog.confirm({ title, message, confirmText, cancelText, variant }).then(Boolean)
 *   GatewayDialog.alert({ title, message, buttonText, variant }).then(void)
 */
declare(strict_types=1);
?>
<div id="gatewayDialogRoot"
     class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-opacity duration-200 opacity-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="gatewayDialogTitle"
     aria-describedby="gatewayDialogMessage">
    <div id="gatewayDialogCard"
         class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6 transform transition-all duration-200 scale-95"
         tabindex="-1">
        <div class="flex items-start gap-4">
            <div id="gatewayDialogIconWrap"
                 class="w-11 h-11 rounded-xl shrink-0 flex items-center justify-center border bg-slate-50 border-slate-200 text-slate-600">
                <svg id="gatewayDialogIconDefault" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                </svg>
                <svg id="gatewayDialogIconDanger" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <svg id="gatewayDialogIconWarning" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1 pt-0.5">
                <h3 id="gatewayDialogTitle" class="text-sm font-semibold text-slate-900 tracking-tight">Confirm</h3>
                <p id="gatewayDialogMessage" class="mt-2 text-xs text-slate-600 leading-relaxed whitespace-pre-line"></p>
            </div>
        </div>
        <div id="gatewayDialogActions" class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3">
            <button type="button" id="gatewayDialogCancel"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                Cancel
            </button>
            <button type="button" id="gatewayDialogConfirm"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

  var root = document.getElementById('gatewayDialogRoot');
  var card = document.getElementById('gatewayDialogCard');
  var titleEl = document.getElementById('gatewayDialogTitle');
  var messageEl = document.getElementById('gatewayDialogMessage');
  var cancelBtn = document.getElementById('gatewayDialogCancel');
  var confirmBtn = document.getElementById('gatewayDialogConfirm');
  var actionsRow = document.getElementById('gatewayDialogActions');
  var iconWrap = document.getElementById('gatewayDialogIconWrap');
  var icons = {
        default: document.getElementById('gatewayDialogIconDefault'),
        danger: document.getElementById('gatewayDialogIconDanger'),
        warning: document.getElementById('gatewayDialogIconWarning')
    };

  if (!root || !card) return;

  var pendingResolve = null;
  var lastFocus = null;

  var variantStyles = {
        default: {
            wrap: 'bg-slate-50 border-slate-200 text-slate-600',
            confirm: 'bg-slate-900 hover:bg-slate-800 text-white'
        },
        danger: {
            wrap: 'bg-rose-50 border-rose-200 text-rose-600',
            confirm: 'bg-rose-600 hover:bg-rose-700 text-white'
        },
        warning: {
            wrap: 'bg-amber-50 border-amber-200 text-amber-700',
            confirm: 'bg-amber-600 hover:bg-amber-700 text-white'
        }
    };

  function setVariant(variant) {
        if (!variantStyles[variant]) {
            variant = 'default';
        }
        var s = variantStyles[variant];
        iconWrap.className = 'w-11 h-11 rounded-xl shrink-0 flex items-center justify-center border ' + s.wrap;
        confirmBtn.className = 'w-full sm:w-auto px-4 py-2.5 rounded-lg text-xs font-medium transition-colors shadow-sm ' + s.confirm;
        Object.keys(icons).forEach(function (k) {
            icons[k].classList.add('hidden');
        });
        if (icons[variant]) {
            icons[variant].classList.remove('hidden');
        } else {
            icons.default.classList.remove('hidden');
        }
    }

  function openDialog() {
        lastFocus = document.activeElement;
        root.classList.remove('hidden');
        root.classList.add('flex');
        requestAnimationFrame(function () {
            root.classList.remove('opacity-0');
            root.classList.add('opacity-100');
            card.classList.remove('scale-95');
            card.classList.add('scale-100');
            card.focus();
        });
        document.body.classList.add('overflow-hidden');
    }

  function closeDialog(result) {
        root.classList.add('opacity-0');
        card.classList.remove('scale-100');
        card.classList.add('scale-95');
        setTimeout(function () {
            root.classList.add('hidden');
            root.classList.remove('flex', 'opacity-100');
            document.body.classList.remove('overflow-hidden');
            if (pendingResolve) {
                var fn = pendingResolve;
                pendingResolve = null;
                fn(result);
            }
            if (lastFocus && typeof lastFocus.focus === 'function') {
                lastFocus.focus();
            }
        }, 180);
    }

  function show(options, mode) {
        options = options || {};
        var isAlert = mode === 'alert';
        titleEl.textContent = options.title || (isAlert ? 'Notice' : 'Please confirm');
        messageEl.textContent = options.message || '';
        confirmBtn.textContent = options.confirmText || (isAlert ? 'OK' : 'Confirm');
        cancelBtn.textContent = options.cancelText || 'Cancel';
        cancelBtn.classList.toggle('hidden', isAlert);
        setVariant(options.variant || (isAlert ? 'default' : 'warning'));

        return new Promise(function (resolve) {
            pendingResolve = resolve;
            openDialog();
        });
    }

  cancelBtn.addEventListener('click', function () {
        closeDialog(false);
    });

  confirmBtn.addEventListener('click', function () {
        var isAlert = cancelBtn.classList.contains('hidden');
        closeDialog(isAlert ? undefined : true);
    });

  root.addEventListener('click', function (e) {
        if (e.target === root) {
            closeDialog(false);
        }
    });

  document.addEventListener('keydown', function (e) {
        if (root.classList.contains('hidden')) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeDialog(false);
        }
    });

  /** @type {typeof window.GatewayDialog} */
  var GatewayDialog = {
        confirm: function (options) {
            return show(options, 'confirm');
        },
        alert: function (options) {
            return show(options, 'alert');
        }
    };

  window.GatewayDialog = GatewayDialog;

  document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.getAttribute || !form.getAttribute('data-confirm')) return;
        if (form.dataset.gatewayConfirmed === '1') {
            delete form.dataset.gatewayConfirmed;
            return;
        }
        e.preventDefault();
        GatewayDialog.confirm({
            title: form.getAttribute('data-confirm-title') || 'Please confirm',
            message: form.getAttribute('data-confirm') || 'Are you sure?',
            confirmText: form.getAttribute('data-confirm-ok') || 'Confirm',
            cancelText: form.getAttribute('data-confirm-cancel') || 'Cancel',
            variant: form.getAttribute('data-confirm-variant') || 'warning'
        }).then(function (ok) {
            if (ok) {
                form.dataset.gatewayConfirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        });
    }, true);

  document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-confirm]');
        if (!link) return;
        e.preventDefault();
        GatewayDialog.confirm({
            title: link.getAttribute('data-confirm-title') || 'Please confirm',
            message: link.getAttribute('data-confirm') || 'Are you sure?',
            confirmText: link.getAttribute('data-confirm-ok') || 'Confirm',
            cancelText: link.getAttribute('data-confirm-cancel') || 'Cancel',
            variant: link.getAttribute('data-confirm-variant') || 'default'
        }).then(function (ok) {
            if (ok) {
                window.location.href = link.getAttribute('href');
            }
        });
    });
})();
</script>