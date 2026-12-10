(() => {
    const form = document.getElementById('googlePreferencesForm');
    if (!form) return;

    const categoryOptions = document.getElementById('categoryPreferenceOptions');
    const categoryQuestion = document.getElementById('categoryPreferenceQuestion');
    const categoryError = document.getElementById('categoryPreferenceError');
    const purposeQuestion = document.getElementById('travelPurposeQuestion');
    const purposeError = document.getElementById('travelPurposeError');
    const message = document.getElementById('googlePreferenceMessage');
    const submitButton = document.getElementById('googlePreferenceSubmit');
    let categoriesLoaded = false;

    const categoryPresentation = {
        alam: { label: 'Wisata Alam & Pegunungan', icon: 'bi-tree-fill' },
        'air & curug': { label: 'Wisata Air & Curug', icon: 'bi-water' },
        kuliner: { label: 'Wisata Buatan & Kuliner', icon: 'bi-shop' },
        budaya: { label: 'Wisata Sejarah & Budaya', icon: 'bi-bank' }
    };

    function setQuestionError(question, feedback, text) {
        question.classList.add('is-invalid');
        question.setAttribute('aria-invalid', 'true');
        feedback.textContent = text;
        feedback.hidden = false;
    }

    function clearQuestionError(question, feedback) {
        question.classList.remove('is-invalid');
        question.removeAttribute('aria-invalid');
        feedback.textContent = '';
        feedback.hidden = true;
    }

    async function loadCategories() {
        const response = await fetch(categoryOptions.dataset.apiUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        const result = await response.json();
        if (!response.ok || result.status !== 'success' || !Array.isArray(result.data)) {
            throw new Error(result.message || 'Gagal mengambil jenis wisata.');
        }

        const fragment = document.createDocumentFragment();
        result.data.forEach(category => {
            const categoryId = Number(category.id_kategori);
            const categoryName = String(category.nama || '').trim();
            if (!Number.isSafeInteger(categoryId) || categoryId < 1 || !categoryName) return;

            const presentation = categoryPresentation[categoryName.toLocaleLowerCase('id-ID')] || {
                label: categoryName,
                icon: 'bi-geo-alt-fill'
            };
            const choice = document.createElement('div');
            choice.className = 'registration-choice';

            const input = document.createElement('input');
            input.className = 'registration-choice__input';
            input.type = 'radio';
            input.name = 'preferred_category_id';
            input.id = `preferredCategory${categoryId}`;
            input.value = String(categoryId);
            input.required = true;

            const label = document.createElement('label');
            label.className = 'registration-choice__label';
            label.htmlFor = input.id;

            const icon = document.createElement('i');
            icon.className = `bi ${presentation.icon}`;
            icon.setAttribute('aria-hidden', 'true');

            const copy = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = presentation.label;
            const description = document.createElement('small');
            description.textContent = String(
                category.deskripsi || 'Temukan destinasi wisata yang sesuai pilihanmu.'
            );
            copy.append(title, description);
            label.append(icon, copy);
            choice.append(input, label);
            fragment.append(choice);
        });

        if (!fragment.childElementCount) {
            throw new Error('Belum ada kategori wisata yang aktif.');
        }

        categoryOptions.replaceChildren(fragment);
        categoriesLoaded = true;
    }

    categoryOptions.addEventListener('change', () => {
        clearQuestionError(categoryQuestion, categoryError);
    });
    purposeQuestion.addEventListener('change', () => {
        clearQuestionError(purposeQuestion, purposeError);
    });

    loadCategories().catch(error => {
        console.error('Gagal memuat jenis wisata untuk preferensi Google.', error);
        categoryOptions.replaceChildren();
        const status = document.createElement('span');
        status.className = 'registration-options__status';
        status.setAttribute('role', 'alert');
        status.textContent = 'Jenis wisata gagal dimuat. Muat ulang halaman untuk mencoba kembali.';
        categoryOptions.append(status);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.classList.add('d-none');

        const selectedCategory = form.querySelector('input[name="preferred_category_id"]:checked');
        const selectedPurpose = form.querySelector('input[name="travel_purpose"]:checked');
        let valid = true;

        if (!categoriesLoaded || !selectedCategory) {
            setQuestionError(
                categoryQuestion,
                categoryError,
                categoriesLoaded
                    ? 'Pilih jenis wisata yang kamu sukai.'
                    : 'Jenis wisata belum berhasil dimuat. Muat ulang halaman untuk mencoba kembali.'
            );
            valid = false;
        }
        if (!selectedPurpose) {
            setQuestionError(purposeQuestion, purposeError, 'Pilih tujuan perjalananmu.');
            valid = false;
        }
        if (!valid) return;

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

            const recommendationUrl = new URL('../pages/kategori.php', window.location.href);
            recommendationUrl.searchParams.set(
                'id_kategori',
                String(result.data.preferred_category_id)
            );
            recommendationUrl.searchParams.set('tujuan', result.data.travel_purpose);
            window.location.assign(recommendationUrl.toString());
        } catch (error) {
            message.textContent = error.message || 'Terjadi kesalahan. Silakan coba lagi.';
            message.classList.remove('d-none');
        } finally {
            submitButton.disabled = false;
        }
    });
})();
