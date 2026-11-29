/* Runs before the page is drawn. The site has one (dark) theme.
   Marks that JavaScript is on, so the phone menu starts collapsed instead of flashing open,
   and clears the old light/dark choice that earlier versions saved. */
(function () {
  document.documentElement.classList.add("js");
  try { localStorage.removeItem("gf-theme"); } catch (e) {}
})();
