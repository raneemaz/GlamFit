document.addEventListener("DOMContentLoaded", function () {
  
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener("click", function (e) {
      var targetId = a.getAttribute("href");
      if (!targetId || targetId === "#") return;

      var target = document.querySelector(targetId);
      if (!target) return;

      e.preventDefault();
      target.scrollIntoView({ behavior: "smooth", block: "start" });
      history.replaceState(null, "", targetId);
    });
  });

  
  var path = window.location.pathname.split("/").pop() || "index.php";

  document.querySelectorAll(".nav-link").forEach(function (link) {
    var href = link.getAttribute("href") || "";
    var hrefPage = href.split("#")[0].split("/").pop();

    
    if ((path === "index.php" || path === "index.html") && (hrefPage === "index.php" || hrefPage === "index.html")) {
      link.classList.add("active");
      return;
    }

    if (hrefPage && hrefPage === path) {
      link.classList.add("active");
    }
  });
});
