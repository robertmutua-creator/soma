<?php

namespace App\Controllers\School;

use App\Core\Controller;
use App\Models\Assessments;
use App\Models\Classes;
use App\Models\Scores;
use App\Models\Subjects;
use App\Models\Years;

class ScoresController extends Controller
{
    private Scores $scores;
    private Classes $classes;
    private Assessments $assessments;
    private Subjects $subjects;
    private Years $years;
    public function __construct()
    {
        $this->auth('school');
        $this->scores = new Scores($this->schoolid());
        $this->classes = new Classes($this->schoolid());
        $this->assessments = new Assessments($this->schoolid());
        $this->subjects = new Subjects($this->schoolid());
        $this->years = new Years($this->schoolid());
    }

    // Display scores page
    public function index(): void
    {
        $assessments = $this->assessments->all();
        $classes = $this->classes->all();
        $subjects = $this->subjects->all();
        $years = $this->years->all();
        $this->view([
            'assessments' => $assessments,
            'classes' => $classes,
            'subjects' => $subjects,
            'script' => 'scores',
            'token' => $this->token(),
            'years' => $years,
            'title' => 'Scores Management',
            'content' => 'schools/scores',
        ]);
    }

    public function apiScores(): never
    {
        $classId      = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
        $assessmentId = filter_input(INPUT_GET, 'assessment_id', FILTER_VALIDATE_INT);
        $subjectId    = filter_input(INPUT_GET, 'subject_id', FILTER_VALIDATE_INT);
        $strandId     = filter_input(INPUT_GET, 'strand_id', FILTER_VALIDATE_INT) ?: null;
        $substrandId  = filter_input(INPUT_GET, 'substrand_id', FILTER_VALIDATE_INT) ?: null;
        $yearId       = filter_input(INPUT_GET, 'year_id', FILTER_VALIDATE_INT);

        if (!$classId || $classId <= 0 || !$assessmentId || $assessmentId <= 0 || !$subjectId || $subjectId <= 0 || !$yearId || $yearId <= 0) {
            $this->jresponse([
                'error' => 'class_id, assessment_id, year_id, and subject_id are required',
            ], 422);
        }

        $rows = $this->scores->getScores([
            'class_id'      => $classId,
            'assessment_id' => $assessmentId,
            'subject_id'    => $subjectId,
            'strand_id'     => $strandId,
            'substrand_id'  => $substrandId,
            'year_id'       => $yearId,
        ]);

        $this->jresponse($rows);
    }
}
