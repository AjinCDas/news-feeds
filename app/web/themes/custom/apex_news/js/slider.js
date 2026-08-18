/**
 * Apex Chronicle Banner Slider JavaScript
 */
(function (Drupal) {
  'use strict';

  Drupal.behaviors.apexSlider = {
    attach: function (context, settings) {
      const sliders = context.querySelectorAll('.apex-hero-slider:not([data-slider-initialized])');
      
      sliders.forEach((slider) => {
        slider.setAttribute('data-slider-initialized', 'true');
        
        const slides = slider.querySelectorAll('.apex-slide');
        const dotsContainer = slider.querySelector('.apex-slider-dots');
        const prevBtn = slider.querySelector('.apex-slider-prev');
        const nextBtn = slider.querySelector('.apex-slider-next');
        
        if (!slides.length) return;
        
        let currentIndex = 0;
        let autoPlayTimer = null;
        
        // Build dots if container exists
        if (dotsContainer && !dotsContainer.children.length) {
          slides.forEach((_, idx) => {
            const dot = document.createElement('button');
            dot.className = `apex-dot ${idx === 0 ? 'active' : ''}`;
            dot.setAttribute('aria-label', `Go to slide ${idx + 1}`);
            dot.addEventListener('click', () => goToSlide(idx));
            dotsContainer.appendChild(dot);
          });
        }
        
        const dots = dotsContainer ? dotsContainer.querySelectorAll('.apex-dot') : [];
        
        function goToSlide(index) {
          if (index < 0) index = slides.length - 1;
          if (index >= slides.length) index = 0;
          
          slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
          });
          
          dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === index);
          });
          
          currentIndex = index;
        }
        
        function nextSlide() {
          goToSlide(currentIndex + 1);
        }
        
        function prevSlide() {
          goToSlide(currentIndex - 1);
        }
        
        if (nextBtn) nextBtn.addEventListener('click', () => { nextSlide(); resetTimer(); });
        if (prevBtn) prevBtn.addEventListener('click', () => { prevSlide(); resetTimer(); });
        
        function startTimer() {
          stopTimer();
          autoPlayTimer = setInterval(nextSlide, 5000);
        }
        
        function stopTimer() {
          if (autoPlayTimer) clearInterval(autoPlayTimer);
        }
        
        function resetTimer() {
          startTimer();
        }
        
        slider.addEventListener('mouseenter', stopTimer);
        slider.addEventListener('mouseleave', startTimer);
        
        // Touch support
        let startX = 0;
        slider.addEventListener('touchstart', (e) => {
          startX = e.touches[0].clientX;
          stopTimer();
        }, { passive: true });
        
        slider.addEventListener('touchend', (e) => {
          const endX = e.changedTouches[0].clientX;
          const diff = startX - endX;
          if (Math.abs(diff) > 40) {
            if (diff > 0) nextSlide();
            else prevSlide();
          }
          startTimer();
        }, { passive: true });
        
        // Start initial timer
        startTimer();
      });
    }
  };
})(Drupal);
