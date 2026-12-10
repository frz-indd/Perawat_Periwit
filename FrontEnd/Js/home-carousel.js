(() => {
    const carousel = document.querySelector('[data-carousel]');
    if (!carousel) return;

    const carouselRoot = carousel.closest('.home-carousel') || carousel;
    const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
    if (slides.length === 0) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeIndex = slides.findIndex(slide => !slide.hidden);
    let timer;
    let paused = false;
    const transitionDuration = 680;

    if (activeIndex < 0) activeIndex = 0;
    slides.forEach((slide, slideIndex) => {
        const isActive = slideIndex === activeIndex;
        slide.hidden = !isActive;
        slide.classList.toggle('is-active', isActive);
        slide.setAttribute('aria-hidden', String(!isActive));
    });
    if (slides.length < 2) return;

    const showSlide = index => {
        const nextIndex = (index + slides.length) % slides.length;
        if (nextIndex === activeIndex) return;

        const outgoingSlide = slides[activeIndex];
        const incomingSlide = slides[nextIndex];
        incomingSlide.hidden = false;
        incomingSlide.setAttribute('aria-hidden', 'false');

        if (reducedMotion.matches) {
            outgoingSlide.hidden = true;
            outgoingSlide.classList.remove('is-active', 'is-exiting');
            outgoingSlide.setAttribute('aria-hidden', 'true');
            incomingSlide.classList.remove('is-entering', 'is-exiting');
            incomingSlide.classList.add('is-active');
            activeIndex = nextIndex;
            return;
        }

        incomingSlide.classList.add('is-entering');
        void incomingSlide.offsetWidth;
        outgoingSlide.classList.remove('is-active');
        outgoingSlide.classList.add('is-exiting');
        outgoingSlide.setAttribute('aria-hidden', 'true');
        incomingSlide.classList.remove('is-entering');
        incomingSlide.classList.add('is-active');
        activeIndex = nextIndex;

        window.setTimeout(() => {
            outgoingSlide.hidden = true;
            outgoingSlide.classList.remove('is-exiting');
        }, transitionDuration);
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = undefined;
    };

    const start = () => {
        stop();
        if (paused || reducedMotion.matches) return;
        timer = window.setInterval(() => showSlide(activeIndex + 1), 3000);
    };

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

    start();
})();
