/*
 | Table headings stay on screen while a long list scrolls.
 |
 | Wide lists scroll sideways inside .table-responsive, and that box stops CSS "sticky" from working
 | against the page. So the real heading row (with its filters and tick box) moves into a bar just above
 | the list that sticks under the top bar. A plain copy stays in the table, hidden behind the bar's place:
 | it keeps the column widths right and gives screen readers their headings.
 | Runs on every list by itself; add data-no-sticky to a table to leave it out.
 */
(function () {
    'use strict';

    var MIN_ROWS = 6; // shorter lists never scroll out of view
    var topbar = document.querySelector('.app-topbar');
    var bars = [];

    function plainCopy(thead) {
        var copy = thead.cloneNode(true);
        copy.querySelectorAll('.dropdown-menu').forEach(function (el) { el.remove(); });
        copy.querySelectorAll('[id], [name], [form], [data-bs-toggle]').forEach(function (el) {
            ['id', 'name', 'form', 'data-bs-toggle'].forEach(function (a) { el.removeAttribute(a); });
        });
        copy.querySelectorAll('a, button, input, select').forEach(function (el) {
            el.removeAttribute('href'); el.tabIndex = -1; el.setAttribute('aria-hidden', 'true');
            if ('disabled' in el) el.disabled = true;
        });
        return copy;
    }

    function setUp(wrap) {
        var table = wrap.querySelector(':scope > table');
        if (!table || !table.tHead || !table.tBodies[0] || table.hasAttribute('data-no-sticky')) return;
        if (table.tBodies[0].rows.length < MIN_ROWS || table.tHead.rows.length !== 1 || wrap.closest('.modal, #liveActivity')) return;
        if (table.tHead.querySelector('[colspan]')) return;

        var radius = getComputedStyle(wrap).borderRadius;
        var real = table.tHead, copy = plainCopy(real);

        var bar = document.createElement('div');
        bar.className = 'table-responsive ss-thead';
        var head = document.createElement('table');
        head.className = table.className;
        head.style.cssText = table.style.cssText;
        bar.appendChild(head);

        wrap.parentNode.insertBefore(bar, wrap);
        table.insertBefore(copy, real);
        head.appendChild(real);
        wrap.style.borderRadius = radius;
        bar.style.borderRadius = radius;
        wrap.classList.add('ss-has-thead');

        // a parent that cuts off its overflow would also stop the bar from sticking; "clip" looks the same but does not
        for (var p = bar.parentElement; p && p !== document.body && !p.classList.contains('page-content'); p = p.parentElement) {
            if (getComputedStyle(p).overflowY === 'hidden') p.style.overflow = 'clip';
        }

        var cells = real.rows[0].cells, twins = copy.rows[0].cells;
        function size() {
            if (!table.offsetWidth) return; // in a closed tab: sized when it opens
            var widths = Array.prototype.map.call(twins, function (c) { return c.getBoundingClientRect().width; });
            head.style.setProperty('width', table.getBoundingClientRect().width + 'px', 'important');
            widths.forEach(function (w, i) {
                ['width', 'min-width', 'max-width'].forEach(function (k) { cells[i].style.setProperty(k, w + 'px', 'important'); });
            });
            table.style.marginTop = -copy.getBoundingClientRect().height + 'px';
            bar.scrollLeft = wrap.scrollLeft;
        }

        // heading and list scroll sideways together; each ignores the echo of the other's move,
        // otherwise a fast swipe would be pulled back a step and stutter
        var echo = null;
        function follow(from, to) {
            from.addEventListener('scroll', function () {
                if (echo && echo.el === from && Math.abs(echo.x - from.scrollLeft) < 1) { echo = null; return; }
                if (Math.abs(to.scrollLeft - from.scrollLeft) < 1) return;
                if (from === bar && echo) { echo = null; return; }
                to.scrollLeft = from.scrollLeft;
                echo = { el: to, x: to.scrollLeft };
            }, { passive: true });
        }
        follow(wrap, bar);
        follow(bar, wrap);
        new ResizeObserver(size).observe(table);
        size();
        bars.push(bar);
    }

    function offset() { return topbar ? topbar.offsetHeight : 0; }
    function setOffset() { document.documentElement.style.setProperty('--ss-thead-top', offset() + 'px'); }
    function mark() {
        var top = offset();
        bars.forEach(function (bar) {
            var stuck = bar.getBoundingClientRect().top <= top + .5 && bar.parentElement.getBoundingClientRect().bottom > top;
            bar.classList.toggle('is-stuck', stuck);
        });
    }

    if (!window.ResizeObserver) return;
    document.querySelectorAll('.page-content .table-responsive').forEach(setUp);
    if (!bars.length) return;
    setOffset();
    mark();
    window.addEventListener('scroll', mark, { passive: true });
    window.addEventListener('resize', function () { setOffset(); mark(); });
})();
