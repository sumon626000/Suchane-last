const rows = document.querySelector('[data-emergency-rows]');
const add = document.querySelector('[data-emergency-add]');
const template = document.querySelector('[data-emergency-template]');
if (rows && add && template) {
    let nextIndex = Math.max(-1, ...Array.from(rows.querySelectorAll('input'), input => Number(input.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;
    function refresh() {
        rows.querySelectorAll('[data-emergency-remove]').forEach(button => { button.hidden = false; });
        add.disabled = rows.children.length >= 50;
    }
    add.hidden = false;
    add.addEventListener('click', () => {
        if (rows.children.length >= 50) return;
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('input').forEach(input => { input.name = input.name.replace('__INDEX__', String(nextIndex)); });
        const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
        fragment.querySelectorAll('[data-i18n]').forEach(element => {
            const [group, key] = element.dataset.i18n.split('.');
            element.textContent = catalog[document.documentElement.lang]?.[group]?.[key] ?? element.textContent;
        });
        nextIndex++;
        rows.append(fragment);
        refresh();
        rows.lastElementChild.querySelector('input').focus();
    });
    rows.addEventListener('click', event => {
        const remove = event.target.closest('[data-emergency-remove]');
        if (remove) { remove.closest('[data-emergency-row]').remove(); refresh(); }
    });
    refresh();
}
