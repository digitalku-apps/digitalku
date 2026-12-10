/* Programme finder for the admission theme: filters the programme cards by level and text. Without JS the finder stays hidden and all programmes show. */
(function () {
    var finder = document.querySelector('[data-ad-finder]');
    if (!finder) { return; }
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-ad-program]'));
    var level = finder.querySelector('[data-ad-level]');
    var query = finder.querySelector('[data-ad-query]');
    var empty = document.querySelector('[data-ad-empty]');
    finder.hidden = false;

    function apply() {
        var l = level ? level.value : '';
        var q = query ? query.value.trim().toLowerCase() : '';
        var shown = 0;
        cards.forEach(function (card) {
            var ok = (!l || card.getAttribute('data-level') === l) && (!q || card.getAttribute('data-text').indexOf(q) !== -1);
            card.hidden = !ok;
            if (ok) { shown++; }
        });
        if (empty) { empty.hidden = shown !== 0; }
    }

    finder.addEventListener('submit', function (e) { e.preventDefault(); apply(); });
    if (level) { level.addEventListener('change', apply); }
    if (query) { query.addEventListener('input', apply); }
})();
