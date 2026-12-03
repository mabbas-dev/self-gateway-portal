<?php
declare(strict_types=1);
?>
<div id="returnVisitorModal"
     class="fixed inset-0 z-[70] hidden items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="returnVisitorModalTitle"
     onclick="if (event.target === this) closeReturnVisitorModal()">
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg max-h-[min(85vh,640px)] flex flex-col overflow-hidden"
         onclick="event.stopPropagation()">
        <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Customer visit</p>
                <h2 id="returnVisitorModalTitle" class="mt-1 text-sm font-semibold text-slate-900">Browser &amp; location</h2>
            </div>
            <button type="button" onclick="closeReturnVisitorModal()" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Close">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="returnVisitorModalBody" class="px-5 py-4 overflow-y-auto text-xs text-left"></div>
    </div>
</div>
<script>
(function () {
    function esc(s) {
        if (s == null || s === '') return '<span class="text-slate-400 font-normal">—</span>';
        var d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }
    function countryFlag(code) {
        code = (code || '').toUpperCase();
        if (code.length !== 2) return '🌐';
        var A = 0x1F1E6, o1 = code.charCodeAt(0) - 65, o2 = code.charCodeAt(1) - 65;
        return String.fromCodePoint(A + o1, A + o2);
    }
    function visitBlock(heading, visit) {
        var geo = (visit && visit.geo) || {};
        var code = geo.countryCode || '';
        var rows = [
            ['IP address', visit.ip],
            ['Captured at', visit.captured_at],
            ['Country', geo.country ? geo.country + (code ? ' (' + code + ')' : '') : code],
            ['City', geo.city],
            ['Region', geo.region],
            ['Browser', [visit.browser, visit.browser_version].filter(Boolean).join(' ')],
            ['Operating system', visit.os],
            ['Device', visit.device_type ? visit.device_type.charAt(0).toUpperCase() + visit.device_type.slice(1) : null],
            ['Referer', visit.referer],
            ['User agent', visit.user_agent],
        ];
        var html = '<section class="rounded-lg border border-slate-100 bg-slate-50/50 p-4 mb-3">';
        html += '<p class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3 flex items-center gap-2">';
        html += '<span class="text-base">' + countryFlag(code) + '</span> ' + esc(heading) + '</p>';
        html += '<dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">';
        rows.forEach(function (r) {
            html += '<div><dt class="text-[10px] uppercase tracking-wider text-slate-500">' + esc(r[0]) + '</dt>';
            html += '<dd class="mt-0.5 text-xs font-medium text-slate-900 break-all">' + esc(r[1]) + '</dd></div>';
        });
        html += '</dl></section>';
        return html;
    }
    window.openReturnVisitorModal = function (btn) {
        var raw = btn.getAttribute('data-visitor');
        if (!raw) return;
        var data;
        try { data = JSON.parse(raw); } catch (e) { return; }
        var html = '';
        var visits = data.visits;
        if (visits && visits.checkout) {
            html += visitBlock('Checkout open (payment redirect)', visits.checkout);
        } else if (visits && visits.return) {
            html = visitBlock('Checkout visit (legacy)', visits.return);
        } else {
            html = visitBlock('Customer visit', data.primary || data.meta || {});
        }
        document.getElementById('returnVisitorModalBody').innerHTML = html;
        var m = document.getElementById('returnVisitorModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
        document.body.style.overflow = 'hidden';
    };
    window.closeReturnVisitorModal = function () {
        var m = document.getElementById('returnVisitorModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
        document.body.style.overflow = '';
    };
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeReturnVisitorModal();
    });
})();
</script>