<?php

declare(strict_types=1);

namespace App\Controllers\School;

use App\Core\Controller;
use App\Models\Assessments;
use App\Models\Classes;
use App\Models\PerformanceLevels;
use App\Models\Reports;
use App\Models\School;
use App\Models\Years;
use Throwable;

class ReportsController extends Controller
{
    private int $schoolId;
    private Years $years;
    private Classes $classes;
    private Assessments $assessments;
    private Reports $reports;

    public function __construct()
    {
        $this->auth('school');

        $schoolId = $this->schoolid();
        if ($schoolId === null || $schoolId <= 0) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'School context is missing.',
            ], 403);
        }

        $this->schoolId    = $schoolId;
        $this->years       = new Years($this->schoolId);
        $this->classes     = new Classes($this->schoolId);
        $this->assessments = new Assessments($this->schoolId);
        $this->reports     = new Reports($this->schoolId);
    }

    public function index(): void
    {
        $this->view([
            'title'       => 'Summative Reports Matrix',
            'years'       => $this->years->all(),
            'classes'     => $this->classes->all(),
            'assessments' => $this->assessments->all(),
            'content'     => 'schools/reports',
            'script'      => 'reports',
            'school'      => (new School())->find($this->schoolid())
        ]);
    }

    // public function summativeMatrix(): void
    // {
    //     $classId      = (int) (filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT) ?: 0);
    //     $assessmentId = (int) (filter_input(INPUT_GET, 'assessment_id', FILTER_VALIDATE_INT) ?: 0);
    //     $yearId       = (int) (filter_input(INPUT_GET, 'year_id', FILTER_VALIDATE_INT) ?: 0);

    //     if ($classId <= 0 || $assessmentId <= 0 || $yearId <= 0) {
    //         $this->jresponse([
    //             'status'  => 'error',
    //             'message' => 'All fields are required.',
    //         ], 422);
    //     }

    //     try {
    //         $rows   = $this->reports->getSummativeMatrix($classId, $assessmentId, $yearId);
    //         $levels = (new PerformanceLevels($this->schoolId))->all();
    //         $matrix = $this->buildSummativeMatrix($rows, $levels);

    //         $this->jresponse([
    //             'success'  => true,
    //             'subjects' => $matrix['subjects'],
    //             'students' => $matrix['students'],
    //             'levels'   => (new PerformanceLevels())->all(),
    //         ]);
    //     } catch (Throwable $th) {
    //         error_log('ReportsController::summativeMatrix error: ' . $th->getMessage());
    //         $this->jresponse([
    //             'status'  => 'error',
    //             'message' => 'Failed to load summative report.',
    //         ], 500);
    //     }
    // }


    // private function buildSummativeMatrix(array $rows, array $levels = []): array
    // {
    //     $subjects = [];
    //     $students = [];

    //     foreach ($rows as $row) {
    //         $studentId = (int) $row['student_id'];

    //         if (!isset($students[$studentId])) {
    //             $students[$studentId] = [
    //                 'student_id' => $studentId,
    //                 'adm'        => $row['adm'],
    //                 'name'       => (string) $row['student_name'],
    //                 'scores'     => [],
    //                 '_total'     => 0.0,
    //                 '_count'     => 0,
    //                 'average'    => null,
    //                 'av_level'   => null,
    //             ];
    //         }

    //         if ($row['subject_id'] !== null && $row['marks'] !== null) {
    //             $subjectId = (int) $row['subject_id'];
    //             $marks     = (float) $row['marks'];

    //             $subjects[$subjectId] = [
    //                 'id'   => $subjectId,
    //                 'code' => (string) $row['subject_code'],
    //                 'name' => (string) $row['subject_name'],
    //             ];

    //             $students[$studentId]['scores'][$subjectId] = [
    //                 'marks' => $marks,
    //                 'level' => $row['performance_level'],
    //             ];

    //             $students[$studentId]['_total'] += $marks;
    //             $students[$studentId]['_count']++;
    //         }
    //     }

    //     usort($subjects, static fn(array $a, array $b): int => strcmp($a['code'], $b['code']));

    //     foreach ($students as &$student) {
    //         if ($student['_count'] > 0) {
    //             $avg = round($student['_total'] / $student['_count'], 2);
    //             $student['average']  = $avg;
    //             $student['av_level'] = $this->getLevel($avg);
    //         }
    //         unset($student['_total'], $student['_count']);
    //     }
    //     unset($student);

    //     return [
    //         'students' => array_values($students),
    //         'subjects' => array_values($subjects),
    //     ];
    // }

    public function summativeMatrix(): void
    {
        $classId      = (int) (filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT) ?: 0);
        $assessmentId = (int) (filter_input(INPUT_GET, 'assessment_id', FILTER_VALIDATE_INT) ?: 0);
        $yearId       = (int) (filter_input(INPUT_GET, 'year_id', FILTER_VALIDATE_INT) ?: 0);

        if ($classId <= 0 || $assessmentId <= 0 || $yearId <= 0) {
            $this->jresponse([
                'status'  => 'error',
                'message' => 'All fields are required.',
            ], 422);
        }

        try {
            $rows     = $this->reports->getSummativeMatrix($classId, $assessmentId, $yearId);
            $levels   = (new PerformanceLevels($this->schoolId))->all();
            $subjects = [];
            $students = [];

            foreach ($rows as $row) {
                $studentId = (int) $row['student_id'];

                if (!isset($students[$studentId])) {
                    $students[$studentId] = [
                        'student_id' => $studentId,
                        'adm'        => $row['adm'],
                        'name'       => (string) $row['student_name'],
                        'scores'     => [],
                        '_total'     => 0.0,
                        '_count'     => 0,
                        'average'    => null,
                        'av_level'   => null,
                    ];
                }

                if ($row['subject_id'] !== null && $row['marks'] !== null) {
                    $subjectId = (int) $row['subject_id'];
                    $marks     = (float) $row['marks'];

                    $subjects[$subjectId] = [
                        'id'   => $subjectId,
                        'code' => (string) $row['subject_code'],
                        'name' => (string) $row['subject_name'],
                    ];

                    $students[$studentId]['scores'][$subjectId] = [
                        'marks' => $marks,
                        'level' => $row['performance_level'],
                    ];

                    $students[$studentId]['_total'] += $marks;
                    $students[$studentId]['_count']++;
                }
            }

            usort($subjects, static fn(array $a, array $b): int => strcmp($a['code'], $b['code']));

            foreach ($students as &$student) {
                if ($student['_count'] > 0) {
                    $avg = round($student['_total'] / $student['_count'], 2);
                    $student['average']  = $avg;
                    $student['av_level'] = $this->getLevel($avg);
                }
                unset($student['_total'], $student['_count']);
            }
            unset($student);

            $this->jresponse([
                'success'  => true,
                'subjects' => array_values($subjects),
                'students' => array_values($students),
                'levels'   => $levels,
            ]);
        } catch (Throwable $th) {
            error_log('ReportsController::summativeMatrix error: ' . $th->getMessage());
            $this->jresponse([
                'status'  => 'error',
                'message' => 'Failed to load summative report.',
            ], 500);
        }
    }
}
