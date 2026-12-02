<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class Reports extends Model
{
    protected string $table = 'scores';

    public function getSummativeMatrix(int $classId, int $assessmentId, int $academicYear): array
    {
        try {
            $sql = <<<'SQL'
                    SELECT
                        u.id AS student_id,
                        u.adm,
                        u.name as student_name,
                        sub.id as subject_id,
                        sub.code as subject_code,
                        sub.name as subject_name,
                        sc.marks,
                        sc.performance_level
                    FROM enrollments e
                    INNER JOIN users u
                        ON u.id=e.student_id
                        AND u.school_id=e.school_id
                    INNER JOIN scores sc
                        ON sc.student_id=u.id
                        AND sc.school_id=e.school_id
                        AND sc.class_id=e.class_id
                        AND sc.assessment_id=:assessment_id
                    INNER JOIN assessments a
                        ON a.id=sc.assessment_id
                        AND a.school_id=sc.school_id
                        AND a.type='summative'
                    LEFT JOIN subjects sub
                        ON sub.id=sc.subject_id
                        AND sub.school_id=sc.school_id
                    WHERE e.school_id=:school_id
                        AND e.class_id=:class_id
                        AND e.year_id=:year_id
                        AND e.status='active'
                    ORDER BY
                        u.adm ASC,
                        sub.code ASC
                SQL;

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':school_id' => $this->schoolId,
                ':class_id' => $classId,
                ':year_id' => $academicYear,
                ':assessment_id' => $assessmentId,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
