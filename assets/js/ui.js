/*
 * GlamFit – interface behaviour (vanilla JS, no dependencies).
 *  - scroll-triggered reveals and animated counters (IntersectionObserver)
 *  - toasts:            GF.toast("Saved", "success" | "error" | "info")
 *  - animated validation for every form with required/pattern/min/max fields
 *  - fetch() forms:     <form data-api="api/..." data-on-success="redirect|remove|reset">
 *    (they still work as normal forms when JavaScript is off)
 * Everything respects prefers-reduced-motion.
 */
(function () {
  "use strict";

  var reduceMotion = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
  var GF = (window.GF = window.GF || {});
  GF.reduceMotion = reduceMotion;

  /* ------------------------------------------------------------------ */
  /* Toasts                                                              */
  /* ------------------------------------------------------------------ */

  function toastStack() {
    var stack = document.querySelector(".toast-stack");
    if (!stack) {
      stack = document.createElement("div");
      stack.className = "toast-stack";
      stack.setAttribute("role", "status");
      stack.setAttribute("aria-live", "polite");
      document.body.appendChild(stack);
    }
    return stack;
  }

  GF.toast = function (message, type, timeout) {
    if (!message) return;
    type = type || "success";
    var el = document.createElement("div");
    el.className = "toast toast-" + type;
    if (type === "error") el.setAttribute("role", "alert");
    var msg = document.createElement("div");
    msg.className = "toast-msg";
    msg.textContent = message;
    var close = document.createElement("button");
    close.type = "button";
    close.className = "toast-close";
    close.setAttribute("aria-label", "Dismiss");
    close.textContent = "×";
    el.appendChild(msg);
    el.appendChild(close);
    toastStack().appendChild(el);

    requestAnimationFrame(function () { el.classList.add("is-shown"); });
    var remove = function () {
      el.classList.add("is-leaving");
      setTimeout(function () { el.remove(); }, reduceMotion ? 0 : 300);
    };
    close.addEventListener("click", remove);
    setTimeout(remove, timeout || (type === "error" ? 7000 : 4500));
  };

  /** Server-rendered messages marked data-toast="success|error" become toasts. */
  function toastServerMessages() {
    document.querySelectorAll("[data-toast]").forEach(function (el) {
      GF.toast(el.textContent.trim(), el.getAttribute("data-toast") || "info");
      el.classList.add("is-toasted");
    });
  }

  /* ------------------------------------------------------------------ */
  /* Reveal on scroll                                                    */
  /* ------------------------------------------------------------------ */

  var REVEAL =
    ".program-card, .class-card, .feature-box, .stat-box, .plan-card, .instructor, .person-block," +
    ".activity-card, .stat-card, .stats-card, .instructor-card, .about-content, .contact-form," +
    ".table-card, .recent-card, .chart-card, .earning-stat-card, .class-section, .section-title," +
    ".class-main, .class-info, .classes-card, .hero-card, .terms-page .activity-card";

  function setupReveal() {
    if (reduceMotion || !("IntersectionObserver" in window)) return;
    var items = Array.prototype.filter.call(document.querySelectorAll(REVEAL), function (el) {
      // Only things below the fold animate; what is already on screen stays put (no flash).
      return el.getBoundingClientRect().top > window.innerHeight * 0.92;
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });

    items.forEach(function (el) {
      var siblings = el.parentElement ? Array.prototype.filter.call(el.parentElement.children, function (c) {
        return c.matches(REVEAL);
      }) : [];
      el.style.setProperty("--reveal-i", Math.min(siblings.indexOf(el), 5));
      el.classList.add("reveal");
      io.observe(el);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Animated counters                                                   */
  /* ------------------------------------------------------------------ */

  var COUNTERS = ".stat-number, .stats-number, .stat-value, .stat-card .value, .stat-card h2, .earning-stat-value, .stats-card .value";

  /** Animates "$1,234" / "42" / "1.5k+" style text from 0 to its value. */
  GF.countUp = function (el, duration) {
    var text = el.textContent.trim();
    var m = text.match(/^([^0-9-]*)(-?[\d,]+(?:\.\d+)?)(.*)$/);
    if (!m) return;
    var prefix = m[1], suffix = m[3];
    var target = parseFloat(m[2].replace(/,/g, ""));
    if (!isFinite(target) || target === 0) return;
    var decimals = (m[2].split(".")[1] || "").length;
    var useCommas = m[2].indexOf(",") !== -1 || Math.abs(target) >= 1000;
    var fmt = function (v) {
      var s = v.toFixed(decimals);
      if (useCommas) s = Number(s).toLocaleString("en-US", { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
      return prefix + s + suffix;
    };
    if (reduceMotion) { el.textContent = fmt(target); return; }
    var start = null;
    duration = duration || 900;
    el.style.fontVariantNumeric = "tabular-nums";
    var step = function (t) {
      if (!start) start = t;
      var p = Math.min((t - start) / duration, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(target * eased);
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = text;
    };
    el.textContent = fmt(0);
    requestAnimationFrame(step);
  };

  function setupCounters() {
    var els = document.querySelectorAll(COUNTERS);
    if (!els.length) return;
    if (reduceMotion || !("IntersectionObserver" in window)) return;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          GF.countUp(entry.target);
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.4 });
    els.forEach(function (el) { io.observe(el); });
  }

  /* ------------------------------------------------------------------ */
  /* Animated form validation                                            */
  /* ------------------------------------------------------------------ */

  function fieldMessage(field) {
    if (field.dataset.match) {
      var other = field.form && field.form.querySelector('[name="' + field.dataset.match + '"]');
      if (other && other.value !== field.value) return "The two passwords don't match.";
    }
    if (field.validity.valid) return "";
    if (field.validity.valueMissing) return field.type === "checkbox" ? "Please tick this box to continue." : "This field is required.";
    if (field.validity.typeMismatch && field.type === "email") return "Please enter a valid email.";
    if (field.validity.tooShort) return "Please use at least " + field.minLength + " characters.";
    if (field.validity.patternMismatch && field.title) return field.title;
    return field.validationMessage;
  }

  function errorSlot(field) {
    var holder = field.type === "checkbox" || field.type === "radio" ? field.closest("label") || field : field;
    var next = holder.nextElementSibling;
    if (next && next.classList.contains("field-error")) return next;
    var slot = document.createElement("span");
    slot.className = "field-error";
    slot.id = (field.id || field.name || "f") + "-error";
    // Line the message up with the field when the field is indented inside its group.
    var indent = parseFloat(getComputedStyle(holder).marginLeft) || 0;
    if (indent > 0) slot.style.marginLeft = indent + "px";
    holder.insertAdjacentElement("afterend", slot);
    return slot;
  }

  GF.showFieldError = function (field, message) {
    if (!field) return;
    var slot = errorSlot(field);
    if (!message) {
      if (field.classList.contains("is-invalid")) {
        field.classList.remove("is-invalid");
        field.classList.add("is-valid-flash");
        setTimeout(function () { field.classList.remove("is-valid-flash"); }, 600);
      }
      field.removeAttribute("aria-invalid");
      slot.remove();
      return;
    }
    slot.textContent = message;
    field.classList.add("is-invalid");
    field.setAttribute("aria-invalid", "true");
    field.setAttribute("aria-describedby", slot.id);
    field.classList.remove("shake");
    void field.offsetWidth; // restart the animation
    field.classList.add("shake");
  };

  function validateForm(form) {
    var first = null;
    Array.prototype.forEach.call(form.elements, function (field) {
      if (!field.willValidate || field.type === "hidden" || field.disabled) return;
      if (field.type === "radio") return;
      var msg = fieldMessage(field);
      GF.showFieldError(field, msg);
      if (msg && !first) first = field;
    });
    if (first) first.focus({ preventScroll: false });
    return !first;
  }

  function setupValidation() {
    document.querySelectorAll("form").forEach(function (form) {
      var hasRules = form.querySelector("[required], [pattern], [minlength], [min], [max], [data-match], [type=email]");
      if (!hasRules || form.hasAttribute("data-no-validate")) return;
      form.noValidate = true;
      form.addEventListener("submit", function (e) {
        if (e.defaultPrevented) return;
        if (!validateForm(form)) {
          e.preventDefault();
          e.stopImmediatePropagation();
        }
      });
      form.addEventListener("input", function (e) {
        var f = e.target;
        if (f.classList && f.classList.contains("is-invalid")) GF.showFieldError(f, fieldMessage(f));
      });
      form.addEventListener("change", function (e) {
        var f = e.target;
        if (f.classList && f.classList.contains("is-invalid")) GF.showFieldError(f, fieldMessage(f));
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* fetch() forms                                                       */
  /* ------------------------------------------------------------------ */

  GF.api = function (url, options) {
    options = options || {};
    var headers = Object.assign({ Accept: "application/json" }, options.headers || {});
    return fetch(url, Object.assign({ credentials: "same-origin" }, options, { headers: headers }))
      .then(function (res) {
        return res.json().catch(function () { return { ok: false, error: { message: "Unexpected server response." } }; })
          .then(function (body) { body.status = res.status; return body; });
      });
  };

  function setupApiForms() {
    document.querySelectorAll("form[data-api]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        if (e.defaultPrevented) return; // cancelled by a confirm() or by validation
        e.preventDefault();

        var button = e.submitter || form.querySelector('[type="submit"]');
        if (button) { button.classList.add("is-loading"); button.disabled = true; }
        var data = new FormData(form);
        var token = data.get("csrf_token") || "";

        GF.api(form.getAttribute("data-api"), { method: "POST", body: data, headers: { "X-CSRF-Token": token } })
          .then(function (res) {
            if (res.ok) {
              var payload = res.data || {};
              var action = form.getAttribute("data-on-success") || "";
              var message = payload.message || form.getAttribute("data-success") || "";
              if (action === "redirect" && payload.redirect) {
                window.location.href = payload.redirect;
                return;
              }
              if (message) GF.toast(message, "success");
              if (action === "remove") {
                var row = form.closest("[data-row]");
                if (row) {
                  row.style.transition = "opacity .3s ease, transform .3s ease";
                  row.style.opacity = "0";
                  row.style.transform = "translateX(12px)";
                  setTimeout(function () {
                    var table = row.closest("table");
                    row.remove();
                    // Last row gone: show the table's empty message instead of bare headers.
                    if (table && !table.querySelector("tbody tr") && table.getAttribute("data-empty")) {
                      var note = document.createElement("p");
                      note.className = "muted";
                      note.textContent = table.getAttribute("data-empty");
                      (table.closest(".table-scroll") || table).replaceWith(note);
                    }
                  }, reduceMotion ? 0 : 300);
                }
              } else if (action === "reset") {
                form.reset();
              }
              form.dispatchEvent(new CustomEvent("gf:success", { detail: payload }));
            } else {
              var err = res.error || {};
              if (err.fields) {
                Object.keys(err.fields).forEach(function (name) {
                  var field = form.querySelector('[name="' + name + '"], [name="' + name + '[]"]');
                  if (field) GF.showFieldError(field, err.fields[name]);
                });
              }
              GF.toast(err.message || "Something went wrong. Please try again.", "error");
            }
          })
          .catch(function () {
            // Network problem: fall back to a normal form submission.
            form.removeAttribute("data-api");
            form.submit();
          })
          .finally(function () {
            if (button) { button.classList.remove("is-loading"); button.disabled = false; }
          });
      });
    });
  }

  /* ---------- Login <-> Register switch ----------
   * Chrome/Edge animate it with cross-page View Transitions (see ui.css).
   * Other browsers get a short slide out, then a slide in on the next page. */
  function setupAuthSwitch() {
    var section = document.querySelector(".register-section");
    if (!section) return;
    var root = document.documentElement;
    try {
      var dir = sessionStorage.getItem("gf-auth-dir");
      sessionStorage.removeItem("gf-auth-dir");
      if (dir && !GF.reduceMotion) {
        root.classList.add("auth-enter-" + dir);
        setTimeout(function () { root.classList.remove("auth-enter-" + dir); }, 500);
      }
    } catch (e) {}
    if ("onpagereveal" in window || GF.reduceMotion) return; // native transitions (or no motion wanted)
    document.querySelectorAll(".auth-toggle a, .auth-switch a").forEach(function (link) {
      link.addEventListener("click", function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        var toRegister = /registration\.php/.test(link.getAttribute("href"));
        var dir = toRegister ? "left" : "right";
        try { sessionStorage.setItem("gf-auth-dir", dir); } catch (err) {}
        root.classList.add("auth-leave-" + dir);
        setTimeout(function () { location.href = link.href; }, 200);
      });
    });
  }

  /* ---------- Portfolio demo ----------
   * "Use this account" types the demo email and password into the login form (so visitors see
   * the real login step), then highlights the login button. The corner note can be hidden. */
  function typeInto(field, text, done) {
    field.focus();
    field.value = "";
    if (GF.reduceMotion) {
      field.value = text;
      field.dispatchEvent(new Event("input", { bubbles: true }));
      done();
      return;
    }
    var i = 0;
    (function step() {
      field.value = text.slice(0, ++i);
      field.dispatchEvent(new Event("input", { bubbles: true }));
      if (i < text.length) setTimeout(step, 32 + Math.random() * 30);
      else setTimeout(done, 180);
    })();
  }

  function setupDemo() {
    document.querySelectorAll(".demo-fill").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var form = btn.closest("form") || document.querySelector("form input[name=password]").form;
        var email = form.querySelector("input[name=email]");
        var pass = form.querySelector("input[name=password]");
        var submit = form.querySelector("button[type=submit]");
        if (!email || !pass) return;
        var buttons = document.querySelectorAll(".demo-fill");
        buttons.forEach(function (b) { b.disabled = true; });
        if (submit) submit.classList.remove("demo-ready");
        typeInto(email, btn.getAttribute("data-demo-email"), function () {
          typeInto(pass, btn.getAttribute("data-demo-password"), function () {
            buttons.forEach(function (b) { b.disabled = false; });
            if (submit) {
              submit.focus();
              submit.classList.add("demo-ready");
            }
            if (GF.toast) GF.toast("Demo details filled in. Press the login button to sign in.", "info");
          });
        });
      });
    });

    var badge = document.querySelector(".demo-badge");
    if (badge) {
      try { if (sessionStorage.getItem("gf-demo-badge") === "hidden") badge.classList.add("is-hidden"); } catch (e) {}
      var close = badge.querySelector(".demo-badge-close");
      if (close) close.addEventListener("click", function () {
        badge.classList.add("is-hidden");
        try { sessionStorage.setItem("gf-demo-badge", "hidden"); } catch (e) {}
      });
    }
  }

  /* ------------------------------------------------------------------ */

  document.addEventListener("DOMContentLoaded", function () {
    toastServerMessages();
    setupValidation();
    setupApiForms();
    setupReveal();
    setupCounters();
    setupAuthSwitch();
    setupDemo();
  });
})();
