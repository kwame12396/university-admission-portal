// Small conveniences only. Every page works without JavaScript.
document.addEventListener('submit', (event) => {
  const question = event.submitter?.dataset.confirm;
  if (question && !window.confirm(question)) {
    event.preventDefault();
  }
});

const menuButton = document.querySelector('[data-menu]');
menuButton?.addEventListener('click', () => {
  const open = document.body.classList.toggle('menu-open');
  menuButton.setAttribute('aria-expanded', String(open));
});

// Each programme is saved on its own, so warn before leaving other rows that were changed.
const programmeForms = document.querySelectorAll('.programme');
if (programmeForms.length > 0) {
  const changed = new Set();
  programmeForms.forEach((form) => {
    form.addEventListener('input', () => changed.add(form));
    form.addEventListener('submit', () => changed.delete(form));
  });
  window.addEventListener('beforeunload', (event) => {
    if (changed.size > 0) {
      event.preventDefault();
    }
  });
}

// Only ask for the qualification's name when "Another qualification" is chosen.
const qualification = document.querySelector('#qualification');
const nameField = document.querySelector('#qualification_name')?.closest('.field');
if (qualification && nameField) {
  const show = () => { nameField.hidden = qualification.value !== 'Other'; };
  qualification.addEventListener('change', show);
  show();
}

// Live score on the results page. The server works out the score again when it is saved.
const resultsForm = document.querySelector('.results-form');
if (resultsForm) {
  const columns = [...document.querySelectorAll('[data-score] .score-column')];
  const total = document.querySelector('[data-score] figcaption strong');
  let dirty = false;

  const readRows = () => {
    const seen = new Set();
    return [...resultsForm.querySelectorAll('tbody tr')].flatMap((row) => {
      const [subject, grade] = row.querySelectorAll('select');
      const points = grade.selectedOptions[0]?.dataset.points;
      if (!subject.value || points === undefined || seen.has(subject.value)) {
        return [];
      }
      seen.add(subject.value);
      return [{ subject: subject.value, grade: grade.value, points: Number(points) }];
    });
  };

  const draw = () => {
    const best = readRows().sort((a, b) => b.points - a.points).slice(0, columns.length);
    columns.forEach((column, index) => {
      const result = best[index];
      const blocks = [...column.querySelectorAll('i')].reverse();
      blocks.forEach((block, height) => block.classList.toggle('on', result !== undefined && height < result.points));
      column.querySelector('b').textContent = result?.grade ?? '';
      column.querySelector('span').textContent = result?.subject ?? '';
    });
    total.textContent = String(best.reduce((sum, result) => sum + result.points, 0));
  };

  resultsForm.addEventListener('change', () => { dirty = true; draw(); });
  resultsForm.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', (event) => {
    if (dirty) {
      event.preventDefault();
    }
  });
}
