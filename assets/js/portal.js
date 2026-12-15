(function () {
  "use strict";

  var body = document.body;
  var menuButton = document.querySelector("[data-menu-toggle]");
  var closeButton = document.querySelector("[data-menu-close]");

  function closeMenu() {
    body.classList.remove("cu-menu-open");
    if (menuButton) menuButton.setAttribute("aria-expanded", "false");
  }

  if (menuButton) {
    menuButton.addEventListener("click", function () {
      var open = body.classList.toggle("cu-menu-open");
      menuButton.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }
  if (closeButton) closeButton.addEventListener("click", closeMenu);
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") closeMenu();
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
      var search = document.querySelector(".cu-top-search input");
      if (search) {
        event.preventDefault();
        search.focus();
      }
    }
  });
  document.addEventListener("click", function (event) {
    if (!body.classList.contains("cu-menu-open")) return;
    var sidebar = document.querySelector(".cu-sidebar");
    if (sidebar && !sidebar.contains(event.target) && !menuButton.contains(event.target)) closeMenu();
  });

  document.querySelectorAll("[data-cu-dismiss], .cu-notice-close").forEach(function (button) {
    button.addEventListener("click", function () {
      var notice = button.closest(".cu-notice");
      if (notice) notice.remove();
    });
  });

  document.querySelectorAll("[data-table-search]").forEach(function (input) {
    var selector = input.getAttribute("data-table-search");
    var table = selector ? document.querySelector(selector) : null;
    if (!table) return;
    input.addEventListener("input", function () {
      var query = input.value.trim().toLowerCase();
      table.querySelectorAll("tbody tr").forEach(function (row) {
        var text = (row.getAttribute("data-search") || row.textContent || "").toLowerCase();
        row.hidden = query && text.indexOf(query) === -1;
      });
    });
  });

  document.querySelectorAll("[data-cu-print]").forEach(function (button) {
    button.addEventListener("click", function () { window.print(); });
  });

  document.querySelectorAll("[data-cu-export]").forEach(function (button) {
    button.addEventListener("click", function () {
      var selector = button.getAttribute("data-cu-export");
      var table = selector ? document.querySelector(selector) : null;
      if (!table) return;
      var rows = Array.from(table.querySelectorAll("tr")).filter(function (row) { return !row.hidden; });
      var csv = rows.map(function (row) {
        return Array.from(row.querySelectorAll("th,td")).map(function (cell) {
          var value = (cell.innerText || "").replace(/\s+/g, " ").trim();
          return '"' + value.replace(/"/g, '""') + '"';
        }).join(",");
      }).join("\r\n");
      var blob = new Blob(["\uFEFF" + csv], { type: "text/csv;charset=utf-8;" });
      var link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = button.getAttribute("data-filename") || (window.cuPortal && window.cuPortal.exportName) || "course-report.csv";
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(link.href);
    });
  });

  document.querySelectorAll("[data-fill-status]").forEach(function (button) {
    button.addEventListener("click", function () {
      var status = button.getAttribute("data-fill-status") || "present";
      document.querySelectorAll('.cu-status-select[name^="attendance["]').forEach(function (select) {
        select.value = status;
      });
    });
  });

  function gradeFor(percent) {
    if (percent >= 80) return "A+";
    if (percent >= 74) return "A";
    if (percent >= 70) return "A-";
    if (percent >= 65) return "B+";
    if (percent >= 60) return "B";
    if (percent >= 55) return "B-";
    if (percent >= 50) return "C+";
    if (percent >= 45) return "C";
    if (percent >= 40) return "D";
    return "F";
  }

  document.querySelectorAll("[data-mark-input]").forEach(function (input) {
    input.addEventListener("input", function () {
      var total = Number(input.getAttribute("data-total")) || 100;
      var value = input.value === "" ? null : Math.max(0, Math.min(total, Number(input.value)));
      var row = input.closest("tr");
      if (!row) return;
      var percentNode = row.querySelector("[data-live-percent]");
      var grade = value === null ? "—" : gradeFor(value / total * 100);
      var gradeNode = row.querySelector(".cu-grade");
      if (percentNode) percentNode.textContent = value === null ? "—" : Math.round(value / total * 100) + "%";
      if (gradeNode) {
        gradeNode.textContent = grade;
        var gradeClass = grade === "—" ? "empty" : grade.toLowerCase().replace("+", "plus");
        gradeNode.className = "cu-grade cu-grade-" + gradeClass;
      }
    });
  });
})();
