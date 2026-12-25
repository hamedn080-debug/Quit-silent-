// Everything works without this file. It only counts the answers and stops a second press.
for (const form of document.querySelectorAll('form[data-once]')) {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button');
        // After the browser has taken the form, or a disabled button could stop it.
        setTimeout(() => { button.disabled = true; });
    });
}

const questions = document.querySelector('form[data-count]');
if (questions) {
    const total = Number(questions.dataset.count);
    const line = questions.querySelector('.progress');
    const show = () => { line.textContent = `أجبت عن ${questions.querySelectorAll('input[type=radio]:checked').length} من ${total}`; };
    questions.addEventListener('change', show);
    show();
}

// The browser may keep the old page, with its disabled button, for the "back" gesture.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.reload();
});
