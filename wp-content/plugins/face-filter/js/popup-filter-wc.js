document.addEventListener('DOMContentLoaded', function () {
    const popup = document.getElementById('faceFilterPopup');
    // const openBtn = document.getElementById('openFaceFilterBtn');
    const openBtns = document.querySelectorAll('.open-filter-btn');
    const closeBtn = document.querySelector('.close-popup');
    const steps = document.querySelectorAll('.step');
    const progressFill = document.querySelector('.progress-fill');
    const backBtn = document.querySelector('.back-btn');

    let currentStep = 1;
    let state = {
        gender: '',
        face_shape: '',
        frame_shape: [],
        material: []
    };

    // Mapping step -> state key
    const stepToStateKey = {
        1: 'gender',
        2: 'face_shape',
        3: 'frame_shape',
        4: 'material'
    };

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.open-filter-btn');
        if (!btn) return;

        e.preventDefault();

        const popup = document.getElementById('faceFilterPopup');

        popup.style.display = 'block';
        document.body.style.overflow = 'hidden';
        document.documentElement.style.overflow = 'hidden';

        resetToStep1();
    });
    function closePopup() {
        popup.style.display = 'none';
        document.body.style.overflow = '';
        document.documentElement.style.overflow = '';
    }
    closeBtn?.addEventListener('click', closePopup);
    document.querySelector('.popup-overlay')?.addEventListener('click', closePopup);

    function resetToStep1() {
        currentStep = 1;
        state = { gender: '', face_shape: '', frame_shape: [], material: [] };
        updateStepDisplay();
        updateProgress();
        backBtn.style.display = 'none';
        document.querySelectorAll('.option-card.active').forEach(card => {
            card.classList.remove('active');
        });
    }

    function updateStepDisplay() {
        steps.forEach((step, idx) => {
            step.classList.toggle('active', idx + 1 === currentStep);
        });
        backBtn.style.display = currentStep > 1 ? 'flex' : 'none';
        popup.setAttribute('data-step', currentStep);
    }

    function updateProgress() {
        const percent = ((currentStep - 1) / 3) * 100;
        progressFill.style.width = `${percent}%`;
    }

    function goToNextStep() {
        if (currentStep < 4) {
            currentStep++;
            updateStepDisplay();
            updateProgress();
        } else {
            submitFilter();
        }
    }

    function goToPrevStep() {
        if (currentStep > 1) {
            currentStep--;
            updateStepDisplay();
            updateProgress();
        }
    }

    backBtn?.addEventListener('click', goToPrevStep);

    // Single select (Step 1 & 2)
    document.querySelectorAll('.step[data-step="1"] .option-card, .step[data-step="2"] .option-card')
        .forEach(card => {
            card.addEventListener('click', function () {
                const step = this.closest('.step').dataset.step;
                const value = this.dataset.value;
                const stateKey = stepToStateKey[step];

                // Remove active from siblings
                this.parentElement.querySelectorAll('.option-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');

                state[stateKey] = value;
                setTimeout(() => goToNextStep(), 300);
            });
        });

    // Multi select (Step 3 & 4)
    document.querySelectorAll('.step[data-step="3"] .option-card, .step[data-step="4"] .option-card')
        .forEach(card => {
            card.addEventListener('click', function () {
                const step = this.closest('.step').dataset.step;
                const value = this.dataset.value;
                const stateKey = stepToStateKey[step];

                this.classList.toggle('active');

                if (this.classList.contains('active')) {
                    state[stateKey].push(value);
                } else {
                    state[stateKey] = state[stateKey].filter(v => v !== value);
                }
            });
        });

    // Continue buttons
    document.querySelectorAll('.continue-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (currentStep < 4) {
                currentStep++;
                updateStepDisplay();
                updateProgress();
            } else {
                submitFilter();
            }
        });
    });

    // Skip buttons
    document.querySelectorAll('.skip-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (currentStep < 4) {
                currentStep++;
                updateStepDisplay();
                updateProgress();
            } else {
                submitFilter();
            }
        });
    });

    function buildFilterURL() {
        const params = new URLSearchParams();

        if (state.gender) params.append('filter_gender', state.gender);
        if (state.face_shape) params.append('filter_face-shape', state.face_shape);
        if (state.frame_shape.length) params.append('filter_frame-shape', state.frame_shape.join(','));
        if (state.material.length) params.append('filter_material', state.material.join(','));

        const url = new URL(wcFaceFilter.shopUrl);
        url.search = params.toString();
        return url.toString();
    }

    function submitFilter() {
        const loading = document.getElementById('filterLoading');
        loading.style.display = 'flex';

        const finalUrl = buildFilterURL();
        setTimeout(() => {
            window.location.href = finalUrl;
        }, 500);
    }
});