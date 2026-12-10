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
    const categoryError = document.getElementById('homePreferenceCategoryError');
    const purposeError = document.getElementById('homePreferencePurposeError');
    const message = document.getElementById('homePreferenceMessage');
    let activeStep = 0;

    function showStep(index) {
        activeStep = index;
        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== activeStep;
        });
        progressLabel.textContent = `Pertanyaan ${activeStep + 1} dari ${steps.length}`;
        progressBar.style.width = activeStep === 0 ? '50%' : '100%';
        backButton.disabled = activeStep === 0;
        nextButton.hidden = activeStep !== 0;
        submitButton.hidden = activeStep !== steps.length - 1;
        message.hidden = true;
        steps[activeStep].querySelector('input[type="radio"]')?.focus();
    }

    nextButton.addEventListener('click', () => {
        const selectedCategory = form.querySelector('input[name="preferred_category_id"]:checked');
        if (!selectedCategory) {
            categoryError.hidden = false;
            steps[0].querySelector('input[type="radio"]')?.focus();
            return;
        }

        categoryError.hidden = true;
        showStep(1);
    });

    backButton.addEventListener('click', () => {
        purposeError.hidden = true;
        showStep(0);
    });

    form.addEventListener('change', event => {
        if (event.target.name === 'preferred_category_id') {
            categoryError.hidden = true;
        } else if (event.target.name === 'travel_purpose') {
            purposeError.hidden = true;
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.hidden = true;

        const selectedCategory = form.querySelector('input[name="preferred_category_id"]:checked');
        if (!selectedCategory) {
            showStep(0);
            categoryError.hidden = false;
            return;
        }

        const selectedPurpose = form.querySelector('input[name="travel_purpose"]:checked');
        if (!selectedPurpose) {
            purposeError.hidden = false;
            steps[1].querySelector('input[type="radio"]')?.focus();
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
            window.location.assign(recommendationUrl.toString());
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
