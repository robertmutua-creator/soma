// Initializing DOM elements
const form = document.getElementById('scores');
const assessmentSelect = document.getElementById('assessment');
const subjectSelect = document.getElementById('subject');
const optionalsDiv = document.getElementById('optionals');
const strandSelect = document.getElementById('strand');
const substrandSelect = document.getElementById('substrand');
const classSelect = document.getElementById('class');
const yearSelect=document.getElementById('years');
const scoresBody = document.getElementById('scoresBody');
const tokenInput = document.getElementById('token');
const maxInput=document.getElementById("max");

const apiUrls={
    strands:'/api/strands',
    substrands:'/api/substrands',
    scores:'/api/scores'
}
function toggleOptionals() {
    const selectedOption=assessmentSelect.options[assessmentSelect.selectedIndex]
    const type=selectedOption?selectedOption.dataset.type:'';

    if (type==='formative') {
        optionalsDiv.style.display='block';
        if (subjectSelect.value) {
            loadStrands();
        }
    } else {
        optionalsDiv.style.display='none';
        strandSelect.innerHTML = '<option value="">-- Select Strand --</option>';
        substrandSelect.innerHTML = '<option value="">-- Select Substrand --</option>';
    }
}

async function loadStrands() {
    strandSelect.innerHTML='<option value="">-- Select Strand --</option>';
    substrandSelect.innerHTML='<option value="">-- Select Substrand --</option>';

    const subjectId=subjectSelect.value;
    if(!subjectId) return;

    const response=await fetch(`${apiUrls.strands}?subject_id=${subjectId}`);
    const strands=await response.json();

    strands.forEach((strand)=>{
        const option=document.createElement('option');
        option.value=strand.id;
        option.textContent=strand.name;
        strandSelect.appendChild(option);
    });
}

async function loadSubstrands() {
    substrandSelect.innerHTML='<option value="">-- Select Substrand --</option>';

    const strandId=strandSelect.value;
    if(!strandId) return;

    const response=await fetch(`${apiUrls.substrands}?strand_id=${strandId}`);
    const substrands=await response.json();

    substrands.forEach((substrand)=>{
        const option=document.createElement('option');
        option.value=substrand.id;
        option.textContent=substrand.name;
        substrandSelect.appendChild(option);
    });
}

async function loadStudents() {
    scoresBody.innerHTML='';
    
    const classId=classSelect.value;
    const assessmentId=assessmentSelect.value;
    const subjectId=subjectSelect.value;
    const yearId=yearSelect.value;
    if(!classId || !assessmentId || !subjectId || !yearId) return;

    const maxScore = maxInput && Number(maxInput.value) > 0 ? Number(maxInput.value) : 100;
    const params=new URLSearchParams({
        class_id:classId,
        assessment_id:assessmentId,
        subject_id:subjectId,
        year_id:yearId
    });

    if (strandSelect.value) {
        params.set('strand_id',strandSelect.value);
    }

    if (substrandSelect.value) {
        params.set('substrand_id',substrandSelect.value);
    }
    const response=await fetch(`${apiUrls.scores}?${params.toString()}`);
    const students=await response.json();

    students.forEach((student,index)=>{
        const row=document.createElement('tr');
        row.innerHTML=`
        <td>${index+1}</td>
        <td>${student.adm}</td>
        <td>${student.name}</td>
        <td>
            <input type="number" class="score" data-id="${student.studentid}" min="0" max="${maxScore}">
        </td>
        `;
        scoresBody.appendChild(row);
    });
}

async function uploadScores(event) {
    event.preventDefault();

    const scores=[];
    const inputs=document.querySelectorAll('.score');

    inputs.forEach((input)=>{
        if(input.value!==''){
            scores.push({
                student_id:input.dataset.id,
                score:Number(input.value)
            });
        }
    });

    const data={
    _token:tokenInput.value,
    assessment_id:assessmentSelect.value,
    subject_id:subjectSelect.value,
    strand_id:strandSelect.value ||null,
    substrand_id:substrandSelect.value || null,
    class_id:classSelect.value,
    scores:scores
    };

    const response=await fetch(apiUrls.scores,{
        method:'POST',
        headers:{
            'Content-Type':'application/json',
            'X-CSRF-TOKEN':tokenInput.value
        },
        body:JSON.stringify(data)
    });

    const result=await response.json();
    alert(result.message || 'Done');
}

// Event Listeners

// assessmentSelect.addEventListener('change',toggleOptionals);
// subjectSelect.addEventListener('change',loadStrands);
// strandSelect.addEventListener('change',loadSubstrands);
// classSelect.addEventListener('change',loadStudents);
// form.addEventListener('submit',uploadScores);
toggleOptionals();