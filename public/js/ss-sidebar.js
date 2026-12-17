/*
 | Collapsed (icon-only) sidebar: one clean menu beside the icon.
 | Pointing at an icon shows its name; for a group it shows the name and its pages in a single panel.
 | Works with mouse, touch (tap) and keyboard (Tab, arrows, Esc).
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var nav = document.getElementById('navbar-nav');
    if (!nav) return;

    var sidebar = nav.closest('.ss-sidebar');
    var fly = document.createElement('div');
    fly.className = 'ss-fly';
    fly.id = 'ssFly';
    document.body.appendChild(fly);

    var current = null, closeTimer = null;
    var collapsed = function () { return root.getAttribute('data-sidebar-size') === 'condensed'; };
    var linkOf = function (item) { return item.querySelector(':scope > .nav-link'); };
    var isGroup = function (item) { return linkOf(item).classList.contains('menu-arrow'); };

    function close() {
        clearTimeout(closeTimer);
        if (!current) return;
        current.classList.remove('ss-fly-on');
        current = null;
        fly.classList.remove('show');
    }

    function closeSoon() {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(close, 160); // time to move the mouse from the icon to the panel
    }

    // level with the icon, and always fully on screen
    function place() {
        if (!current) return;
        var row = linkOf(current).getBoundingClientRect(), side = sidebar.getBoundingClientRect();
        var top = isGroup(current) ? row.top : row.top + (row.height - fly.offsetHeight) / 2;
        top = Math.max(8, Math.min(top, window.innerHeight - fly.offsetHeight - 8));
        fly.style.left = Math.round(side.right + 8) + 'px';
        fly.style.top = Math.round(top) + 'px';
    }

    function open(item) {
        clearTimeout(closeTimer);
        if (!collapsed() || item === current) return;
        if (current) current.classList.remove('ss-fly-on');
        current = item;
        item.classList.add('ss-fly-on');

        var link = linkOf(item), group = isGroup(item);
        fly.innerHTML = '';
        fly.classList.toggle('is-label', !group);

        var title = document.createElement('div');
        title.className = 'ss-fly-title';
        title.textContent = link.querySelector('.nav-text').textContent.trim();
        fly.appendChild(title);

        if (group) {
            item.querySelectorAll('.sub-nav-link').forEach(function (a) {
                var copy = a.cloneNode(true);
                copy.className = 'ss-fly-link' + (a.classList.contains('active') ? ' active' : '');
                fly.appendChild(copy);
            });
        } else {
            var badge = link.querySelector('.ss-nav-badge');
            if (badge) title.appendChild(badge.cloneNode(true));
        }

        place();
        fly.classList.add('show');
    }

    nav.querySelectorAll(':scope > .nav-item').forEach(function (item) {
        item.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') open(item); });
        item.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') closeSoon(); });
        linkOf(item).addEventListener('focus', function () { if (this.matches(':focus-visible')) open(item); });
    });
    fly.addEventListener('pointerenter', function () { clearTimeout(closeTimer); });
    fly.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') closeSoon(); });

    // a group icon opens its panel instead of unfolding the (hidden) list inside the narrow sidebar
    sidebar.addEventListener('click', function (e) {
        var link = e.target.closest('.nav-link.menu-arrow');
        if (!link || !collapsed()) return;
        e.preventDefault();
        e.stopPropagation();
        open(link.parentElement);
    }, true);

    document.addEventListener('click', function (e) {
        if (current && !fly.contains(e.target) && !sidebar.contains(e.target)) close();
    });

    document.addEventListener('keydown', function (e) {
        if (!current) return;
        var links = Array.prototype.slice.call(fly.querySelectorAll('.ss-fly-link'));
        var at = links.indexOf(document.activeElement), link = linkOf(current);
        if (e.key === 'Escape') { if (at > -1) link.focus(); close(); return; }
        if (!links.length) return;
        if (at === -1 && document.activeElement === link && (e.key === 'ArrowRight' || e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault(); links[0].focus();
        } else if (at > -1 && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault(); links[(at + (e.key === 'ArrowDown' ? 1 : links.length - 1)) % links.length].focus();
        } else if (at > -1 && e.key === 'ArrowLeft') {
            e.preventDefault(); link.focus();
        } else if (at > -1 && e.key === 'Tab') {
            e.preventDefault(); link.focus(); close();
        }
    });

    window.addEventListener('resize', close);
    // opened while the sidebar was still shrinking: follow it to its final edge
    if (window.ResizeObserver) new ResizeObserver(place).observe(sidebar);
    sidebar.addEventListener('scroll', close, true);
    new MutationObserver(close).observe(root, { attributes: true, attributeFilter: ['data-sidebar-size'] });
})();
