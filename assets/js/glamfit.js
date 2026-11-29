document.addEventListener("DOMContentLoaded", function () {

  // Mobile menu: a hamburger button that shows/hides the nav on small screens
  // (hidden on desktop by responsive.css).
  var header = document.querySelector("header.header");
  var nav = header ? header.querySelector(".nav") : null;
  if (header && nav && !header.querySelector(".nav-toggle")) {
    if (!nav.id) nav.id = "site-nav";
    var toggle = document.createElement("button");
    toggle.type = "button";
    toggle.className = "nav-toggle";
    toggle.setAttribute("aria-label", "Open menu");
    toggle.setAttribute("aria-controls", nav.id);
    toggle.setAttribute("aria-expanded", "false");
    toggle.innerHTML = "<span></span><span></span><span></span>";
    nav.parentNode.insertBefore(toggle, nav);
    header.classList.add("has-nav-toggle");

    var setOpen = function (open) {
      header.classList.toggle("nav-open", open);
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      toggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    };
    toggle.addEventListener("click", function () {
      setOpen(!header.classList.contains("nav-open"));
    });
    nav.addEventListener("click", function (e) {
      if (e.target.closest("a")) setOpen(false);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && header.classList.contains("nav-open")) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener("click", function (e) {
      var targetId = a.getAttribute("href");
      if (!targetId || targetId === "#") return;

      var target = document.querySelector(targetId);
      if (!target) return;

      e.preventDefault();
      target.scrollIntoView({ behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "start" });
      history.replaceState(null, "", targetId);
    });
  });

  
  // Highlight the current page in the menu. Links to a section of the home page
  // (index.php#contact) only count when that section is the one in the address bar.
  var path = window.location.pathname.split("/").pop() || "index.php";
  var hash = window.location.hash || "";
  document.querySelectorAll(".nav-link").forEach(function (link) {
    var href = link.getAttribute("href") || "";
    var parts = href.split("#");
    var page = parts[0].split("/").pop() || "index.php";
    var section = parts[1] ? "#" + parts[1] : "";
    if (page !== path) return;
    var isDefaultSection = section === "" || section === "#home";
    if ((section && section === hash) || (isDefaultSection && (hash === "" || hash === "#home"))) {
      link.classList.add("active");
    }
  });
});
