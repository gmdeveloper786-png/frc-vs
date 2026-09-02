<script nonce="{{ $cspNonce }}">
(function () {
    const today = @json(now()->format('Y-m-d'));
    const form = document.getElementById('assessmentForm');
    const blocksContainer = document.getElementById('assessmentBlocks');
    const template = document.getElementById('extraAssessmentBlockTemplate');
    const addButton = document.getElementById('addAnotherAssessmentBtn');
    const banner = document.getElementById('multiAssessmentBanner');
    const submitLabel = form?.querySelector('[data-assessment-submit-label]');

    if (!form || !blocksContainer) return;

    function therapistOptionLabel(therapist) {
        const name = (therapist.full_name || '').trim();
        const email = (therapist.email || '').trim();
        return email ? `${name} - ${email}` : name;
    }

    function updateDay(block) {
        const dateInput = block.querySelector('[data-assessment-date]');
        const dayDisplay = block.querySelector('[data-assessment-day]');
        if (!dateInput || !dayDisplay) return;

        if (!dateInput.value) {
            dayDisplay.value = '';
            return;
        }

        const date = new Date(`${dateInput.value}T12:00:00`);
        dayDisplay.value = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][date.getDay()];
    }

    function syncTimeMinimum(block) {
        const dateInput = block.querySelector('[data-assessment-date]');
        const timeInput = block.querySelector('[data-assessment-time]');
        if (!dateInput || !timeInput) return;

        if (dateInput.value === today) {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            timeInput.min = `${hours}:${minutes}`;
            if (timeInput.value && timeInput.value < timeInput.min) {
                timeInput.value = timeInput.min;
            }
            return;
        }

        timeInput.removeAttribute('min');
    }

    async function reloadTherapists(block) {
        const branchSelect = block.querySelector('[data-assessment-branch]');
        const serviceSelect = block.querySelector('[data-assessment-service]');
        const therapistSelect = block.querySelector('[data-assessment-therapist]');
        const hint = block.querySelector('[data-assessment-therapist-hint]');
        if (!branchSelect || !serviceSelect || !therapistSelect || !hint) return;

        hint.style.display = 'none';
        hint.textContent = '';

        const oldTherapistId = block.dataset.oldTherapistId || '';
        const previousValue = therapistSelect.value || oldTherapistId;
        const branchId = branchSelect.value;
        const serviceId = serviceSelect.value;

        if (!branchId) {
            therapistSelect.innerHTML = '<option value="">Select branch first</option>';
            return;
        }

        if (!serviceId) {
            therapistSelect.innerHTML = '<option value="">Select service first</option>';
            return;
        }

        therapistSelect.innerHTML = '<option value="">Loading...</option>';

        const query = new URLSearchParams();
        query.set('service_match', 'any');
        query.append('service_ids[]', serviceId);

        try {
            const response = await fetch(`/ajax/branches/${branchId}/therapists?${query}`, {
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                },
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                therapistSelect.innerHTML = '<option value="">Unable to load therapists</option>';
                return;
            }

            const therapists = data.data || [];
            if (!therapists.length) {
                therapistSelect.innerHTML = '<option value="">No therapist available</option>';
                hint.style.display = 'block';
                hint.textContent = 'No therapist offers this service at the selected branch.';
                return;
            }

            therapistSelect.innerHTML = '<option value="">Select Therapist</option>';
            therapists.forEach(function (therapist) {
                const option = document.createElement('option');
                option.value = therapist.id;
                option.textContent = therapistOptionLabel(therapist);
                therapistSelect.appendChild(option);
            });

            if (previousValue && Array.from(therapistSelect.options).some(option => option.value === String(previousValue))) {
                therapistSelect.value = String(previousValue);
            }
            block.dataset.oldTherapistId = '';
        } catch (error) {
            console.error(error);
            therapistSelect.innerHTML = '<option value="">Error loading therapists</option>';
        }
    }

    function initialiseBlock(block) {
        if (block.dataset.initialised === '1') return;
        block.dataset.initialised = '1';

        const dateInput = block.querySelector('[data-assessment-date]');
        const timeInput = block.querySelector('[data-assessment-time]');
        const branchSelect = block.querySelector('[data-assessment-branch]');
        const serviceSelect = block.querySelector('[data-assessment-service]');
        const removeButton = block.querySelector('[data-remove-assessment]');

        dateInput?.addEventListener('change', function () {
            updateDay(block);
            syncTimeMinimum(block);
        });
        timeInput?.addEventListener('input', () => syncTimeMinimum(block));
        branchSelect?.addEventListener('change', () => reloadTherapists(block));
        serviceSelect?.addEventListener('change', () => reloadTherapists(block));
        removeButton?.addEventListener('click', function () {
            block.remove();
            refreshBlockLabels();
        });

        updateDay(block);
        syncTimeMinimum(block);
        reloadTherapists(block);
    }

    function refreshBlockLabels() {
        const blocks = Array.from(blocksContainer.querySelectorAll('[data-assessment-block]'));
        blocks.forEach(function (block, index) {
            const number = block.querySelector('[data-assessment-number]');
            if (number) number.textContent = String(index + 1);
        });

        const isMultiple = blocks.length > 1;
        if (banner) banner.style.display = isMultiple ? 'flex' : 'none';
        if (submitLabel) submitLabel.textContent = isMultiple ? 'Create Assessments' : 'Create Assessment';
    }

    addButton?.addEventListener('click', function () {
        if (!template) return;

        const existingIndexes = Array.from(blocksContainer.querySelectorAll('[data-assessment-block]'))
            .map(block => Number.parseInt(block.dataset.blockIndex || '0', 10))
            .filter(Number.isFinite);
        const nextIndex = existingIndexes.length ? Math.max(...existingIndexes) + 1 : 1;
        const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));

        blocksContainer.insertAdjacentHTML('beforeend', html);
        const newBlock = blocksContainer.lastElementChild;
        if (newBlock) {
            initialiseBlock(newBlock);
            newBlock.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        refreshBlockLabels();
    });

    blocksContainer.querySelectorAll('[data-assessment-block]').forEach(initialiseBlock);
    refreshBlockLabels();
})();
</script>
