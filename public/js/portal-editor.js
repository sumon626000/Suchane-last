const form = document.querySelector('[data-cms-entry]');
const kind = form.elements.namedItem('kind');

function showKindFields() {
    for (const element of form.querySelectorAll('[data-for-kind]')) {
        element.hidden = !element.dataset.forKind.split(' ').includes(kind.value);
    }
}

kind.addEventListener('change', showKindFields);
showKindFields();
