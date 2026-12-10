const registerForm = document.getElementById('registerForm');

if (registerForm) {
    const identity = document.getElementById('registerIdentity');
    const password = document.getElementById('registerPassword');
    const confirmPassword = document.getElementById('confirmPassword');
    const message = document.getElementById('registerMessage');
    const categoryOptions = document.getElementById('categoryPreferenceOptions');
    const categoryQuestion = document.getElementById('categoryPreferenceQuestion');
    const categoryError = document.getElementById('categoryPreferenceError');
    const purposeQuestion = document.getElementById('travelPurposeQuestion');
    const purposeError = document.getElementById('travelPurposeError');
    const submitButton = registerForm.querySelector('[type="submit"]');
    const submitLabel = submitButton.textContent.trim();
    const identityFeedback = identity
        .closest('.form-group')
        .querySelector('.invalid-feedback');
    const passwordFeedback = password
        .closest('.form-group')
        .querySelector('.invalid-feedback');
    const confirmFeedback = document.getElementById('confirmPasswordError');
    let isSubmitting = false;
    let categoriesLoaded = false;

    const categoryPresentation = {
        alam: {
            label: 'Wisata Alam & Pegunungan',
            icon: 'bi-tree-fill'
        },
        'air & curug': {
            label: 'Wisata Air & Curug',
            icon: 'bi-water'
        },
        kuliner: {
            label: 'Wisata Buatan & Kuliner',
            icon: 'bi-shop'
        },
        budaya: {
            label: 'Wisata Sejarah & Budaya',
            icon: 'bi-bank'
        }
    };
    const purposeLabels = {
        family: 'bersama keluarga',
        friends: 'bersama teman',
        self_healing: 'untuk self-healing'
    };

    function showPreferenceError(question, feedback, text) {
        question.classList.add('is-invalid');
        question.setAttribute('aria-invalid', 'true');
        feedback.textContent = text;
        feedback.hidden = false;
    }

    function clearPreferenceError(question, feedback) {
        question.classList.remove('is-invalid');
        question.removeAttribute('aria-invalid');
        feedback.textContent = '';
        feedback.hidden = true;
    }

    function validatePreferences() {
        const selectedCategory = registerForm.querySelector(
            'input[name="preferred_category_id"]:checked'
        );
        const selectedPurpose = registerForm.querySelector(
            'input[name="travel_purpose"]:checked'
        );
        let valid = true;

        if (!categoriesLoaded || !selectedCategory) {
            showPreferenceError(
                categoryQuestion,
                categoryError,
                categoriesLoaded
                    ? 'Pilih jenis wisata yang kamu sukai.'
                    : 'Jenis wisata belum berhasil dimuat. Muat ulang halaman untuk mencoba kembali.'
            );
            valid = false;
        } else {
            clearPreferenceError(categoryQuestion, categoryError);
        }

        if (!selectedPurpose) {
            showPreferenceError(
                purposeQuestion,
                purposeError,
                'Pilih tujuan perjalananmu.'
            );
            valid = false;
        } else {
            clearPreferenceError(purposeQuestion, purposeError);
        }

        if (!valid) {
            const firstChoice = categoryQuestion.querySelector(
                'input[name="preferred_category_id"]'
            );
            const firstInvalid = !selectedCategory
                ? firstChoice
                : purposeQuestion.querySelector('input[name="travel_purpose"]');
            firstInvalid?.focus();
            return null;
        }

        return {
            categoryId: Number(selectedCategory.value),
            categoryName: selectedCategory.dataset.categoryName,
            travelPurpose: selectedPurpose.value
        };
    }

    window.RegisterPreferences = { validate: validatePreferences };

    async function loadCategories() {
        const endpoint = categoryOptions.dataset.apiUrl;
        if (!endpoint) {
            throw new Error('URL kategori tidak tersedia.');
        }

        const response = await fetch(endpoint, {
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
            if (!Number.isSafeInteger(categoryId) || categoryId < 1 || !categoryName) {
                return;
            }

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
            input.dataset.categoryName = presentation.label;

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
        clearPreferenceError(categoryQuestion, categoryError);
    });
    purposeQuestion.addEventListener('change', () => {
        clearPreferenceError(purposeQuestion, purposeError);
    });
    loadCategories().catch(error => {
        console.error('Gagal memuat jenis wisata dari database.', error);
        categoryOptions.replaceChildren();
        const status = document.createElement('span');
        status.className = 'registration-options__status';
        status.setAttribute('role', 'alert');
        status.textContent = 'Jenis wisata gagal dimuat. Muat ulang halaman untuk mencoba kembali.';
        categoryOptions.append(status);
    });

    const googleResult = new URLSearchParams(
        window.location.search
    ).get('google');
    const googleMessages = {
        email_exists:
            'Email Google ini sudah terdaftar. Silakan login dengan email tersebut.',
        not_configured: 'Login Google belum dikonfigurasi di server.',
        cancelled: 'Pendaftaran dengan Google dibatalkan.'
    };

    if (googleMessages[googleResult]) {
        Auth.showMessage(message, googleMessages[googleResult]);
    }

    registerForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (isSubmitting) return;

        Auth.hideMessage(message);

        const preferences = validatePreferences();
        if (!preferences) return;

        const identityValue = identity.value.trim();
        const passwordValue = password.value;
        const confirmValue = confirmPassword.value;
        let valid = true;

        if (!identityValue) {
            Auth.setInvalid(
                identity,
                identityFeedback,
                'Email/No telepon wajib di isi.'
            );
            valid = false;
        } else if (
            identityValue.includes('@')
                ? !Auth.isValidEmail(identityValue)
                : !Auth.isValidPhone(identityValue)
        ) {
            Auth.setInvalid(
                identity,
                identityFeedback,
                'Masukkan alamat email / no telepon yang valid.'
            );
            valid = false;
        } else {
            Auth.setValid(identity, identityFeedback);
        }

        if (!passwordValue.trim()) {
            Auth.setInvalid(
                password,
                passwordFeedback,
                'Password wajib di isi.'
            );
            valid = false;
        } else if (passwordValue.length < 8) {
            Auth.setInvalid(
                password,
                passwordFeedback,
                'Password harus terdiri dari minimal 8 karakter.'
            );
            valid = false;
        } else {
            Auth.setValid(password, passwordFeedback);
        }

        if (!confirmValue.trim()) {
            Auth.setInvalid(
                confirmPassword,
                confirmFeedback,
                'Verifikasi password wajib di isi.'
            );
            valid = false;
        } else if (passwordValue !== confirmValue) {
            Auth.setInvalid(
                confirmPassword,
                confirmFeedback,
                'Konfirmasi password tidak sesuai.'
            );
            valid = false;
        } else {
            Auth.setValid(confirmPassword, confirmFeedback);
        }

        if (!valid) return;

        isSubmitting = true;
        Auth.setFormSubmitting(registerForm, submitButton, true, submitLabel);

        try {
            const result = await Auth.sendForm(registerForm);

            if (result.status === 'success') {
                const recommendedCategoryId = Number(
                    result.data?.preferred_category_id || preferences.categoryId
                );
                const recommendationUrl = new URL(
                    '../pages/kategori.php',
                    window.location.href
                );
                recommendationUrl.searchParams.set(
                    'id_kategori',
                    String(recommendedCategoryId)
                );
                recommendationUrl.searchParams.set(
                    'tujuan',
                    preferences.travelPurpose
                );

                Auth.showSuccessModal(
                    'Preferensi tersimpan!',
                    `Akun berhasil dibuat. Rekomendasi ${preferences.categoryName} ${purposeLabels[preferences.travelPurpose]} sudah siap.`,
                    function () {
                        window.location.assign(recommendationUrl.toString());
                    },
                    'Lihat Rekomendasi'
                );
                return;
            }

            if (
                result.status === 'email_exists' ||
                result.status === 'phone_exists'
            ) {
                Auth.setInvalid(
                    identity,
                    identityFeedback,
                    result.message ||
                        'Email/No telepon sudah terdaftar. Silakan gunakan yang lain.'
                );
                return;
            }

            if (result.status === 'validation_error') {
                const error = result.message || 'Data pendaftaran tidak valid.';

                if (result.field === 'identity') {
                    Auth.setInvalid(identity, identityFeedback, error);
                } else if (result.field === 'password') {
                    Auth.setInvalid(password, passwordFeedback, error);
                } else if (result.field === 'confirmPassword') {
                    Auth.setInvalid(confirmPassword, confirmFeedback, error);
                } else if (result.field === 'preferred_category_id') {
                    showPreferenceError(categoryQuestion, categoryError, error);
                } else if (result.field === 'travel_purpose') {
                    showPreferenceError(purposeQuestion, purposeError, error);
                } else {
                    Auth.showMessage(message, error);
                }
                return;
            }

            if (result.status === 'duplicate_conflict') {
                Auth.showMessage(
                    message,
                    result.message ||
                        'Data pendaftaran berbenturan dengan data unik. Periksa kembali email atau nomor telepon.'
                );
                return;
            }

            Auth.showMessage(
                message,
                'Terjadi kesalahan server. Silakan coba lagi beberapa saat.'
            );
        } catch {
            Auth.showMessage(
                message,
                'Terjadi kesalahan server. Silakan coba lagi beberapa saat.'
            );
        } finally {
            isSubmitting = false;
            Auth.setFormSubmitting(
                registerForm,
                submitButton,
                false,
                submitLabel
            );
        }
    });
}
