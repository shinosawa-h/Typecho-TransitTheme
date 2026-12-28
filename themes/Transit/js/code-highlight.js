(function () {
    'use strict';

    function highlight() {
        var content = document.querySelector('.post-content');

        if (
            !content ||
            !window.Prism ||
            typeof window.Prism.highlightAllUnder !== 'function'
        ) {
            return;
        }

        window.Prism.highlightAllUnder(content);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', highlight);
    } else {
        highlight();
    }
})();
