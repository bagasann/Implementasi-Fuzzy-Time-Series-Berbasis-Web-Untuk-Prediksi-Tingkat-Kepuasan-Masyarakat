<?php
require_once __DIR__ . '/../models/Survey.php';

class SurveyController {
    public function submitSurvey($data) {
        // $data: ['q1' => ..., 'q2' => ..., ...]
        return Survey::saveSurvey($data);
    }

    public function handleSubmitPengunjung() {
        if (isset($_GET['action']) && $_GET['action'] === 'submit_pengunjung') {
            $data = $_POST;
            if (isset($data['institution_id'])) {
                $institution_id = intval($data['institution_id']);
                unset($data['institution_id']);
                // Hanya ambil field q1-q9
                $questions = [];
                foreach ($data as $key => $val) {
                    if (strpos($key, 'q') === 0) $questions[$key] = $val;
                }
                require_once __DIR__ . '/../models/Survey.php';
                Survey::saveSurvey($questions, $institution_id);
                header('Location: ../views/survey/thanks_survey.php');
                exit;
            } else {
                header('Location: ../views/survey/form_pengunjung.php?error=1');
                exit;
            }
        }
    }
}

// Eksekusi handler jika file ini diakses langsung
if (php_sapi_name() !== 'cli') {
    (new SurveyController())->handleSubmitPengunjung();
} 