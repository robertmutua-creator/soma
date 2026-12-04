const form = document.getElementById('scores');
const assessmentSelect = document.getElementById('assessment');
const subjectSelect = document.getElementById('subject');
const optionalsDiv = document.getElementById('optionals');
const strandSelect = document.getElementById('strand');
const substrandSelect = document.getElementById('substrand');
const classSelect = document.getElementById('class');
const yearSelect = document.getElementById('years');
const scoresBody = document.getElementById('scoresBody');
const tokenInput = document.getElementById('token');
const maxInput = document.getElementById('max');
const sloInput=document.getElementById('slo');

const apiUrls = {
    strands: '/api/strands',
    substrands: '/api/substrands',
    scores: '/api/scores',
    saveScores: '/api/scores/save',
};

function getMaxScore() {
    const val = maxInput ? Number(maxInput.value) : 0;
    return val > 0 ? val : 100;
}

function toggleOptionals() {
    const selectedOption = assessmentSelect.options[assessmentSelect.selectedIndex];
    const type = selectedOption ? selectedOption.dataset.type : '';

    if (type === 'formative') {
        optionalsDiv.style.display = 'block';
        if (subjectSelect.value) {
            loadStrands();
        }
    } else {
        optionalsDiv.style.display = 'none';
        strandSelect.innerHTML = '<option value="">-- Select Strand --</option>';
        substrandSelect.innerHTML = '<option value="">-- Select Substrand --</option>';
    }
}

async function loadStrands() {
    strandSelect.innerHTML = '<option value="">-- Select Strand --</option>';
    substrandSelect.innerHTML = '<option value="">-- Select Substrand --</option>';

    const subjectId = subjectSelect.value;
    if (!subjectId) return;

    const response = await fetch(`${apiUrls.strands}?subject_id=${subjectId}`);
    const strands = await response.json();

    strands.forEach((strand) => {
        const option = document.createElement('option');
        option.value = strand.id;
        option.textContent = strand.name;
        strandSelect.appendChild(option);
    });
}

async function loadSubstrands() {
    substrandSelect.innerHTML = '<option value="">-- Select Substrand --</option>';

    const strandId = strandSelect.value;
    if (!strandId) return;

    const response = await fetch(`${apiUrls.substrands}?strand_id=${strandId}`);
    const substrands = await response.json();

    substrands.forEach((substrand) => {
        const option = document.createElement('option');
        option.value = substrand.id;
        option.textContent = substrand.name;
        substrandSelect.appendChild(option);
    });
}

async function loadStudents() {
    scoresBody.innerHTML = '';

    const classId = classSelect.value;
    const assessmentId = assessmentSelect.value;
    const subjectId = subjectSelect.value;
    const yearId = yearSelect.value;

    if (!classId || !assessmentId || !subjectId || !yearId) {
        scoresBody.innerHTML = '<tr><td colspan="4">Select year, assessment, subject, and class to load students.</td></tr>';
        return;
    }

    const maxScore = getMaxScore();
    const params = new URLSearchParams({
        class_id: classId,
        assessment_id: assessmentId,
        subject_id: subjectId,
        year_id: yearId,
    });

    if (strandSelect.value) {
        params.set('strand_id', strandSelect.value);
    }

    if (substrandSelect.value) {
        params.set('substrand_id', substrandSelect.value);
    }

    const response = await fetch(`${apiUrls.scores}?${params.toString()}`);
    const students = await response.json();

    if (!Array.isArray(students) || students.length === 0) {
        scoresBody.innerHTML = '<tr><td colspan="4">No students found.</td></tr>';
        return;
    }

    students.forEach((student, index) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${index + 1}</td>
            <td>${student.adm}</td>
            <td>${student.name}</td>
            <td>
                <input type="number" data-score-id="${student.score_id}" class="score" data-id="${student.studentid}" min="0" max="${maxScore}" step="any" value="${student.marks ?? ''}">
            </td>

            <td>
                <input type="text" size="4" class="label" data-id="${student.studentid}" value="${student.percentage ?? ''}%" disabled>
            </td>

            <td>
                <input type="text" size="4" class="label" data-id="${student.studentid}" value="${student.performance_level ?? ''}" disabled>
            </td>
        `;
        scoresBody.appendChild(row);
    });
}

async function uploadScores(event) {
    event.preventDefault();

    const scores = [];
    const inputs = document.querySelectorAll('.score');

    inputs.forEach((input) => {
        if (input.value !== '') {
            scores.push({
                score_id: input.dataset.scoreId?Number(input.dataset.scoreId):null,
                student_id: input.dataset.id,
                score: Number(input.value),
            });
        }
    });

    const data = {
        _token: tokenInput.value,
        year_id: yearSelect.value,
        assessment_id: assessmentSelect.value,
        max: getMaxScore(),
        subject_id: subjectSelect.value,
        strand_id: strandSelect.value || null,
        substrand_id: substrandSelect.value || null,
        slo:sloInput.value || null,
        class_id: classSelect.value,
        scores: scores,
    };

    const response = await fetch(apiUrls.saveScores, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': tokenInput.value,
        },
        body: JSON.stringify(data),
    });

    const result = await response.json();
    alert(result.message || 'Done');

    if (response.ok && result.status==='success') {
        await loadStudents();
    }
}

form.addEventListener('submit', uploadScores);
assessmentSelect.addEventListener('change', () => {
    toggleOptionals();
    loadStudents();
});
subjectSelect.addEventListener('change', () => {
    if (optionalsDiv.style.display !== 'none') {
        loadStrands();
    }
    loadStudents();
});
strandSelect.addEventListener('change', () => {
    loadSubstrands();
    loadStudents();
});
substrandSelect.addEventListener('change', loadStudents);
yearSelect.addEventListener('change', loadStudents);
maxInput.addEventListener('input', () => {
    const maxScore = getMaxScore();
    document.querySelectorAll('.score').forEach((input) => {
        input.max = maxScore;
    });
});

toggleOptionals();