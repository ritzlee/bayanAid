<?php
// COMMENT: Isasama ang database connection para makuha ang statistics.
require_once 'config/database.php';

// COMMENT: Sasabihin sa browser na magpapadala ito ng JSON data.
header('Content-Type: application/json');

try {
    // Total complaints
    // COMMENT: Kunin ang kabuuang bilang ng lahat ng complaints sa database.
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Pending complaints
    // COMMENT: Bilangin kung ilan ang naka-Pending na status.
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM complaints WHERE status = 'Pending'");
    $pending = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];
    
    // Resolved complaints
    // COMMENT: Bilangin kung ilan ang naka-Resolved na status.
    $stmt = $pdo->query("SELECT COUNT(*) as resolved FROM complaints WHERE status = 'Resolved'");
    $resolved = $stmt->fetch(PDO::FETCH_ASSOC)['resolved'];
    
    // Unique complainants
    // COMMENT: Bilangin kung ilang magkakaibang tao ang nagreklamo (count distinct para hindi paulit-ulit ang pangalan).
    $stmt = $pdo->query("SELECT COUNT(DISTINCT complainant_name) as complainants FROM complaints");
    $complainants = $stmt->fetch(PDO::FETCH_ASSOC)['complainants'];
    
    // COMMENT: Ibalik ang datos sa JSON format para magamit ng JavaScript sa homepage.
    echo json_encode([
        'total' => $total,
        'pending' => $pending,
        'resolved' => $resolved,
        'complainants' => $complainants
    ]);
} catch(Exception $e) {
    // COMMENT: Pag nagka-error, magpapakita ng error message.
    echo json_encode(['error' => 'Unable to fetch statistics']);
}
?>