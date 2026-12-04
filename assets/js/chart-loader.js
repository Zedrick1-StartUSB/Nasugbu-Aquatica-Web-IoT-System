(function () {
    'use strict';

    var sources = [
        '../../assets/js/chart.umd.min.js',
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js'
    ];

    function loadSource(index) {
        var script = document.createElement('script');
        script.src = sources[index];
        script.onload = function () {
            document.dispatchEvent(new Event('aquatica:chart-ready'));
        };
        script.onerror = function () {
            if (index + 1 < sources.length) {
                loadSource(index + 1);
                return;
            }
            document.dispatchEvent(new Event('aquatica:chart-error'));
        };
        document.head.appendChild(script);
    }

    loadSource(0);
}());
