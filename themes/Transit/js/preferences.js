/*!
 * Transit display preferences.
 *
 * Loaded synchronously from header.php so a saved theme is applied before the
 * first paint. The settings menu is progressive: without JavaScript the CSS
 * :has() fallback still switches color-scheme, and the mige options are hidden.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    root.classList.add('js');

    function readPreference(key) {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    var savedTheme = readPreference('transit-theme');
    if (savedTheme === 'light' || savedTheme === 'dark') {
        root.setAttribute('data-theme', savedTheme);
    }
    if (readPreference('transit-mige') === 'off') {
        root.setAttribute('data-mige', 'off');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var radios = document.querySelectorAll('input[name="transit-theme"]');
        var currentTheme = savedTheme === 'light' || savedTheme === 'dark' ? savedTheme : 'auto';

        function setTheme(theme) {
            if (theme === 'light' || theme === 'dark') {
                root.setAttribute('data-theme', theme);
            } else {
                root.removeAttribute('data-theme');
            }
            radios.forEach(function (radio) {
                radio.checked = radio.value === theme;
            });
            try {
                localStorage.setItem('transit-theme', theme);
            } catch (e) {}
        }

        radios.forEach(function (radio) {
            radio.checked = radio.value === currentTheme;
            radio.addEventListener('change', function () {
                if (radio.checked) {
                    setTheme(radio.value);
                }
            });
        });

        var migeRadios = document.querySelectorAll('input[name="transit-mige"]');
        var content = document.querySelector('.post-content');

        function setMige(enabled) {
            root.setAttribute('data-mige', enabled ? 'on' : 'off');
            migeRadios.forEach(function (radio) {
                radio.checked = radio.value === (enabled ? 'on' : 'off');
            });
            try {
                localStorage.setItem('transit-mige', enabled ? 'on' : 'off');
            } catch (e) {}
            if (!content || !window.MIGE) {
                return;
            }
            if (enabled) {
                window.MIGE.attach(content);
            } else if (content.__mige) {
                content.__mige.detach();
            }
        }

        if (migeRadios.length) {
            var initialMige = readPreference('transit-mige') !== 'off';
            migeRadios.forEach(function (radio) {
                radio.checked = radio.value === (initialMige ? 'on' : 'off');
                radio.addEventListener('change', function () {
                    if (radio.checked) {
                        setMige(radio.value === 'on');
                    }
                });
            });
        }

        var settings = document.querySelector('.settings-menu');
        if (settings) {
            document.addEventListener('click', function (event) {
                if (settings.open && !settings.contains(event.target)) {
                    settings.open = false;
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && settings.open) {
                    settings.open = false;
                    var summary = settings.querySelector('summary');
                    if (summary) {
                        summary.focus();
                    }
                }
            });
        }

        var toc = document.querySelector('.post-toc-details');
        var compact = window.matchMedia('(max-width: 939px)');
        if (toc && compact.matches) {
            toc.open = false;
        }
        if (compact.addEventListener) {
            compact.addEventListener('change', function (event) {
                if (toc && event.matches) {
                    toc.open = false;
                }
            });
        }
    });
})();
