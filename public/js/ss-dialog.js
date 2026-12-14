/*
 * SWITCH dialogs — one pop-up design for the whole system (office + technician app). No dependencies.
 *
 *   ssDialog.alert({ type, title, message })                → Promise
 *   ssDialog.confirm({ title, message, confirmText, danger }) → Promise<boolean>
 *   ssDialog.errors(errors, title)                           → Promise   (Laravel error bag, array or text)
 *   ssDialog.toast(message, type)                            → short "Saved" style note
 *   ssDialog.done(message, then)                             → the ONE way to confirm a success: a toast;
 *        then = 'reload' or a URL → the page moves on at once and the toast shows on the next page
 *
 * type: error | warning | success | info | question. `message` is plain text; `html` is trusted markup.
 * When SweetAlert is on the page, its pop-ups are given the same look (see the bottom of this file).
 */
(function () {
    'use strict';

    var ICONS = {
        error: '<path d="M12 8v4.5M12 16h.01"/><circle cx="12" cy="12" r="9"/>',
        warning: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        success: '<path d="M20 6 9 17l-5-5"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4.5M12 8h.01"/>',
        question: '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4M12 17h.01"/>'
    };
    function svg(type) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + (ICONS[type] || ICONS.info) + '</svg>';
    }
    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    // "a<br>b" or "a\nb" → ['a', 'b'];  { field: ['msg'] } → ['msg']
    function toList(errors) {
        if (!errors) return [];
        if (typeof errors === 'string') return errors.split(/<br\s*\/?>|\n/i).map(function (s) { return s.replace(/<[^>]+>/g, '').trim(); }).filter(Boolean);
        if (Array.isArray(errors)) return errors.reduce(function (all, e) { return all.concat(toList(e)); }, []);
        if (typeof errors === 'object') return toList(Object.keys(errors).map(function (k) { return errors[k]; }));
        return [String(errors)];
    }

    var queue = Promise.resolve();

    function open(opts) {
        // one dialog at a time: the next waits for the current one to close
        var run = queue.then(function () { return show(opts || {}); });
        queue = run.catch(function () {});
        return run;
    }

    function show(o) {
        return new Promise(function (resolve) {
            var type = o.type || 'info';
            var hasCancel = !!o.cancelText;
            var btnClass = o.danger ? 'ssd-btn-danger' : (o.tone === 'success' ? 'ssd-btn-success' : 'ssd-btn-primary');
            var lastFocus = document.activeElement;

            var back = document.createElement('div');
            back.className = 'ssd-backdrop';
            var id = 'ssd-' + Math.random().toString(36).slice(2, 8);
            var body = o.html != null ? o.html : (o.message ? '<p>' + esc(o.message).replace(/\n/g, '<br>') + '</p>' : '');
            var list = o.list && o.list.length ? '<ul class="ssd-list">' + o.list.map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('') + '</ul>' : '';

            back.innerHTML =
                '<div class="ssd" role="' + (hasCancel ? 'alertdialog' : 'dialog') + '" aria-modal="true" aria-labelledby="' + id + '-t" aria-describedby="' + id + '-b">'
                + '<div class="ssd-head">'
                + '<span class="ssd-icon ssd-icon-' + type + '">' + svg(type) + '</span>'
                + '<div class="ssd-main">'
                + '<h2 class="ssd-title" id="' + id + '-t">' + esc(o.title || '') + '</h2>'
                + '<div class="ssd-body" id="' + id + '-b">' + body + list + '</div>'
                + '</div></div>'
                + '<div class="ssd-actions">'
                + (hasCancel ? '<button type="button" class="ssd-btn ssd-btn-light" data-ssd="0">' + esc(o.cancelText) + '</button>' : '')
                + '<button type="button" class="ssd-btn ' + btnClass + '" data-ssd="1">' + esc(o.confirmText || 'OK') + '</button>'
                + '</div></div>';

            function close(result) {
                document.removeEventListener('keydown', onKey, true);
                back.classList.remove('ssd-in');
                setTimeout(function () {
                    back.remove();
                    if (!document.querySelector('.ssd-backdrop')) document.body.classList.remove('ssd-open');
                    if (lastFocus && lastFocus.focus) { try { lastFocus.focus({ preventScroll: true }); } catch (e) {} }
                    resolve(result);
                }, 160);
            }
            function onKey(e) {
                if (e.key === 'Escape') { e.preventDefault(); close(false); }
                if (e.key === 'Tab') { // keep focus inside the dialog
                    var b = back.querySelectorAll('button');
                    if (e.shiftKey && document.activeElement === b[0]) { e.preventDefault(); b[b.length - 1].focus(); }
                    else if (!e.shiftKey && document.activeElement === b[b.length - 1]) { e.preventDefault(); b[0].focus(); }
                }
            }
            back.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-ssd]');
                if (btn) close(btn.getAttribute('data-ssd') === '1');
                else if (e.target === back) close(false);
            });
            document.addEventListener('keydown', onKey, true);

            document.body.appendChild(back);
            document.body.classList.add('ssd-open');
            requestAnimationFrame(function () {
                back.classList.add('ssd-in');
                var focus = back.querySelector(o.danger && hasCancel ? '[data-ssd="0"]' : '[data-ssd="1"]');
                if (focus) focus.focus({ preventScroll: true });
            });
        });
    }

    var toastWrap;
    function toast(message, type) {
        if (!toastWrap || !document.body.contains(toastWrap)) {
            toastWrap = document.createElement('div');
            toastWrap.className = 'ssd-toast-wrap';
            toastWrap.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastWrap);
        }
        type = type || 'success';
        var t = document.createElement('div');
        t.className = 'ssd-toast';
        t.setAttribute('role', 'status');
        t.innerHTML = '<span class="ssd-icon ssd-icon-' + type + '">' + svg(type) + '</span><span>' + esc(message) + '</span>';
        toastWrap.appendChild(t);
        requestAnimationFrame(function () { t.classList.add('ssd-in'); });
        setTimeout(function () { t.classList.remove('ssd-in'); setTimeout(function () { t.remove(); }, 250); }, 2600);
    }

    // success = a quiet toast, never a pop-up to click away. If the page reloads or moves on,
    // the message is carried over and shown there, so it isn't lost mid-read.
    function done(message, then) {
        message = message || 'Saved.';
        if (!then) { toast(message, 'success'); return; }
        try { sessionStorage.setItem('ss-flash', message); } catch (e) { /* private mode: just move on */ }
        if (then === 'reload') window.location.reload(); else window.location.href = then;
    }
    function showFlash() {
        var m = null;
        try { m = sessionStorage.getItem('ss-flash'); sessionStorage.removeItem('ss-flash'); } catch (e) {}
        if (m) setTimeout(function () { toast(m, 'success'); }, 150);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', showFlash); else showFlash();

    window.ssDialog = {
        open: open,
        alert: function (o) {
            if (typeof o === 'string') o = { title: o };
            return open(Object.assign({ type: 'info', confirmText: 'OK' }, o));
        },
        confirm: function (o) {
            if (typeof o === 'string') o = { title: o };
            return open(Object.assign({ type: o && o.danger ? 'warning' : 'question', confirmText: 'Continue', cancelText: 'Cancel' }, o));
        },
        errors: function (errors, title, message) {
            var list = toList(errors);
            if (!title && list.length === 1) {
                var m = list[0];
                title = /\d\s?m from|within \d+\s?m|too far/i.test(m) ? 'Too far from the site'
                    : /location|gps/i.test(m) ? 'Location needed'
                    : /internet|connection|signal|reach the server/i.test(m) ? 'No connection'
                    : /session has expired|log in again/i.test(m) ? 'Session expired'
                    : /photo/i.test(m) ? 'Photo needed'
                    : /signature/i.test(m) ? 'Signature needed'
                    : 'Please check this';
            }
            return open({
                type: 'error',
                title: title || (list.length > 1 ? 'Please fix the following' : 'Please check this'),
                message: message || (list.length > 1 ? 'A few details need your attention before you can continue.' : ''),
                list: list.length > 1 ? list : [],
                html: list.length === 1 && !message ? '<p>' + esc(list[0]) + '</p>' : undefined,
                confirmText: document.body.classList.contains('technician-app') ? 'OK' : 'OK, got it'
            });
        },
        toast: toast,
        done: done,
        toList: toList,
        svg: svg
    };

    /* ---- SweetAlert pop-ups in the same design ---- */
    function themeSwal() {
        var S = window.Swal;
        if (!S || S.__ssd) return;
        var fire = S.fire.bind(S);
        S.fire = function (a, b, c) {
            var o = (a && typeof a === 'object') ? Object.assign({}, a) : { title: a, html: b, icon: c };
            var red = /^(#d33|#dc3545|#d64545|#d92d20|red)$/i.test(String(o.confirmButtonColor || '').trim());
            var green = /^(#2e9e5b|#28a745|#198754|#1e9e74|green)$/i.test(String(o.confirmButtonColor || '').trim());
            var hasForm = /<(input|select|textarea|form)\b/i.test(String(o.html || '')) || !!o.input;
            delete o.confirmButtonColor; delete o.cancelButtonColor;

            if (o.icon && !o.iconHtml) o.iconHtml = svg(o.icon);
            var cc = o.customClass || {};
            o.customClass = Object.assign({}, cc, {
                popup: ['ssd-swal', o.icon ? 'ssd-has-icon' : '', cc.popup || ''].join(' ').trim(),
                confirmButton: 'ssd-btn ' + (red ? 'ssd-btn-danger' : (green ? 'ssd-btn-success' : 'ssd-btn-primary')) + ' ' + (cc.confirmButton || ''),
                denyButton: 'ssd-btn ssd-btn-light ' + (cc.denyButton || ''),
                cancelButton: 'ssd-btn ssd-btn-light ' + (cc.cancelButton || '')
            });
            o.buttonsStyling = false;
            if (o.reverseButtons === undefined) o.reverseButtons = true;     // Cancel left, main action right
            if (!o.width) o.width = hasForm ? '32rem' : '440px';
            if (o.showClass === undefined) o.showClass = { popup: 'swal2-noanimation', backdrop: 'swal2-noanimation' };
            if (o.hideClass === undefined) o.hideClass = { popup: '', backdrop: '' };
            return fire(o);
        };
        S.__ssd = true;
    }
    themeSwal();
    if (!window.Swal) document.addEventListener('DOMContentLoaded', themeSwal);
})();
