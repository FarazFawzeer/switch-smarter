/*
 * SWITCH — one validation style for the whole system.
 *
 * Replaces the browser's own "Please fill out this field." bubble (which looks different in every
 * browser) with an inline message under the field: red outline, small icon, clear wording.
 * Works on every form automatically, including forms inside pop-ups and forms added later:
 * cancelling the `invalid` event hides the bubble, while the browser still blocks the submit.
 *
 *   ssMarkField(field, message)  → show a message under a field (also used for server-side errors)
 *   ssClearField(field)          → remove it
 *
 * A form that wants the browser's bubble back can add  data-native-validation.
 */
(function () {
    if (window.ssMarkField) return;

    // ---------- styles (self-contained, so admin, technician and login pages all look the same) ----------
    var css = ''
        + '.ss-invalid,.form-control.ss-invalid,.form-select.ss-invalid{border-color:var(--ui-red,#D64545)!important;'
        + 'box-shadow:0 0 0 3px color-mix(in srgb,var(--ui-red,#D64545) 12%,transparent)!important;background-image:none!important}'
        + '.ss-invalid:focus{box-shadow:0 0 0 3px color-mix(in srgb,var(--ui-red,#D64545) 18%,transparent)!important}'
        + '.ss-invalid-wrap{border-color:var(--ui-red,#D64545)!important;box-shadow:0 0 0 3px color-mix(in srgb,var(--ui-red,#D64545) 12%,transparent)!important}'
        + '.ss-field-error,.invalid-feedback.d-block,.tf-err{display:flex!important;align-items:flex-start;gap:6px;margin-top:6px;'
        + 'color:var(--ui-red,#D64545)!important;font-size:12.5px;font-weight:500;line-height:1.4;width:100%}'
        + '.ss-field-error::before,.invalid-feedback.d-block::before,.tf-err::before{content:"";flex:none;width:14px;height:14px;margin-top:1px;background:currentColor;'
        + '-webkit-mask:var(--ss-err-ico) center/contain no-repeat;mask:var(--ss-err-ico) center/contain no-repeat}'
        + ':root{--ss-err-ico:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'black\' stroke-width=\'2.2\' stroke-linecap=\'round\'%3E%3Ccircle cx=\'12\' cy=\'12\' r=\'9.5\'/%3E%3Cpath d=\'M12 7.5v5.2M12 16.3v.2\'/%3E%3C/svg%3E")}'
        + '.ss-field-error{animation:ss-err-in .18s ease-out}'
        + '@keyframes ss-err-in{from{opacity:0;transform:translateY(-3px)}to{opacity:1;transform:none}}'
        + '.ss-shake{animation:ss-shake .32s ease-in-out}'
        + '@keyframes ss-shake{20%,60%{transform:translateX(-3px)}40%,80%{transform:translateX(3px)}}'
        + '@media (prefers-reduced-motion:reduce){.ss-field-error,.ss-shake{animation:none}}';
    function injectCss() {
        if (document.getElementById('ss-validate-css')) return;
        var s = document.createElement('style');
        s.id = 'ss-validate-css';
        s.textContent = css;
        (document.head || document.documentElement).appendChild(s);
    }
    injectCss();

    // ---------- helpers ----------
    function labelOf(el) {
        var text = '';
        if (el.id) {
            var l = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]');
            if (l) text = l.textContent;
        }
        if (!text) {
            var own = el.closest('label');
            if (own && !own.classList.contains('form-check-label')) text = own.textContent;
        }
        if (!text) {
            // a label just before the field (e.g. <label>Reason</label><textarea>)
            for (var p = el.previousElementSibling; p; p = p.previousElementSibling) {
                if (p.tagName === 'LABEL' || p.classList.contains('form-label')) { text = p.textContent; break; }
                if (/^(INPUT|SELECT|TEXTAREA)$/.test(p.tagName)) break;
            }
        }
        if (!text) {
            var group = el.parentElement && el.parentElement.closest('.mb-3, .mb-2, .mb-4, .form-group, [class*="col-"], .col');
            var gl = group && group.querySelector('label:not(.form-check-label), .form-label');
            if (gl) text = gl.textContent;
        }
        text = (text || el.getAttribute('aria-label') || '').replace(/[*:]/g, '').replace(/\s+/g, ' ').trim();
        return text.length && text.length <= 40 ? text : '';
    }

    function messageFor(el) {
        var v = el.validity, label = labelOf(el), type = (el.type || '').toLowerCase();
        if (el.dataset.errorMessage) return el.dataset.errorMessage;
        if (v.valueMissing) {
            if (type === 'checkbox') return 'Please tick this box to continue.';
            if (type === 'radio') return label ? 'Please choose the ' + label.toLowerCase() + '.' : 'Please choose an option.';
            if (type === 'file') return label ? 'Please attach the ' + label.toLowerCase() + '.' : 'Please choose a file.';
            if (el.tagName === 'SELECT') return label ? 'Please select the ' + label.toLowerCase() + '.' : 'Please select an option.';
            return label ? label + ' is required.' : 'This field is required.';
        }
        if (v.typeMismatch) {
            if (type === 'email') return 'Enter a valid email address, e.g. name@company.com.';
            if (type === 'url') return 'Enter a valid web address, e.g. https://example.com.';
            return 'Enter a valid value.';
        }
        if (v.badInput) return type === 'number' ? 'Enter a number.' : 'Enter a valid value.';
        if (v.tooShort) return 'Use at least ' + el.minLength + ' characters (now ' + el.value.length + ').';
        if (v.tooLong) return 'Use no more than ' + el.maxLength + ' characters.';
        if (v.rangeUnderflow) return (type === 'date' ? 'Choose a date on or after ' : 'Must be ' ) + el.min + (type === 'date' ? '.' : ' or more.');
        if (v.rangeOverflow) return (type === 'date' ? 'Choose a date on or before ' : 'Must be ') + el.max + (type === 'date' ? '.' : ' or less.');
        if (v.stepMismatch) return 'Enter a valid value' + (el.step && el.step !== 'any' ? ' (steps of ' + el.step + ')' : '') + '.';
        if (v.patternMismatch) return el.title || 'Please match the requested format.';
        if (v.customError) return el.validationMessage;
        return el.validationMessage || 'Please check this field.';
    }

    // where the message goes: after the visual "box" the field lives in
    function anchorOf(el) {
        var type = (el.type || '').toLowerCase();
        if (type === 'checkbox' || type === 'radio') {
            var groupBox = el.closest('.form-check');
            if (type === 'radio' && el.name && el.form) {
                var all = el.form.querySelectorAll('input[type="radio"][name="' + el.name + '"]');
                var last = all[all.length - 1];
                groupBox = (last && last.closest('.form-check')) || groupBox;
            }
            return groupBox || el;
        }
        return el.closest('.input-group, .ss-input, .form-floating, .choices') ||
            (el.nextElementSibling && /select2|ts-wrapper/.test(el.nextElementSibling.className) ? el.nextElementSibling : null) || el;
    }

    function boxOf(el) {
        // the element that gets the red outline
        var a = el.closest('.ss-input, .choices');
        if (a) return a;
        if (el.nextElementSibling && /select2|ts-wrapper/.test(el.nextElementSibling.className)) return el.nextElementSibling;
        return el;
    }

    function noteFor(el) {
        var key = el.name || el.id;
        var anchor = anchorOf(el);
        var next = anchor.nextElementSibling;
        while (next && next.classList.contains('ss-field-error')) {
            if (next.dataset.for === key) return next;
            next = next.nextElementSibling;
        }
        return null;
    }

    window.ssMarkField = function (el, message) {
        if (!el) return;
        injectCss();
        var key = el.name || el.id || '';
        var box = boxOf(el);
        el.classList.add('is-invalid', 'ss-invalid');
        if (box !== el) box.classList.add('ss-invalid-wrap');
        el.setAttribute('aria-invalid', 'true');
        var note = noteFor(el);
        if (!note) {
            note = document.createElement('div');
            note.className = 'ss-field-error';
            note.dataset.for = key;
            note.setAttribute('role', 'alert');
            note.id = 'err-' + (key || 'f').replace(/[^\w-]/g, '_') + '-' + Math.random().toString(36).slice(2, 7);
            var anchor = anchorOf(el);
            anchor.insertAdjacentElement('afterend', note);
            // the field carries its own bottom margin (mb-3): keep the message close to it, the space below it
            var mb = parseFloat(getComputedStyle(anchor).marginBottom) || 0;
            if (mb > 8) { note.style.marginTop = (6 - mb) + 'px'; note.style.marginBottom = mb + 'px'; }
        }
        note.textContent = message;
        el.setAttribute('aria-describedby', note.id);
        // the template's own feedback element would show a second message
        var sib = el.parentElement && el.parentElement.querySelector(':scope > .invalid-feedback:not(.ss-field-error):not(.d-block)');
        if (sib) sib.style.display = 'none';
    };

    window.ssClearField = function (el) {
        if (!el) return;
        var fields = [el];
        if ((el.type || '').toLowerCase() === 'radio' && el.form && el.name) {
            fields = Array.prototype.slice.call(el.form.querySelectorAll('input[type="radio"][name="' + el.name + '"]'));
        }
        fields.forEach(function (f) {
            f.classList.remove('is-invalid', 'ss-invalid');
            f.removeAttribute('aria-invalid');
            var box = boxOf(f);
            if (box !== f) box.classList.remove('ss-invalid-wrap');
            var note = noteFor(f);
            if (note) note.remove();
        });
        // server-side message rendered next to the field (Laravel @error / ssFormErrors)
        var anchor = anchorOf(el), n = anchor.nextElementSibling;
        if (n && n.classList.contains('invalid-feedback') && n.classList.contains('d-block')) n.remove();
    };

    // make sure a field hidden in a closed tab / collapsed section / step is visible before we focus it
    function reveal(el) {
        var pane = el.closest('.tab-pane:not(.active)');
        if (pane && pane.id) {
            var trigger = document.querySelector('[data-bs-target="#' + pane.id + '"], [href="#' + pane.id + '"]');
            if (trigger) {
                if (window.bootstrap && bootstrap.Tab) bootstrap.Tab.getOrCreateInstance(trigger).show(); else trigger.click();
            }
        }
        var col = el.closest('.collapse:not(.show)');
        if (col && window.bootstrap && bootstrap.Collapse) bootstrap.Collapse.getOrCreateInstance(col, { toggle: false }).show();
    }

    // ---------- the browser's validation ----------
    var batch = [], timer = null;
    document.addEventListener('invalid', function (e) {
        var el = e.target;
        if (!el || !el.form || el.form.hasAttribute('data-native-validation')) return;
        e.preventDefault();                    // no browser bubble — the submit is still blocked
        window.ssMarkField(el, messageFor(el));
        batch.push(el);
        clearTimeout(timer);
        timer = setTimeout(function () {
            var list = batch.slice(); batch = [];
            var first = list[0];
            if (!first) return;
            reveal(first);
            var target = boxOf(first);
            setTimeout(function () {
                var visible = target.getClientRects().length > 0;
                if (visible) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.remove('ss-shake'); void target.offsetWidth; target.classList.add('ss-shake');
                    setTimeout(function () { try { first.focus({ preventScroll: true }); } catch (x) {} }, 320);
                }
                // several problems (or one we can't scroll to): a short note at the top as well
                var unique = {};
                list.forEach(function (f) { unique[f.name || f.id || Math.random()] = 1; });
                var n = Object.keys(unique).length;
                // a form that sums up its own problems (e.g. photo + signature too) sets data-ss-own-summary
                var own = first.form && first.form.hasAttribute('data-ss-own-summary');
                if (!own && (n > 1 || !visible) && window.ssDialog && ssDialog.toast) {
                    var app = document.body.classList.contains('technician-app');
                    ssDialog.toast(app ? (n > 1 ? n + ' fields need your attention' : 'Check the highlighted field')
                        : (n > 1 ? 'Please complete the ' + n + ' highlighted fields.' : 'Please complete the highlighted field.'), 'error');
                }
            }, 60);
        }, 0);
    }, true);

    // clear the message as soon as the field is fixed
    function onEdit(e) {
        var el = e.target;
        if (!el || !el.classList || !el.classList.contains('ss-invalid') && !el.classList.contains('is-invalid')) return;
        if (el.willValidate === false || el.checkValidity()) window.ssClearField(el);
        else if (el.classList.contains('ss-invalid')) window.ssMarkField(el, messageFor(el));
    }
    document.addEventListener('input', onEdit, true);
    document.addEventListener('change', onEdit, true);

    // a form that is reset starts clean
    document.addEventListener('reset', function (e) {
        var f = e.target;
        if (!f || !f.querySelectorAll) return;
        f.querySelectorAll('.ss-invalid, .is-invalid').forEach(function (el) { window.ssClearField(el); });
    }, true);
})();
