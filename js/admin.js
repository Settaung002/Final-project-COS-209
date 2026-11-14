(function () {
  // Open and close the public navigation menu on small screens.
  var toggle = document.querySelector("[data-nav-toggle]");
  var nav = document.querySelector("[data-nav]");

  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var open = nav.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  // Show the fields that belong to the selected booking type.
  var bookingType = document.querySelector("[data-booking-type]");
  if (bookingType) {
    var syncBookingFields = function () {
      document.querySelectorAll("[data-show-when]").forEach(function (section) {
        var hidden = section.getAttribute("data-show-when") !== bookingType.value;
        section.hidden = hidden;
        section.querySelectorAll("input, select, textarea").forEach(function (field) {
          field.disabled = hidden;
        });
      });
    };
    bookingType.addEventListener("change", syncBookingFields);
    syncBookingFields();
  }

  // Ask for confirmation before a protected form is submitted.
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var message = form.getAttribute("data-confirm") || "Are you sure?";
      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });
})();
