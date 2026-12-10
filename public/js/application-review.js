document.querySelectorAll('[data-correction-template]').forEach((select) => {
    select.addEventListener('change', () => {
        const form = select.closest('form');
        const note = form?.querySelector('textarea[name="note"]');
        if (!note || !select.value) {
            return;
        }
        const addition = `${note.value.trim() ? '\n' : ''}${select.value}`;
        if (note.value.length + addition.length > note.maxLength) {
            return;
        }
        note.value += addition;
        note.dispatchEvent(new Event('input', { bubbles: true }));
        note.focus();
        select.value = '';
    });
});
