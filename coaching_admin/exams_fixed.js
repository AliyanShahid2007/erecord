// Fixed JS for exams.php - no PHP echo issues
const BASE_URL = '/erecord/';

function updateRowStatus(input, total, pass) {
    const marks = parseFloat(input.value) || 0;
    const pct = (marks / total) * 100;
    const sid = input.dataset.student;
    const cell = document.querySelector('.status-cell-' + sid);
    if (cell) {
        cell.innerHTML = pct >= (pass / total * 100) ?
            '<span class="badge badge-success">Pass</span>' :
            '<span class="badge badge-danger">Fail</span>';
    }
}

async function saveResults(examId) {
    const fd = new FormData();
    fd.append('action', 'enter_results');
    fd.append('exam_id', examId);
    document.querySelectorAll('.marks-input').forEach(inp => {
        if (inp.value !== '') fd.append(`results[${inp.dataset.student}]`, inp.value);
    });
    const r = await fetch(BASE_URL + 'coaching_admin/exams.php', {method: 'POST', body: fd});
    const d = await r.json();
    App.toast(d.message, d.success ? 'success' : 'error');
    if (d.success) setTimeout(() => window.location.href = BASE_URL + 'coaching_admin/exams.php', 1200);
}

