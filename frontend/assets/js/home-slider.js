(() => {
  const slider = document.querySelector('.hero-slider');
  if (!slider) return;

  const slidesContainer = slider.querySelector('#homeBanners, .slides');
  let currentSlide = 0;
  let autoSlideInterval = null;
  const autoSlideTime = 5000;

  function slides() {
    return slidesContainer?.querySelectorAll('.hero-slide') ?? [];
  }

  function dots() {
    return slider.querySelectorAll('.slider-dot');
  }

  function showSlide(index) {
    const currentSlides = slides();
    const currentDots = dots();
    if (!currentSlides.length) return;

    currentSlide = (index + currentSlides.length) % currentSlides.length;
    currentSlides.forEach((slide, slideIndex) => {
      slide.classList.toggle('active', slideIndex === currentSlide);
    });
    currentDots.forEach((dot, dotIndex) => {
      dot.classList.toggle('active', dotIndex === currentSlide);
    });
  }

  function stopAutoSlide() {
    if (autoSlideInterval !== null) {
      window.clearInterval(autoSlideInterval);
      autoSlideInterval = null;
    }
  }

  function startAutoSlide() {
    stopAutoSlide();
    if (slides().length > 1) {
      autoSlideInterval = window.setInterval(() => showSlide(currentSlide + 1), autoSlideTime);
    }
  }

  function initializeSlider() {
    currentSlide = 0;
    showSlide(currentSlide);
    startAutoSlide();
  }

  slider.addEventListener('click', (event) => {
    const next = event.target.closest('#sliderNext');
    const previous = event.target.closest('#sliderPrev');
    const dot = event.target.closest('.slider-dot');

    if (next) showSlide(currentSlide + 1);
    else if (previous) showSlide(currentSlide - 1);
    else if (dot) showSlide(Number(dot.dataset.slide));
    else return;

    startAutoSlide();
  });

  slider.addEventListener('mouseenter', stopAutoSlide);
  slider.addEventListener('mouseleave', startAutoSlide);
  document.addEventListener('DOMContentLoaded', initializeSlider, {once: true});
  document.addEventListener('home:banners-rendered', initializeSlider);
})();
