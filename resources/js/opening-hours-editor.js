/**
 * Editor for weekly opening hours: copy the times of a weekday to other days or clear a day.
 * Changes are only stored when the surrounding form is submitted.
 */

// Some browsers (e.g. Firefox) keep the displayed time of a time input, when its value is
// set to an empty string. Replacing the input with an empty copy reliably clears it.
const setValue = (input, newValue) => {
    if (newValue) {
        input.value = newValue;
        return;
    }

    const empty = input.cloneNode(false);
    empty.removeAttribute('value');
    empty.value = '';
    input.replaceWith(empty);
};

document.querySelectorAll('[data-opening-hours-editor]').forEach((editor) => {
    editor.addEventListener('click', (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) {
            return;
        }

        const row = button.closest('tr[data-day]');
        const day = Number(row.dataset.day);
        const field = (r, name) => r.querySelector(`[data-field="${name}"]`);
        const rowOf = (d) => editor.querySelector(`tr[data-day="${d}"]`);
        const copyTo = (d) => {
            const target = rowOf(d);
            if (!target || d === day) {
                return;
            }

            setValue(field(target, 'open'), field(row, 'open').value);
            setValue(field(target, 'close'), field(row, 'close').value);
            target.classList.add('table-success');
            setTimeout(() => target.classList.remove('table-success'), 800);
        };

        switch (button.dataset.copy) {
            case 'clear':
                setValue(field(row, 'open'), '');
                setValue(field(row, 'close'), '');
                break;
            case 'next':
                copyTo(day + 1);
                break;
            case 'weekdays':
                [1, 2, 3, 4, 5].forEach(copyTo);
                break;
            case 'all':
                [1, 2, 3, 4, 5, 6, 7].forEach(copyTo);
                break;
            default:
                copyTo(Number(button.dataset.copy));
        }
    });
});
