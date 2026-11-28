<?php

namespace App\Controllers\School;

use App\Core\Controller;
use App\Models\Assessments;
use App\Models\Classes;
use App\Models\Scores;
use App\Models\Subjects;

class ScoresController extends Controller
{
    private Scores $scores;
    private Classes $classes;
    private Assessments $assessments;
    private Subjects $subjects;

    public function __construct()
    {
        $this->auth('school');
        $this->scores = new Scores($this->schoolid());
        $this->classes = new Classes($this->schoolid());
        $this->assessments = new Assessments($this->schoolid());
        $this->subjects = new Subjects($this->schoolid());
    }

    // Display scores page
    public function index(): void
    {
        $assessments = $this->assessments->all();
        $classes = $this->classes->all();
        $subjects = $this->subjects->all();
        $this->view([
            'assessments' => $assessments,
            'classes' => $classes,
            'subjects' => $subjects,
            'script' => 'scores',
            'token' => $this->token(),
            'title' => 'Scores Management',
            'content' => 'schools/scores',
        ]);
    }
}
