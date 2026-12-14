(function () {
    'use strict';

    // 1. Brands / Manufacturers live search filter
    function initBrandSearch() {
        var input = document.getElementById('zandersBrandSearch');
        var cols = document.querySelectorAll('.zanders-brand-col');
        var empty = document.getElementById('zandersBrandsEmpty');
        if (!input || !cols.length) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            cols.forEach(function (col) {
                var match = !q || (col.getAttribute('data-brand-name') || '').indexOf(q) !== -1;
                col.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (empty) {
                empty.classList.toggle('d-none', visible > 0);
            }
        });
    }

    // 2. Active filter chip group-name prefix (e.g. "Manufacturer: Lee Precision")
    function initFilterGroupPrefix() {
        function annotateActiveFilters() {
            document.querySelectorAll('.filter-panel-active-container .filter-active').forEach(function (chip) {
                if (chip.querySelector('.zanders-filter-group-prefix')) return;
                var removeBtn = chip.querySelector('.filter-active-remove');
                var id = removeBtn ? removeBtn.getAttribute('data-id') : null;
                if (!id) return;

                var input = document.getElementById(id) || document.querySelector('input[value="' + CSS.escape(id) + '"]');
                var groupItem = input ? input.closest('.filter-panel-item') : null;
                var toggle = groupItem ? groupItem.querySelector('.filter-panel-item-toggle') : null;
                if (!toggle) return;

                var clone = toggle.cloneNode(true);
                clone.querySelectorAll('.filter-multi-select-count, .icon, svg').forEach(function (el) { el.remove(); });
                var groupName = clone.textContent.trim();
                if (!groupName) return;

                var prefix = document.createElement('span');
                prefix.className = 'zanders-filter-group-prefix fw-bold me-1';
                prefix.textContent = groupName + ': ';
                chip.insertBefore(prefix, chip.firstChild);
            });
        }

        annotateActiveFilters();
        var container = document.querySelector('.filter-panel-active-container');
        if (container) {
            new MutationObserver(annotateActiveFilters).observe(container, { childList: true, subtree: true });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initBrandSearch();
        initFilterGroupPrefix();
    });
})();

