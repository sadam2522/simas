// Script untuk animasi scroll
document.addEventListener("DOMContentLoaded", function () {
  // Smooth scrolling untuk anchor links
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const targetId = this.getAttribute("href");
      if (targetId === "#") return;

      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        window.scrollTo({
          top: targetElement.offsetTop - 70, // Adjust for fixed navbar
          behavior: "smooth",
        });
      }
    });
  });

  // Animasi untuk elemen saat di-scroll
  const animateOnScroll = function () {
    const elements = document.querySelectorAll(
      ".card, .step-number, .stat-icon"
    );

    elements.forEach((element) => {
      const elementPosition = element.getBoundingClientRect().top;
      const screenPosition = window.innerHeight / 1.3;

      if (elementPosition < screenPosition) {
        element.classList.add("animate__animated", "animate__fadeInUp");
      }
    });
  };

  window.addEventListener("scroll", animateOnScroll);
  // Trigger once on load
  animateOnScroll();
});
