document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.progress-ring').forEach(function (ring) {
    var percent = parseFloat(ring.dataset.percent);
    if (isNaN(percent)) percent = 0; // Fallback when dataset value is missing/invalid

    var circle = ring.querySelector('.progress-ring__circle');
    if (!circle) return; // safety guard

    var radius = circle.r.baseVal.value;
    var circumference = 2 * Math.PI * radius;

    // Initialise SVG stroke
    circle.style.strokeDasharray = `${circumference} ${circumference}`;
    circle.style.strokeDashoffset = circumference;

    // Kick off animation on next paint frame
    requestAnimationFrame(function () {
      circle.style.strokeDashoffset = circumference * (1 - percent / 100);
    });
  });
});
  