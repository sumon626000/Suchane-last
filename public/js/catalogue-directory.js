const district = document.querySelector('[data-campus-district]');
const upazila = document.querySelector('[data-campus-upazila]');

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

const form = district.form;
const mapInput = form.elements.namedItem('map_url');
const addressEn = form.elements.namedItem('address_en');
const addressBn = form.elements.namedItem('address_bn');
const mapPreview = form.querySelector('[data-campus-map-preview]');

function updateMapPreview() {
    const address = addressEn.value.trim() || addressBn.value.trim();
    const entered = mapInput.value.trim();
    let url;
    if (entered) {
        try { url = new URL(entered); } catch { /* Wait for a valid URL. */ }
    } else if (address) {
        url = new URL('https://www.google.com/maps/search/');
        url.searchParams.set('api', '1');
        url.searchParams.set('query', address);
    }
    const available = url && ['http:', 'https:'].includes(url.protocol);
    mapPreview.hidden = !available;
    if (available) mapPreview.href = url.href;
    else mapPreview.removeAttribute('href');
}

for (const input of [mapInput, addressEn, addressBn]) {
    input.addEventListener('input', updateMapPreview);
}
updateMapPreview();

const photoInput = form.elements.namedItem('photo');
const photoPreview = form.querySelector('[data-campus-photo-preview]');
const previewImage = photoPreview.querySelector('img');

photoInput.addEventListener('change', () => {
    const file = photoInput.files[0];
    photoPreview.hidden = true;
    previewImage.removeAttribute('src');
    if (!file || file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;

    const reader = new FileReader();
    reader.onload = async () => {
        if (photoInput.files[0] !== file) return;
        previewImage.src = reader.result;
        try { await previewImage.decode(); } catch { return; }
        if (photoInput.files[0] === file) photoPreview.hidden = false;
    };
    reader.readAsDataURL(file);
});
