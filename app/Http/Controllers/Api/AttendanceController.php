<?php

require_once __DIR__ . '/Controller.php';

class AttendanceController extends Controller {

    public function index() {
        // Filter params
        $date = $_GET['date'] ?? date('Y-m-d');
        $courseId = $_GET['course_id'] ?? null;
        
        $sql = "SELECT ar.attendance_id, ar.student_id, ar.attendance_status, ar.attendance_date,
                       s.first_name, s.last_name, s.student_number
                FROM attendance_records ar
                JOIN students s ON ar.student_id = s.student_id
                WHERE ar.attendance_date = ?";
        $params = [$date];
        
        if ($courseId) {
            $sql .= " AND ar.course_id = ?";
            $params[] = $courseId;
        }
        
        $records = $this->db->fetchAll($sql, $params);
        $this->json(['data' => $records]);
    }

    public function store() {
        $data = $this->input;
        
        if (empty($data['course_id']) || empty($data['attendance_date']) || empty($data['records'])) {
            $this->error('Missing required fields');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->getConnection()->prepare("
                INSERT INTO attendance_records 
                (student_id, course_id, tutor_id, class_group_id, attendance_date, attendance_status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
                ON CONFLICT (student_id, course_id, attendance_date) 
                DO UPDATE SET attendance_status = EXCLUDED.attendance_status, updated_at = NOW()
            ");
            
            // Note: In MySQL use ON DUPLICATE KEY UPDATE syntax if not PGSQL
            // For now assuming the driver logic handles it or we use standard syntax if possible.
            // Since this is a monolith with hybrid drivers, let's use a check-insert/update loop or replace.
            // Simplified for this example:
            
            foreach ($data['records'] as $record) {
                // Check exist
                $exists = $this->db->fetchOne(
                    "SELECT attendance_id FROM attendance_records WHERE student_id = ? AND course_id = ? AND attendance_date = ?",
                    [$record['student_id'], $data['course_id'], $data['attendance_date']]
                );
                
                if ($exists) {
                    $this->db->execute(
                        "UPDATE attendance_records SET attendance_status = ?, updated_at = NOW() WHERE attendance_id = ?",
                        [$record['status'], $exists['attendance_id']]
                    );
                } else {
                     $this->db->execute(
                        "INSERT INTO attendance_records (student_id, course_id, tutor_id, class_group_id, attendance_date, attendance_status, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, NOW())",
                        [
                            $record['student_id'], 
                            $data['course_id'], 
                            1, // TODO: Get from Auth Token
                            $data['class_group_id'], 
                            $data['attendance_date'], 
                            $record['status']
                        ]
                    );
                }
            }
            
            $this->db->commit();
            $this->json(['status' => 'success', 'message' => 'Attendance recorded']);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->error($e->getMessage(), 500);
        }
    }
}
