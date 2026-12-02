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
    const yearId = yearSelect.value;
    const assessmentId = assessmentSelect.value;
    const classId = classSelect.value;
    const cols = matrixHead?.querySelector('tr')?.children.length || 4;

    if (!yearId || !assessmentId || !classId) {
        matrixBody.innerHTML = `<tr><td colspan="${cols}">Select year, assessment, and class.</td></tr>`;
        return;
    }

    matrixBody.innerHTML = `<tr><td colspan="${cols}">Loading...</td></tr>`;
    if (messageBox) {
        messageBox.textContent = '';
    }

    const params = new URLSearchParams({
        year_id: yearId,
        assessment_id: assessmentId,
        class_id: classId,
    });

    try {
        const response = await fetch(`${apiUrls.summativeMatrix}?${params.toString()}`, {
            headers: {
                'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
            },
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            const errorText = result.message || result.error || 'Failed to load report.';
            matrixBody.innerHTML = `<tr><td colspan="${cols}">${errorText}</td></tr>`;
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
                .map((s) => {
                    const entry = scores[s.id];
                    if (!entry || entry.marks === null || entry.marks === undefined) {
                        return '<td>-</td>';
                    }

                    const level = entry.level ?? '';
                    return `<td>${entry.marks}${level}</td>`;
                })
                .join('');

            const avgText =
                student.average !== null && student.average !== undefined
                    ? `${student.average}${student.av_level ?? ''}`
                    : '-';

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${student.adm ?? '-'}</td>
                <td>${student.name}</td>
                ${cells}
                <td>${avgText}</td>
            `;
            matrixBody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading summative matrix:', error);
        matrixBody.innerHTML = `<tr><td colspan="${cols}">Error loading report.</td></tr>`;
    }
}

generateBtn.addEventListener('click', loadMatrix);