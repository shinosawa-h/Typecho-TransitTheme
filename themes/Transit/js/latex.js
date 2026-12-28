(function () {
    'use strict';

    function render() {
        var content = document.querySelector('.post-content');
        if (!content || typeof window.renderMathInElement !== 'function') {
            return;
        }

        window.renderMathInElement(content, {
            delimiters: [
                { left: '$$', right: '$$', display: true },
                { left: '$', right: '$', display: false },
                { left: '\\(', right: '\\)', display: false },
                { left: '\\[', right: '\\]', display: true },
                { left: '\\begin{equation}', right: '\\end{equation}', display: true },
                { left: '\\begin{align}', right: '\\end{align}', display: true },
                { left: '\\begin{alignat}', right: '\\end{alignat}', display: true },
                { left: '\\begin{gather}', right: '\\end{gather}', display: true },
                { left: '\\begin{CD}', right: '\\end{CD}', display: true }
            ]
        });

        var rendered = content.querySelectorAll('.katex, .katex-display, .katex-error');
        for (var i = 0; i < rendered.length; i++) {
            rendered[i].setAttribute('data-typography', 'skip');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', render);
    } else {
        render();
    }
})();
