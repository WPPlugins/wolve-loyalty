jQuery(document).ready(function ($) {
  $(".wolve-loyalty-benefit-use").on("change", function () {
    var selectedBenefit = $(this);
    var wolveLoyaltyBenefitType = selectedBenefit.data("wolve-loyalty-type");
    var wolveLoyaltyBenefitValue =
      parseFloat(selectedBenefit.data("wolve-loyalty-value")) || 0;
    var wolveLoyaltyBenefitId = selectedBenefit.val();
    var wolveLoyaltyPointsAmount = parseInt(selectedBenefit.data("wolve-loyalty-points")) || 0;

    wolveLoyaltyApplyBenefit(
      wolveLoyaltyBenefitType,
      wolveLoyaltyBenefitValue,
      wolveLoyaltyBenefitId,
      wolveLoyaltyPointsAmount
    );
  });

  function wolveLoyaltyApplyBenefit(
    wolveLoyaltyBenefitType,
    wolveLoyaltyBenefitValue,
    wolveLoyaltyBenefitId,
    wolveLoyaltyPointsAmount
  ) {
    if (wolveLoyaltyBenefitType === "none") {
      $.ajax({
        url: wolveLoyaltyParams.ajax_url,
        type: "POST",
        data: {
          action: "wolve_loyalty_remove_benefit_discount",
          wolve_loyalty_apply_discount_nonce:
            wolveLoyaltyParams.apply_discount_nonce,
        },
        success: function (response) {
          $("body").trigger("update_checkout");
        },
        error: function (xhr, status, error) {
          console.log("Failed to remove discount:", error);
        },
      });
    } else {
      $.ajax({
        url: wolveLoyaltyParams.ajax_url, // Use the localized URL
        type: "POST",
        data: {
          action: "wolve_loyalty_apply_benefit_discount",
          wolve_loyalty_benefit_type: wolveLoyaltyBenefitType,
          wolve_loyalty_benefit_value: wolveLoyaltyBenefitValue,
          wolve_loyalty_benefit_id: wolveLoyaltyBenefitId,
          wolve_loyalty_points_amount: wolveLoyaltyPointsAmount,
          wolve_loyalty_apply_discount_nonce:
            wolveLoyaltyParams.apply_discount_nonce,
        },
        success: function (response) {
          $("body").trigger("update_checkout");
        },
        error: function (xhr, status, error) {
          console.log("Failed to apply discount:", error);
        },
      });
    }
  }
  $("body").on("removed_coupon", function (event, coupon_code) {
    console.log("Coupon removed:", coupon_code);
    $(".wolve-loyalty-benefit-use[data-wolve-loyalty-type='none']").prop(
      "checked",
      true
    );
  });

  // Simple ARIA attributes for accessibility (no animation)
  $(".wolve-tier-progress-bar").each(function() {
    const $bar = $(this);
    const $fill = $bar.find(".wolve-tier-progress-fill");
    const progress = parseFloat($fill.attr("data-progress")) || 0;

    $bar.attr({
      "role": "progressbar",
      "aria-valuenow": Math.round(progress),
      "aria-valuemin": "0",
      "aria-valuemax": "100",
      "aria-label": "Tier progression"
    });
  });
});
