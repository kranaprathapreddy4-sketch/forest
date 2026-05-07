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
$upload_dir = "uploads/";

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['resource_file'])) {
    $original_name = basename($_FILES['resource_file']['name']);
    $file_tmp = $_FILES['resource_file']['tmp_name'];
    $file_ext = pathinfo($original_name, PATHINFO_EXTENSION);
    $new_filename = time() . "_" . rand(1000,9999) . "." . $file_ext;
    $destination = $upload_dir . $new_filename;

    if (move_uploaded_file($file_tmp, $destination)) {
        $stmt = $conn->prepare("INSERT INTO files (user_id, filename, original_name, file_path, file_type) VALUES (?, ?, ?, ?, ?)");
        $file_type = mime_content_type($destination);
        $stmt->bind_param("issss", $user_id, $new_filename, $original_name, $destination, $file_type);
        $stmt->execute();
        $stmt->close();
        echo "<div class='alert alert-success'>File uploaded successfully!</div>";
    } else {
        echo "<div class='alert alert-danger'>Upload failed.</div>";
    }
}

// Handle file deletion
if (isset($_GET['delete'])) {
    $file_id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT file_path FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($file = $result->fetch_assoc()) {
        unlink($file['file_path']);
        $del = $conn->prepare("DELETE FROM files WHERE id = ?");
        $del->bind_param("i", $file_id);
        $del->execute();
        echo "<div class='alert alert-info'>File deleted.</div>";
    }
    $stmt->close();
}

// Handle download (increment download count)
if (isset($_GET['download'])) {
    $file_id = intval($_GET['download']);
    $stmt = $conn->prepare("SELECT file_path, original_name, downloads FROM files WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    if ($file && file_exists($file['file_path'])) {
        $stmt2 = $conn->prepare("UPDATE files SET downloads = downloads + 1 WHERE id = ?");
        $stmt2->bind_param("i", $file_id);
        $stmt2->execute();
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
        readfile($file['file_path']);
        exit();
    } else {
        echo "<div class='alert alert-danger'>File not found.</div>";
    }
    $stmt->close();
}

// List all files (public view – all users can see/download each other's files)
$result = $conn->query("SELECT files.*, users.username FROM user_files JOIN users ON files.user_id = users.id ORDER BY uploaded_at DESC");
?>

<h2>📂 Resource Library</h2>
<p>Share PDFs, images, or documents related to deforestation prevention.</p>

<div class="card mb-4 p-3">
    <h4>Upload a new resource</h4>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <input type="file" name="resource_file" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload</button>
    </form>
</div>

<h4>Available resources</h4>
<table class="table table-bordered table-striped">
    <thead>
        <tr><th>#</th><th>Filename</th><th>Uploaded by</th><th>Downloads</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['original_name']); ?></td>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td><?php echo $row['downloads']; ?></td>
            <td>
                <a href="?download=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">Download</a>
                <?php if($row['user_id'] == $user_id): ?>
                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this file?')">Delete</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>