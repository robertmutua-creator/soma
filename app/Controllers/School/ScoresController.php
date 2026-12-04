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

    public function saveScores(): never
    {
        $input = $this->jrequest();
        $token = (string) ($input['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if (!$this->validateToken($token)) {
            $this->jresponse(['status' => 'error', 'message' => 'Invalid CSRF token'], 419);
        }

        $yearId       = filter_var($input['year_id'] ?? null, FILTER_VALIDATE_INT);
        $assessmentId = filter_var($input['assessment_id'] ?? null, FILTER_VALIDATE_INT);
        $subjectId    = filter_var($input['subject_id'] ?? null, FILTER_VALIDATE_INT);
        $classId      = filter_var($input['class_id'] ?? null, FILTER_VALIDATE_INT);
        $maxScore     = isset($input['max']) && is_numeric($input['max']) && (float) $input['max'] > 0
            ? (float) $input['max']
            : 100.0;
        $strandId     = !empty($input['strand_id']) ? filter_var($input['strand_id'], FILTER_VALIDATE_INT) : null;
        $substrandId  = !empty($input['substrand_id']) ? filter_var($input['substrand_id'], FILTER_VALIDATE_INT) : null;
        $slo = is_string($input['slo'] ?? null) && trim($input['slo']) !== '' ? mb_substr(trim($input['slo']), 0, 255, 'UTF-8') : null;
        if (!$assessmentId || !$subjectId || !$classId || !$yearId) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'Assessment, subject, class and year are required.',
            ], 422);
        }

        $assessment = $this->assessments->find((int) $assessmentId);
        $assessmentType = $assessment['type'] ?? '';
        if ($assessmentType === 'formative' && (!$strandId || !$substrandId || !$slo)) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'Both strand and substrand are required.',
            ], 422);
        }

        $rawScores = $input['scores'] ?? null;
        if (!is_array($rawScores) || count($rawScores) === 0) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'At least one student score is required.',
            ], 422);
        }

        $cleanScores = [];

        foreach ($rawScores as $row) {
            if (!is_array($row)) {
                continue;
            }

            $studentId  = filter_var($row['student_id'] ?? null, FILTER_VALIDATE_INT);
            $scoreVal   = $row['score'] ?? null;
            $rawScoreId = $row['score_id'] ?? null;
            $scoreId    = !empty($rawScoreId) ? filter_var($rawScoreId, FILTER_VALIDATE_INT) : null;

            if (!$studentId || !is_numeric($scoreVal)) {
                $this->jresponse([
                    'status'  => 'error',
                    'message' => 'Invalid student ID or score value provided.',
                ], 422);
            }

            if ($rawScoreId !== null && $rawScoreId !== '' && (!$scoreId || $scoreId <= 0)) {
                $this->jresponse([
                    'status'  => 'error',
                    'message' => 'Invalid score ID provided.',
                ], 422);
            }

            $numericScore = (float) $scoreVal;
            if ($numericScore < 0 || $numericScore > $maxScore) {
                $this->jresponse([
                    'status'  => 'error',
                    'message' => "Score must be between 0 and {$maxScore}.",
                ], 422);
            }

            $percentage = ($numericScore / $maxScore) * 100;
            $level = $this->getLevel($percentage);
            if ($level === null) {
                $this->jresponse([
                    'status'  => 'error',
                    'message' => 'No matching performance level found for score.',
                ], 422);
            }
            $cleanScores[] = [
                'score_id'          => $scoreId,
                'class_id'          => $classId,
                'student_id'        => $studentId,
                'assessment_id'     => $assessmentId,
                'subject_id'        => $subjectId,
                'strand_id'         => $strandId,
                'substrand_id'      => $substrandId,
                'marks'             => $numericScore,
                'percentage'        => $percentage,
                'slo'               => $slo,
                'performance_level' => is_array($level) ? ($level['code'] ?? $level['id']) : $level,
            ];
        }

        if (count($cleanScores) === 0) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'No valid scores to save.',
            ], 422);
        }

        try {
            foreach ($cleanScores as $entry) {
                $scoreId = $entry['score_id'];
                unset($entry['score_id']);

                if ($scoreId !== null && $scoreId > 0) {
                    $this->scores->update($scoreId, $entry);
                } else {
                    $this->scores->create($entry);
                }
            }

            $this->jresponse([
                'status'  => 'success',
                'message' => 'Saved.',
            ], 200);
        } catch (\Throwable $th) {
            error_log('Saving scores failed: ' . $th->getMessage());
            $this->jresponse([
                'status'  => 'error',
                'message' => 'Failed to save scores due to a server error.',
            ], 500);
        }
    }
}
