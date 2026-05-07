php
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'header.php';
include 'db.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get file count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_files WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$fileCount = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>

<h2>Welcome, <?php echo htmlspecialchars($username); ?>! 🌿</h2>
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card text-center p-4">
            <h4>📁 Your Resources</h4>
            <p>You have uploaded <strong><?php echo $fileCount; ?></strong> file(s).</p>
            <a href="files.php" class="btn btn-success">Manage Files</a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card text-center p-4">
            <h4>📢 Take Action</h4>
            <p>Learn how you can help stop deforestation.</p>
            <a href="precautions.php" class="btn btn-primary">Precautions</a>
        </div>
    </div>
</div>

<div class="card mt-4 p-3">
    <h4>🌱 Did you know?</h4>
    <p>Planting just one tree can absorb up to 22 kg of CO₂ per year.</p>
</div>

<?php include 'footer.php'; ?>