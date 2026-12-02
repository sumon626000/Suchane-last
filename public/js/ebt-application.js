const printButton = document.querySelector('[data-ebt-print]');
if (printButton) {
    printButton.hidden = false;
    printButton.addEventListener('click', () => window.print());
}

const copyReference = document.querySelector('[data-ebt-copy-reference]');
if (copyReference && navigator.clipboard) {
    copyReference.hidden = false;
    copyReference.addEventListener('click', async () => {
        const reference = document.getElementById('tracking-reference');
        try {
            await navigator.clipboard.writeText(reference.textContent.trim());
            const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
            document.querySelector('[data-ebt-copy-status]').textContent = catalog[document.documentElement.lang].workflow.copied;
        } catch {
            window.getSelection().selectAllChildren(reference);
        }
    });
}

const form = document.getElementById('ebt-details');
if (form) {
    const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
    const translate = (key, replacements = {}) => Object.entries(replacements).reduce(
        (line, [name, value]) => line.replace(':' + name, String(value)),
        catalog[document.documentElement.lang].ebt[key],
    );
    const number = value => new Intl.NumberFormat(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en', {useGrouping: false}).format(value);
    const identity = form.querySelector('[data-ebt-identity]');
    const gender = form.querySelector('[data-ebt-gender]');
    const consent = document.querySelector('input[name="consent"][form="ebt-details"]');
    const documentCards = [...document.querySelectorAll('[data-ebt-condition]')];
    const bank = form.querySelector('[data-ebt-bank]');
    const status = document.querySelector('[data-ebt-status]');
    const summary = document.querySelector('[data-ebt-errors]');
    const fieldGroups = [...document.querySelectorAll('[data-ebt-field]')];
    const overseas = () => form.querySelector('input[name="fields[overseas_work]"]:checked')?.value === '1';

    function updateVisibility() {
        const identityLabel = identity.value === 'nid' ? 'nid_number' : 'birth_registration_number';
        const numberLabel = form.querySelector('[data-ebt-field="identity_number"] span');
        numberLabel.dataset.i18n = 'ebt.' + identityLabel;
        numberLabel.textContent = translate(identityLabel);
        for (const card of documentCards) {
            const condition = card.dataset.ebtCondition;
            card.hidden = !(condition === 'always' || condition === identity.value || (condition === 'overseas' && overseas()));
        }
        if (bank) {
            bank.hidden = !bank.dataset.ebtBank.split(' ').includes(gender.value);
            bank.querySelector('fieldset').disabled = bank.hidden;
        }
    }

    identity.addEventListener('change', () => {
        form.elements.namedItem('fields[identity_number]').value = '';
        updateVisibility();
    });
    form.addEventListener('input', () => { consent.checked = false; });
    form.addEventListener('change', updateVisibility);
    updateVisibility();

    for (const address of form.querySelectorAll('[data-ebt-address]')) {
        const district = address.querySelector('[data-ebt-district]');
        const upazila = address.querySelector('[data-ebt-upazila]');
        function filterUpazilas() {
            for (const option of upazila.options) {
                if (!option.value) continue;
                option.disabled = option.dataset.district !== district.value;
                option.hidden = option.disabled;
                if (option.disabled && option.selected) upazila.value = '';
            }
        }
        district.addEventListener('change', filterUpazilas);
        filterUpazilas();
    }
    const copy = form.querySelector('[data-ebt-copy-address]');
    copy.hidden = false;
    copy.addEventListener('click', () => {
        for (const source of form.querySelectorAll('[data-ebt-address="present"] input, [data-ebt-address="present"] select')) {
            const target = form.elements.namedItem(source.name.replace('[present]', '[permanent]'));
            target.value = source.value;
            target.dispatchEvent(new Event('change', {bubbles: true}));
        }
        consent.checked = false;
        status.hidden = false;
        status.textContent = translate('copied');
    });

    function failure(response, body) {
        if (response.status === 419 || response.status === 401) return translate('sign_again');
        if (response.status === 429) return translate('try_later');
        if (response.status === 413) return translate('file_size');
        return Object.values(body.errors ?? {}).flat()[0] ?? translate('generic_retry');
    }

    function supportReference(response, body) {
        const reference = body.reference ?? response.headers.get('X-Request-Id');
        if (!/^[0-9A-Z]{26}$/i.test(reference ?? '')) return '';
        return catalog[document.documentElement.lang].operations.reference + ' ' + reference;
    }

    async function send(action, payload) {
        const response = await fetch(action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {Accept: 'application/json'},
            body: payload,
        });
        const body = await response.json().catch(() => ({}));
        return [response, body];
    }

    function showErrors(errors, reference = '') {
        const list = summary.querySelector('ul');
        list.replaceChildren();
        for (const group of fieldGroups) {
            const line = group.querySelector('[data-field-error]');
            if (line) line.hidden = true;
            for (const control of group.querySelectorAll('[aria-invalid]')) control.removeAttribute('aria-invalid');
        }
        for (const [key, messages] of Object.entries(errors)) {
            const message = Array.isArray(messages) ? messages[0] : messages;
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
            const group = fieldGroups.find(field => field.dataset.ebtField === key);
            const line = group?.querySelector('[data-field-error]');
            if (line) {
                line.textContent = message;
                line.hidden = false;
                for (const control of group.querySelectorAll('input:not([type="hidden"]), select')) control.setAttribute('aria-invalid', 'true');
            }
        }
        if (list.childElementCount && reference) {
            const item = document.createElement('li');
            item.textContent = reference;
            list.append(item);
        }
        summary.hidden = list.childElementCount === 0;
        if (!summary.hidden) summary.focus();
    }

    const saveButtons = [...document.querySelectorAll('button[form="ebt-details"]')];
    const ageOutput = form.querySelector('[data-ebt-age]');
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saveButtons.some(button => button.disabled)) return;
        const payload = new FormData(form);
        payload.set('intent', event.submitter?.value ?? 'save');
        saveButtons.forEach(button => { button.disabled = true; });
        status.hidden = false;
        status.textContent = translate('saving');
        showErrors({});
        try {
            const [response, body] = await send(form.action, payload);
            if (!response.ok) {
                status.hidden = true;
                showErrors(body.errors ?? {application: failure(response, body)}, supportReference(response, body));
                return;
            }
            form.elements.namedItem('revision').value = body.revision;
            ageOutput.dataset.age = body.age ?? '';
            ageOutput.textContent = body.age === null ? '—' : number(body.age);
            status.hidden = false;
            status.textContent = body.message;
            consent.checked = body.ready;
            if (body.redirect) window.location.assign(body.redirect);
        } catch {
            status.hidden = true;
            showErrors({application: translate('generic_retry')});
        } finally {
            saveButtons.forEach(button => { button.disabled = false; });
        }
    });

    for (const upload of document.querySelectorAll('[data-ebt-upload]')) {
        const card = upload.closest('[data-ebt-condition]');
        const input = upload.elements.namedItem('file');
        const message = upload.querySelector('[data-ebt-upload-message]');
        const size = upload.querySelector('[data-ebt-source-size]');
        const crop = upload.querySelector('[data-ebt-crop]');
        const canvas = crop?.querySelector('canvas');
        const imagePreview = upload.querySelector('[data-ebt-image-preview]');
        const cropButton = crop?.querySelector('[data-ebt-crop-submit]');
        const button = upload.querySelector('[data-upload-button]');
        let bitmap = null;
        let selection = 0;
        function resetPreview() {
            bitmap?.close();
            bitmap = null;
            size.hidden = true;
            if (imagePreview) imagePreview.hidden = true;
            if (crop) {
                crop.open = false;
                crop.hidden = true;
            }
        }
        function draw() {
            const zoom = Number(crop.querySelector('[data-ebt-range="zoom"]').value) / 100;
            const horizontal = Number(crop.querySelector('[data-ebt-range="horizontal"]').value) / 100;
            const vertical = Number(crop.querySelector('[data-ebt-range="vertical"]').value) / 100;
            const scale = Math.max(canvas.width / bitmap.width, canvas.height / bitmap.height) * zoom;
            const width = canvas.width / scale;
            const height = canvas.height / scale;
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(bitmap, (bitmap.width - width) * horizontal, (bitmap.height - height) * vertical,
                width, height, 0, 0, canvas.width, canvas.height);
        }
        input.addEventListener('change', async () => {
            const current = ++selection;
            resetPreview();
            message.hidden = true;
            const file = input.files[0];
            if (!file || file.size > 2 * 1024 * 1024 || !file.type.startsWith('image/') || !window.createImageBitmap) return;
            try {
                const selected = await createImageBitmap(file);
                if (current !== selection) {
                    selected.close();
                    return;
                }
                size.hidden = false;
                size.textContent = translate('source_size', {width: number(selected.width), height: number(selected.height)});
                if (crop) {
                    bitmap = selected;
                    crop.hidden = false;
                    crop.open = true;
                    draw();
                } else {
                    const scale = Math.min(1, 320 / selected.width, 240 / selected.height);
                    imagePreview.width = Math.max(1, Math.round(selected.width * scale));
                    imagePreview.height = Math.max(1, Math.round(selected.height * scale));
                    imagePreview.getContext('2d').drawImage(selected, 0, 0, imagePreview.width, imagePreview.height);
                    imagePreview.hidden = false;
                    selected.close();
                }
            } catch {
                message.hidden = false;
                message.classList.add('field-error');
                message.textContent = translate('file_corrupt');
            }
        });
        crop?.addEventListener('input', () => { if (bitmap) draw(); });

        async function uploadFile(blob = null) {
            if (button.disabled) return;
            button.disabled = true;
            if (cropButton) cropButton.disabled = true;
            message.hidden = false;
            message.classList.remove('field-error');
            message.textContent = translate('uploading');
            const payload = new FormData(upload);
            payload.set('identity_type', identity.value);
            payload.set('overseas_work', overseas() ? '1' : '0');
            if (blob) payload.set('file', blob, 'crop.png');
            try {
                const [response, body] = await send(upload.action, payload);
                if (!response.ok) {
                    message.classList.add('field-error');
                    message.textContent = [failure(response, body), supportReference(response, body)].filter(Boolean).join(' · ');
                    return;
                }
                const stored = card.querySelector('[data-ebt-stored]');
                const image = stored.querySelector('[data-ebt-stored-image]');
                stored.querySelector('[data-ebt-stored-link]').href = body.url;
                image.hidden = !body.image;
                if (body.image) image.src = body.url;
                stored.hidden = false;
                button.dataset.i18n = 'ebt.replace';
                button.textContent = translate('replace');
                message.textContent = body.message;
                input.value = '';
                selection++;
                resetPreview();
                consent.checked = false;
                const line = upload.querySelector('[data-field-error]');
                line.hidden = true;
                input.removeAttribute('aria-invalid');
            } catch {
                message.classList.add('field-error');
                message.textContent = translate('generic_retry');
            } finally {
                button.disabled = false;
                if (cropButton) cropButton.disabled = false;
            }
        }
        upload.addEventListener('submit', event => {
            event.preventDefault();
            uploadFile();
        });
        cropButton?.addEventListener('click', () => {
            if (bitmap) canvas.toBlob(blob => { if (blob) uploadFile(blob); }, 'image/png');
        });
    }

    new MutationObserver(() => {
        updateVisibility();
        if (ageOutput.dataset.age) ageOutput.textContent = number(Number(ageOutput.dataset.age));
    }).observe(document.documentElement, {attributes: true, attributeFilter: ['lang']});
}
