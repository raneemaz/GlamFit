/* Runs before the page is drawn: applies the saved (or system) theme so there is no flash. */
(function () {
  try {
    var saved = localStorage.getItem("gf-theme");
    var theme = saved || (window.matchMedia && matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark");
    document.documentElement.setAttribute("data-theme", theme);
  } catch (e) {
    document.documentElement.setAttribute("data-theme", "dark");
  }
})();
