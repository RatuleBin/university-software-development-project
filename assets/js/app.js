/**
 * Attendance register helpers: live status counters and bulk marking.
 * Progressive enhancement — the register works without JavaScript.
 */
(function () {
  "use strict";

  function registerFrom(node) {
    return node && node.closest ? node.closest("[data-cse-register]") : null;
  }

  function updateCounts(register) {
    if (!register) {
      return;
    }

    var counts = { present: 0, late: 0, absent: 0 };
    var radios = register.querySelectorAll('input[type="radio"]:checked');

    Array.prototype.forEach.call(radios, function (radio) {
      if (Object.prototype.hasOwnProperty.call(counts, radio.value)) {
        counts[radio.value] += 1;
      }
    });

    Object.keys(counts).forEach(function (key) {
      var target = register.querySelector('[data-cse-count="' + key + '"]');
      if (target) {
        target.textContent = String(counts[key]);
      }
    });
  }

  function setAll(register, status) {
    var radios = register.querySelectorAll('input[type="radio"]');
    Array.prototype.forEach.call(radios, function (radio) {
      if (radio.value === status) {
        radio.checked = true;
      }
    });
    updateCounts(register);
  }

  document.addEventListener("change", function (event) {
    var register = registerFrom(event.target);
    if (register) {
      updateCounts(register);
    }
  });

  document.addEventListener("click", function (event) {
    var button = event.target.closest ? event.target.closest("[data-cse-set]") : null;
    if (!button) {
      return;
    }
    var register = registerFrom(button);
    if (register) {
      setAll(register, button.getAttribute("data-cse-set"));
    }
  });

  function init() {
    var registers = document.querySelectorAll("[data-cse-register]");
    Array.prototype.forEach.call(registers, updateCounts);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
