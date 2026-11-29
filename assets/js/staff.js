// GlamFit staff pages: on phones, tables are shown as one card per row.
// Each cell gets its column name (data-label) so the card can show "Name: …", "Age: …".
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("table").forEach(function (table) {
    var headers = Array.prototype.map.call(table.querySelectorAll("thead th"), function (th) {
      return th.textContent.trim();
    });
    // Very wide reports (e.g. the 14-column yearly history) stay as scrollable tables.
    if (headers.length === 0 || headers.length > 8) return;

    table.classList.add("gf-stack");
    table.querySelectorAll("tbody tr, tfoot tr").forEach(function (tr) {
      var col = 0;
      Array.prototype.forEach.call(tr.children, function (cell) {
        if (cell.colSpan > 1) {
          cell.classList.add("gf-full");
        } else if (headers[col]) {
          cell.setAttribute("data-label", headers[col]);
        }
        col += cell.colSpan || 1;
      });
    });
  });
});
