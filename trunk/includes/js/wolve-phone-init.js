(function ($) {
  $(function () {
    var $input = $("#reg_billing_phone");
    if (!$input.length || typeof window.intlTelInput === "undefined") {
      return;
    }

    var iti = window.intlTelInput($input[0], {
      separateDialCode: true,
      utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/18.2.1/js/utils.js",
    });

    // Before the form submits, replace the field value with the full intl number
    $input.closest("form").on("submit", function () {
      if (iti.isValidNumber()) {
        $input.val(iti.getNumber());
      }
    });
  });
})(jQuery); 