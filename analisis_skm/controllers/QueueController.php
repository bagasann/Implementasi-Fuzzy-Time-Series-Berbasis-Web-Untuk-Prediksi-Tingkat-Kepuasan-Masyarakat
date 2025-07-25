<?php
require_once __DIR__ . '/../models/Queue.php';
if (isset($_GET['action']) && $_GET['action'] === 'selesai' && isset($_GET['id'])) {
    $queue_id = intval($_GET['id']);
    Queue::updateStatus($queue_id, 'selesai');
    header('Location: ../views/operator/dashboard.php');
    exit;
}