(() => {
    const modal = document.getElementById('homePreferenceModal');
    if (!modal) return;

    const dialog = modal.querySelector('.home-preference-dialog');
    const form = document.getElementById('homePreferenceForm');
    const steps = Array.from(form.querySelectorAll('[data-preference-step]'));
    const progressLabel = document.getElementById('homePreferenceProgressLabel');
    const progressBar = document.getElementById('homePreferenceProgressBar');
    const backButton = document.getElementById('homePreferenceBack');
    const nextButton = document.getElementById('homePreferenceNext');
    const submitButton = document.getElementById('homePreferenceSubmit');
    const message = document.getElementById('homePreferenceMessage');
    let activeStep = 0;

    function showStep(index) {
        activeStep = index;
        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== activeStep;
        });
        progressLabel.textContent = `Pertanyaan ${activeStep + 1} dari ${steps.length}`;
        progressBar.style.width = `${((activeStep + 1) / steps.length) * 100}%`;
        backButton.hidden = activeStep === 0;
        nextButton.hidden = activeStep === steps.length - 1;
        submitButton.hidden = activeStep !== steps.length - 1;
        message.hidden = true;
        steps[activeStep].querySelector('input[type="radio"]')?.focus();
    }

    function validateStep(index) {
        const step = steps[index];
        const selectedOption = step.querySelector('input[type="radio"]:checked');
        const error = step.querySelector('[data-preference-error]');
        error.hidden = selectedOption !== null;
        if (!selectedOption) {
            step.querySelector('input[type="radio"]')?.focus();
            return false;
        }

        return true;
    }

    nextButton.addEventListener('click', () => {
        if (validateStep(activeStep)) {
            showStep(activeStep + 1);
        }
    });

    backButton.addEventListener('click', () => {
        if (activeStep > 0) {
            showStep(activeStep - 1);
        }
    });

    form.addEventListener('change', event => {
        const step = event.target.closest('[data-preference-step]');
        step?.querySelector('[data-preference-error]')?.setAttribute('hidden', '');
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.hidden = true;

        const firstIncompleteStep = steps.findIndex((step, index) => {
            return !step.querySelector('input[type="radio"]:checked') && !validateStep(index);
        });
        if (firstIncompleteStep !== -1) {
            showStep(firstIncompleteStep);
            steps[firstIncompleteStep].querySelector('[data-preference-error]').hidden = false;
            return;
        }

        submitButton.disabled = true;
        try {
            const response = await fetch(form.dataset.apiUrl, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Preferensi belum berhasil disimpan.');
            }

            const recommendationUrl = new URL(
                'FrontEnd/pages/kategori.php',
                window.location.href
            );
            recommendationUrl.searchParams.set(
                'id_kategori',
                String(result.data.preferred_category_id)
            );
            recommendationUrl.searchParams.set('tujuan', result.data.travel_purpose);
            const tourPrefix = `explore-majaku-tour-${form.dataset.userId}`;
            let tutorialReady = false;
            try {
                sessionStorage.setItem(`${tourPrefix}-pending`, '1');
                sessionStorage.setItem(
                    `${tourPrefix}-next-url`,
                    recommendationUrl.toString()
                );
                tutorialReady = true;
            } catch (storageError) {
                console.warn('Tutorial tidak dapat disimpan di sesi browser ini.');
            }

            if (tutorialReady) {
                window.location.assign(
                    new URL('index.php?tutorial=start', window.location.href).toString()
                );
            } else {
                window.location.assign(recommendationUrl.toString());
            }
        } catch (error) {
            message.textContent = error.message || 'Terjadi kesalahan. Silakan coba lagi.';
            message.hidden = false;
        } finally {
            submitButton.disabled = false;
        }
    });

    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            return;
        }
        if (event.key !== 'Tab') return;

        const focusable = Array.from(
            dialog.querySelectorAll('button:not([disabled]):not([hidden]), input:not([disabled]):not([hidden])')
        ).filter(element => element.offsetParent !== null);
        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    showStep(0);
})();
