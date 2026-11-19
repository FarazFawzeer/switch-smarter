/*
 * Form errors as a pop-up (not a message hidden at the top of the page) — Rev 9.
 *   ssFormErrors(form, errors)  → highlights each field, adds the message under it, shows one pop-up
 *   ssClearFormErrors(form)     → removes the highlights
 * `errors` is Laravel's validation bag: { "field": ["message"], "elevators.0.unit_number": [...] }.
 */
(function () {
    const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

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
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.ss-field-error').forEach(el => el.remove());
    };

    window.ssFormErrors = function (form, errors, title) {
        window.ssClearFormErrors(form);
        let first = null;
        Object.entries(errors || {}).forEach(([key, messages]) => {
            const field = form && findField(form, key);
            if (!field || field.type === 'hidden') return;
            field.classList.add('is-invalid');
            const note = document.createElement('div');
            note.className = 'invalid-feedback d-block ss-field-error';
            note.textContent = Array.isArray(messages) ? messages[0] : messages;
            (field.closest('.input-group') || field).insertAdjacentElement('afterend', note);
            first = first || field;
        });

        const list = Object.values(errors || {}).flat();
        const show = () => first && first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: title || 'Please check the form',
                html: '<ul class="text-start mb-0" style="padding-left:18px;">' + list.map(m => `<li>${esc(m)}</li>`).join('') + '</ul>',
                confirmButtonText: 'OK, fix it',
            }).then(show);
        } else {
            alert(list.join('\n'));
            show();
        }
    };
})();
