/*
 * Form errors — shown where the problem is.
 *   ssFormErrors(form, errors)  → highlights each field with its message under it and scrolls to the first.
 *                                 A pop-up is used only for messages that have no field on the page
 *                                 (or whose field can't be seen), never to repeat what is already marked.
 *   ssClearFormErrors(form)     → removes the highlights
 * `errors` is Laravel's validation bag: { "field": ["message"], "elevators.0.unit_number": [...] }.
 */
(function () {
    // "elevators.0.unit_number" → "elevators[0][unit_number]"
    const toName = key => key.split('.').map((part, i) => (i === 0 ? part : `[${part}]`)).join('');

    function findField(form, key) {
        return form.querySelector(`[name="${toName(key)}"]`)
            || form.querySelector(`[name="${toName(key)}[]"]`)
            || form.querySelector(`[name="${key}"]`)
            || form.querySelector(`[name="${key.split('.')[0]}"]`);
    }

    window.ssClearFormErrors = function (form) {
        if (!form) return;
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid', 'ss-invalid'));
        form.querySelectorAll('.ss-invalid-wrap').forEach(el => el.classList.remove('ss-invalid-wrap'));
        form.querySelectorAll('.ss-field-error').forEach(el => el.remove());
    };

    const isShown = el => !!(el && el.getClientRects().length && !el.closest('.modal:not(.show), .tab-pane:not(.active), .collapse:not(.show), [hidden]'));
    const boxOf = el => el.closest('.ss-input, .choices, .input-group') || (el.nextElementSibling && /select2|ts-wrapper/.test(el.nextElementSibling.className) ? el.nextElementSibling : el);

    window.ssFormErrors = function (form, errors, title) {
        window.ssClearFormErrors(form);
        let first = null, marked = 0;
        const loose = [];   // messages with no visible field to point at
        Object.entries(errors || {}).forEach(([key, messages]) => {
            const field = form && findField(form, key);
            const message = Array.isArray(messages) ? messages[0] : messages;
            if (!field || field.type === 'hidden' || !isShown(boxOf(field))) { loose.push(message); return; }
            marked++;
            if (window.ssMarkField) {
                window.ssMarkField(field, message);          // same look as the browser checks (public/js/ss-validate.js)
            } else {
                field.classList.add('is-invalid');
                const note = document.createElement('div');
                note.className = 'invalid-feedback d-block ss-field-error';
                note.textContent = message;
                (field.closest('.input-group') || field).insertAdjacentElement('afterend', note);
            }
            first = first || field;
        });

        const goFirst = () => {
            if (!first) return;
            const box = boxOf(first);
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.classList.remove('ss-shake'); void box.offsetWidth; box.classList.add('ss-shake');
            setTimeout(() => { try { first.focus({ preventScroll: true }); } catch (e) {} }, 350);
        };

        // a pop-up only for what can't be shown on a field
        if (loose.length) { window.ssDialog.errors(loose, title).then(goFirst); return; }
        goFirst();
        if (marked > 1 && window.ssDialog.toast) window.ssDialog.toast('Please fix the ' + marked + ' highlighted fields.', 'error');
    };
})();
