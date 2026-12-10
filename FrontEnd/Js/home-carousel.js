(() => {
    const carousel = document.querySelector('[data-carousel]');
    if (!carousel) return;

    const carouselRoot = carousel.closest('.home-carousel') || carousel;
    const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
    const indicators = Array.from(
        document.querySelectorAll('[data-carousel-indicator]')
    );
    if (slides.length < 2) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeIndex = slides.findIndex(slide => !slide.hidden);
    let timer;
    let paused = false;

    const showSlide = index => {
        activeIndex = (index + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => {
            slide.hidden = slideIndex !== activeIndex;
        });
        indicators.forEach((indicator, indicatorIndex) => {
            indicator.setAttribute(
                'aria-current',
                indicatorIndex === activeIndex ? 'true' : 'false'
            );
        });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = undefined;
    };

    const start = () => {
        stop();
        if (paused || reducedMotion.matches) return;
        timer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
    };

    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            showSlide(index);
            start();
        });
    });

    carouselRoot.addEventListener('mouseenter', () => {
        paused = true;
        stop();
    });
    carouselRoot.addEventListener('mouseleave', () => {
        paused = false;
        start();
    });
    carouselRoot.addEventListener('focusin', () => {
        paused = true;
        stop();
    });
    carouselRoot.addEventListener('focusout', event => {
        if (carouselRoot.contains(event.relatedTarget)) return;
        paused = false;
        start();
    });
    reducedMotion.addEventListener('change', start);

    showSlide(activeIndex < 0 ? 0 : activeIndex);
    start();
})();
