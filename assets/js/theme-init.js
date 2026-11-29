/* Runs before the page is drawn: applies the saved (or system) theme so there is no flash,
   and marks that JavaScript is on (so the phone menu starts collapsed instead of flashing open). */
(function () {
  var root = document.documentElement;
  root.classList.add("js");
  try {
    var saved = localStorage.getItem("gf-theme");
    var theme = saved || (window.matchMedia && matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark");
    root.setAttribute("data-theme", theme);
  } catch (e) {
    root.setAttribute("data-theme", "dark");
  }
})();
