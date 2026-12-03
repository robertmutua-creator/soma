const form = document.getElementById('reportsForm');
const yearSelect = document.getElementById('years');
const assessmentSelect = document.getElementById('assessment');
const classSelect = document.getElementById('class');
const generateBtn = document.getElementById('generateReport');
const printBtn = document.getElementById('printReport');
const messageBox = document.getElementById('reportMessage');
const reportMeta = document.getElementById('reportMeta');
const matrixTable = document.getElementById('summativeMatrixTable');
const matrixHead = document.getElementById('matrixHead');
const matrixBody = document.getElementById('matrixBody');
const tokenInput = document.getElementById('token');

const apiUrls = {
    summativeMatrix: '/api/school/reports/summative',
};

function getReportHeadingLines() {
    const selectedClass = classSelect?.options[classSelect.selectedIndex];
    const selectedExam = assessmentSelect?.options[assessmentSelect.selectedIndex];

    const className = selectedClass && selectedClass.value ? selectedClass.text.trim() : '';
    const examName = selectedExam && selectedExam.value ? selectedExam.text.trim() : '';

    return {
        className,
        examName: examName || 'Summative Report',
    };
}

function printReport() {
    if (!matrixTable) return;

    const schoolName = reportMeta?.dataset.schoolName || '';
    const schoolAddress = reportMeta?.dataset.schoolAddress || '';
    const rawLogo = reportMeta?.dataset.schoolLogo || '';
    const logoUrl = rawLogo ? `${window.location.origin}/uploads/${rawLogo.replace(/^\/+/, '')}` : '';
    const { className, examName } = getReportHeadingLines();
    const documentTitle = className ? `${className} - ${examName}` : examName;
    const headingHtml = className
        ? `${className}<br>${examName}`
        : examName;

    const printWin = window.open('', '_blank', 'width=1024,height=768');
    if (!printWin) return;

    printWin.document.open();
    printWin.document.write(`
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>${documentTitle}</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 12mm;
                }
                body {
                    font-family: Arial, sans-serif;
                    color: #000;
                    margin: 0;
                    padding: 0;
                }
                .school-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 14px;
                    padding-bottom: 10px;
                    margin-bottom: 14px;
                    border-bottom: 2px solid #000;
                }
                .school-spacer,
                .school-logo-wrap {
                    flex: 0 0 80px;
                    display: flex;
                    justify-content: flex-end;
                    align-items: center;
                }
                .school-details {
                    flex: 1;
                    text-align: center;
                }
                .school-logo {
                    max-height: 60px;
                    width: auto;
                    object-fit: contain;
                }
                .school-name {
                    margin: 0 0 4px;
                    font-size: 18px;
                }
                .school-address {
                    margin: 0;
                    font-size: 12px;
                }
                .exam-title {
                    text-align: center;
                    text-decoration: underline;
                    line-height: 1.4;
                    margin: 12px 0 16px;
                    font-size: 16px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 11px;
                }
                th, td {
                    border: 1px solid #000;
                    padding: 4px 6px;
                    text-align: left;
                }
                thead {
                    display: table-header-group;
                }
                tr {
                    break-inside: avoid;
                }
            </style>
        </head>
        <body>
            <header class="school-header">
                <div class="school-spacer" aria-hidden="true"></div>
                <div class="school-details">
                    <h2 class="school-name">${schoolName}</h2>
                    ${schoolAddress ? `<p class="school-address">${schoolAddress}</p>` : ''}
                </div>
                <div class="school-logo-wrap">
                    ${logoUrl ? `<img class="school-logo" src="${logoUrl}" alt="${schoolName}">` : ''}
                </div>
            </header>
            <h3 class="exam-title">${headingHtml}</h3>
            ${matrixTable.outerHTML}
            <script>
                window.onload = function () {
                    setTimeout(function () {
                        window.print();
                        window.close();
                    }, 150);
                };
            <\/script>
        </body>
        </html>
    `);
    printWin.document.close();
}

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
        const levels = Array.isArray(result.levels) ? result.levels : [];

        const resolveLevel = (score) => {
            if (score === null || score === undefined || Number.isNaN(score)) return '';
            const match = levels.find((lvl) => {
                const min = Number(lvl.min_score ?? lvl.min ?? 0);
                const max = Number(lvl.max_score ?? lvl.max ?? 100);
                return score >= min && score <= max;
            });
            return match ? (match.code ?? match.level ?? match.name ?? '') : '';
        };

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

        const subjectStats = subjects
            .map((s) => {
                let sum = 0;
                let count = 0;

                students.forEach((student) => {
                    const rawMark = student.scores?.[s.id]?.marks;
                    const mark = Number(rawMark);
                    if (rawMark !== null && rawMark !== undefined && !Number.isNaN(mark)) {
                        sum += mark;
                        count += 1;
                    }
                });

                if (count === 0) {
                    return '<td>-</td>';
                }

                const avg = Math.round(sum / count);
                return `<td>${avg}${resolveLevel(avg)}</td>`;
            })
            .join('');

        let overallSum = 0;
        let overallCount = 0;

        students.forEach((student) => {
            const avgVal = Number(student.average);
            if (student.average !== null && student.average !== undefined && !Number.isNaN(avgVal)) {
                overallSum += avgVal;
                overallCount += 1;
            }
        });

        const classAvgText =
            overallCount > 0
                ? (() => {
                      const classAvg = Math.round(overallSum / overallCount);
                      return `${classAvg}${resolveLevel(classAvg)}`;
                  })()
                : '-';

        const summaryRow = document.createElement('tr');
        summaryRow.className = 'summary-row';
        summaryRow.innerHTML = `
            <td></td>
            <td></td>
            <td><strong>Class Average</strong></td>
            ${subjectStats}
            <td><strong>${classAvgText}</strong></td>
        `;
        matrixBody.appendChild(summaryRow);
    } catch (error) {
        console.error('Error loading summative matrix:', error);
        matrixBody.innerHTML = `<tr><td colspan="${cols}">Error loading report.</td></tr>`;
    }
}

generateBtn.addEventListener('click', loadMatrix);
if (printBtn) {
    printBtn.addEventListener('click', printReport);
}