// js/wolve-loyalty.js

document.addEventListener("DOMContentLoaded", function () {
  console.log("js loaded");
  var resetButton = document.getElementById("wolve-loyalty-reset");
  var connectButton = document.getElementById("wolve-loyalty-connect");
  var messageDiv = document.getElementById("wolve-loyalty-message");

  // Function to handle AJAX requests using Fetch API
  function wolve_loyalty_handleAjax(action, nonce) {
    return fetch(wolveLoyaltyAjax.ajaxurl, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: new URLSearchParams({
        action: action,
        nonce: nonce,
      }),
    }).then(function (response) {
      if (!response.ok) {
        throw new Error("Network response was not ok");
      }
      return response.json();
    });
  }

  // Event Listener for Reset Button
  if (resetButton) {
    resetButton.addEventListener("click", function (e) {
      e.preventDefault();

      var originalText = resetButton.innerHTML;
      resetButton.innerHTML =
        'Resetting... <span class="spinner is-active"></span>';
      resetButton.disabled = true;

      wolve_loyalty_handleAjax("wolve_loyalty_reset", wolveLoyaltyAjax.nonce)
        .then(function (data) {
          if (data.success) {
            connectButton.innerHTML = "Connect and Activate";
            connectButton.classList.remove("button-secondary");
            connectButton.classList.add("button-primary");
            connectButton.disabled = false;

            resetButton.style.display = "none";
          } else {
            alert(data.data.message || "Reset unsuccessful.");
          }
        })
        .catch(function (error) {
          console.error("Error:", error);
          alert("An error occurred during reset.");
        })
        .finally(function () {
          resetButton.innerHTML = originalText;
          resetButton.disabled = false;
        });
    });
  }

  // Event Listener for Connect Button
  if (connectButton) {
    connectButton.addEventListener("click", function (e) {
      e.preventDefault();

      var originalText = connectButton.innerHTML;
      connectButton.innerHTML =
        'Connecting... <span class="spinner is-active"></span>';
      connectButton.disabled = true;

      wolve_loyalty_handleAjax(
        "wolve_loyalty_connect_and_activate",
        wolveLoyaltyAjax.nonce
      )
        .then(function (data) {
          if (data.success) {
            console.log(data);
            connectButton.innerHTML =
              'Connected <span style="color:green;">&#10004;</span>';
            connectButton.classList.remove("button-primary");
            connectButton.classList.add("button-secondary");
            messageDiv.innerHTML =
              '<div class="notice notice-success is-dismissible"><p>Connected successfully.</p></div>';
            resetButton.style.display = "inline-block";
          } else {
            messageDiv.innerHTML = `<div class="notice notice-error is-dismissible"><p>${
              data?.data?.message || "Connection unsuccessful."
            }</p></div>`;
            connectButton.innerHTML = originalText;
            connectButton.disabled = false;
          }
          messageDiv.style.display = "block";
        })
        .catch(function (error) {
          console.error("Error:", error);
          messageDiv.innerHTML = `<div class="notice notice-error is-dismissible"><p>An error occurred during connection.</p></div>`;
          messageDiv.style.display = "block";
          connectButton.innerHTML = originalText;
          connectButton.disabled = false;
        });
    });
  }
});
