<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class Scores extends Model
{
    protected string $table = 'scores';

    // public function getScores(array $data): array
    // {
    //     try {
    //         $sql = "SELECT s.id as score_id, e.student_id, u.name as student_name, u.adm, s.marks, s.performance_level, e.status
    //                 FROM enrollments e
    //                 INNER JOIN users u ON e.student_id = u.id
    //                 LEFT JOIN scores s
    //                     ON e.student_id = s.student_id
    //                     AND s.school_id = e.school_id
    //                     AND s.class_id = e.class_id
    //                     AND s.assessment_id = :assessment
    //                     AND s.subject_id = :subject
    //                     AND (:strand IS NULL OR s.strand_id = :strand)
    //                     AND (:substrand IS NULL OR s.substrand_id = :substrand)
    //                 WHERE e.school_id = :school
    //                     AND e.class_id = :class
    //                     AND u.role = 'student'
    //                 ORDER BY u.adm DESC";

    //         $parameters = [
    //             ":school"     => $this->schoolId,
    //             ":class"      => (int) $data['class_id'],
    //             ":assessment" => (int) $data['assessment_id'],
    //             ":subject"    => (int) $data['subject_id'],
    //             ":strand"     => !empty($data['strand_id']) ? (int) $data['strand_id'] : null,
    //             ":substrand"  => !empty($data['substrand_id']) ? (int) $data['substrand_id'] : null,
    //         ];

    //         $stmt = $this->db->prepare($sql);
    //         $stmt->execute($parameters);
    //         return $stmt->fetchAll(PDO::FETCH_ASSOC);
    //     } catch (PDOException $e) {
    //         error_log($e->getMessage());
    //         return [];
    //     }
    // }

    public function getScores(array $data): array
    {
        try {
            $sql = "SELECT e.student_id AS studentid,
                       u.name,
                       u.adm,
                       s.id AS score_id,
                       s.marks,
                       s.performance_level,
                       s.percentage
                FROM enrollments e
                INNER JOIN users u ON u.id = e.student_id
                LEFT JOIN scores s
                    ON s.student_id = e.student_id
                    AND s.school_id = e.school_id
                    AND s.class_id = e.class_id
                    AND s.assessment_id = :assessment_id
                    AND s.subject_id = :subject_id
                    AND ((:strand_filter_null IS NULL AND s.strand_id IS NULL) OR s.strand_id = :strand_id)
                    AND ((:substrand_filter_null IS NULL AND s.substrand_id IS NULL) OR s.substrand_id = :substrand_id)
                WHERE u.role = 'student'
                  AND e.status = 'active'
                  AND e.school_id = :school
                  AND e.class_id = :class
                  AND e.year_id = :yearid
                ORDER BY u.adm ASC";

            $yearId      = (int) ($data['year_id'] ?? $data['current_year'] ?? 0);
            $strandId    = !empty($data['strand_id']) ? (int) $data['strand_id'] : null;
            $substrandId = !empty($data['substrand_id']) ? (int) $data['substrand_id'] : null;

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':school'                => $this->schoolId,
                ':class'                 => (int) $data['class_id'],
                ':yearid'                => $yearId,
                ':assessment_id'         => (int) $data['assessment_id'],
                ':subject_id'            => (int) $data['subject_id'],
                ':strand_filter_null'    => $strandId,
                ':strand_id'             => $strandId,
                ':substrand_filter_null' => $substrandId,
                ':substrand_id'          => $substrandId,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
