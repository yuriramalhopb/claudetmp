(function () {
  var t = null;
  try { t = localStorage.getItem('alterarad-theme'); } catch (e) {}
  if (t === 'light' || t === 'dark') document.documentElement.setAttribute('data-theme', t);
})();
