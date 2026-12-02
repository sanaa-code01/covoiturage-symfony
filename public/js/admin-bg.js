/*
 * Fond du back-office : le même relief en courbes de niveau que les bandeaux du site.
 * On ajoute un <canvas data-survey> derrière la page ; public/js/survey-map.js (chargé juste après) le dessine.
 */
(() => {
    const canvas = document.createElement('canvas');
    canvas.className = 'cm-survey';
    canvas.dataset.survey = '';
    canvas.dataset.seed = '3.4';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.prepend(canvas);
})();
