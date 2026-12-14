(() => {
    const carousel = document.querySelector('[data-slideshow]');
    const controls = carousel?.querySelector('[data-slideshow-controls]');
    if (!controls) return;

    const slides = carousel.querySelectorAll('.mySlides');
    const buttons = controls.querySelectorAll('.dot');
    const toggle = controls.querySelector('[data-slideshow-toggle]');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0;
    let timer;

    function show(index) {
        slides[current].hidden = true;
        buttons[current].removeAttribute('aria-current');
        current = index;
        slides[current].hidden = false;
        buttons[current].setAttribute('aria-current', 'true');
    }

    function setPlaying(playing) {
        clearInterval(timer);
        timer = playing ? setInterval(() => show((current + 1) % slides.length), 3000) : undefined;
        toggle.textContent = playing ? 'Pause slideshow' : 'Play slideshow';
    }

    buttons.forEach((button, index) => button.addEventListener('click', () => {
        setPlaying(false);
        show(index);
    }));
    toggle.addEventListener('click', () => setPlaying(timer === undefined));
    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) setPlaying(false);
    });

    setPlaying(!reducedMotion.matches);
    controls.hidden = false;
})();
