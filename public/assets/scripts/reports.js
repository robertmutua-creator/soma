const form = document.getElementById('reportsForm');
const yearSelect = document.getElementById('years');
const assessmentSelect = document.getElementById('assessment');
const classSelect = document.getElementById('class');
const generateBtn = document.getElementById('generateReport');
const messageBox = document.getElementById('reportMessage');
const matrixHead = document.getElementById('matrixHead');
const matrixBody = document.getElementById('matrixBody');
const tokenInput = document.getElementById('token');

const apiUrls = {
    summativeMatrix: '/api/school/reports/summative',
};


async function loadMatrix() {
    const yearId=yearSelect.value;
    const assessmentId=assessmentSelect.value;
    const classId=classSelect.value;

    if (!yearId || !assessmentId || !classId) {
        matrixBody.innerHTML = '<tr><td colspan="4">Select year, assessment, and class.</td></tr>';
        return;
    }

    matrixBody.innerHTML = '<tr><td colspan="4">Loading...</td></tr>';

    const params = new URLSearchParams({
        year_id: yearId,
        assessment_id: assessmentId,
        class_id: classId,
    });

   const response = await fetch(`${apiUrls.summativeMatrix}?${params.toString()}`, {
        headers: {
            'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
        },
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
        matrixBody.innerHTML = `<tr><td colspan="100%">${result.message || result.error || 'Failed to load report.'}</td></tr>`;
        return;
    }

    const subjects = result.subjects || [];
    const students = result.students || [];

    matrixHead.innerHTML = `
        <tr>
            <th>#</th>
            <th>Adm</th>
            <th>Name</th>
            ${subjects.map((s) => `<th title="${s.name}">${s.code}</th>`).join('')}
            <th>Average</th>
        </tr>
    `;

    if (students.length === 0) {
        matrixBody.innerHTML = `<tr><td colspan="${subjects.length + 4}">No scores found.</td></tr>`;
        return;
    }

    matrixBody.innerHTML = '';

    students.forEach((student, index) => {
        const scores = student.scores || {};
        const cells = subjects
            .map((s) => `<td>${scores[s.id]?.marks ?? '-'}</td>`)
            .join('');

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${index + 1}</td>
            <td>${student.adm ?? '-'}</td>
            <td>${student.name}</td>
            ${cells}
            <td>${student.average ?? '-'}</td>
        `;
        matrixBody.appendChild(row);
    });
}

generateBtn.addEventListener('click',loadMatrix);