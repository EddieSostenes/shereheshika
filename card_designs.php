<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

require_admin();

$msg = $err = null;

// Handle card design upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $features = trim($_POST['features'] ?? '');
    
    if (!$title || !$category || !$price) {
        $err = "Title, category, and price are required.";
    } else {
        // Handle file upload
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'assets/images/card_designs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $filename = uniqid() . '.' . $file_extension;
                $image_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO card_designs (title, category, price, description, features, image_path, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->bind_param("ssdsss", $title, $category, $price, $description, $features, $image_path);
                    
                    if ($stmt->execute()) {
                        $msg = "Card design uploaded successfully!";
                    } else {
                        $err = "Database error: " . $conn->error;
                    }
                } else {
                    $err = "Failed to upload image.";
                }
            } else {
                $err = "Invalid file type. Please upload JPG, PNG, GIF, or WebP images.";
            }
        } else {
            $err = "Please select an image to upload.";
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get image path before deleting
    $result = $conn->query("SELECT image_path FROM card_designs WHERE id = $id");
    if ($result && $row = $result->fetch_assoc()) {
        $image_path = $row['image_path'];
        
        // Delete from database
        if ($conn->query("DELETE FROM card_designs WHERE id = $id")) {
            // Delete image file
            if ($image_path && file_exists($image_path)) {
                unlink($image_path);
            }
            $msg = "Card design deleted successfully!";
        } else {
            $err = "Failed to delete card design.";
        }
    }
}

// Fetch all card designs
$card_designs = $conn->query("SELECT * FROM card_designs ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Designs Management - Shereheshika</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        body {
            background-color: var(--gray-50);
        }
        
        .cards-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }
        
        .upload-form {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-group-full {
            grid-column: 1 / -1;
        }
        
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: var(--border-radius);
            margin-top: 1rem;
            display: none;
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .design-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }
        
        .design-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .design-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: var(--gray-200);
        }
        
        .design-content {
            padding: 1.5rem;
        }
        
        .design-category {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .design-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
        }
        
        .design-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .design-features {
            list-style: none;
            padding: 0;
            margin: 1rem 0;
        }
        
        .design-features li {
            padding: 0.25rem 0;
            font-size: 0.875rem;
            color: var(--gray-600);
        }
        
        .design-features i {
            color: var(--success-color);
            margin-right: 0.5rem;
            width: 12px;
        }
        
        .design-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            margin-bottom: 1rem;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="cards-container">
        <a href="admin_panel.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Admin Panel
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-images"></i> Card Designs Management</h1>
            <p>Upload and manage card designs for different event types</p>
        </div>
        
        <?php if ($msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= e($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($err): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= e($err) ?>
            </div>
        <?php endif; ?>
        
        <!-- Upload Form -->
        <div class="upload-form">
            <h3><i class="fas fa-upload"></i> Upload New Card Design</h3>
            
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="title" class="form-label">Card Title</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="e.g., Elegant Wedding Card" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category" class="form-label">Category</label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="">Select Category</option>
                            <option value="wedding">Wedding</option>
                            <option value="birthday">Birthday</option>
                            <option value="corporate">Corporate</option>
                            <option value="graduation">Graduation</option>
                            <option value="sendoff">Send-off</option>
                            <option value="anniversary">Anniversary</option>
                            <option value="baby_shower">Baby Shower</option>
                            <option value="cultural">Cultural Event</option>
                            <option value="religious">Religious Event</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="price" class="form-label">Price (TZS)</label>
                        <input type="number" id="price" name="price" class="form-control" 
                               placeholder="e.g., 50000" min="0" step="1000" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="image" class="form-label">Card Image</label>
                        <input type="file" id="image" name="image" class="form-control" 
                               accept="image/*" required onchange="previewImage(this)">
                        <img id="imagePreview" class="image-preview" alt="Preview">
                    </div>
                    
                    <div class="form-group form-group-full">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"
                                  placeholder="Brief description of the card design"></textarea>
                    </div>
                    
                    <div class="form-group form-group-full">
                        <label for="features" class="form-label">Features (one per line)</label>
                        <textarea id="features" name="features" class="form-control" rows="4"
                                  placeholder="Customizable text&#10;High-quality print&#10;Multiple color options&#10;Digital delivery"></textarea>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3 mt-3">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Upload Card Design
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Cards Grid -->
        <div class="cards-grid">
            <?php if ($card_designs && $card_designs->num_rows > 0): ?>
                <?php while($design = $card_designs->fetch_assoc()): ?>
                <div class="design-card">
                    <?php if ($design['image_path'] && file_exists($design['image_path'])): ?>
                        <img src="<?= e($design['image_path']) ?>" alt="<?= e($design['title']) ?>" class="design-image">
                    <?php else: ?>
                        <div class="design-image" style="display: flex; align-items: center; justify-content: center; background: var(--gray-200); color: var(--gray-500);">
                            <i class="fas fa-image" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="design-content">
                        <div class="design-category"><?= e(ucfirst(str_replace('_', ' ', $design['category']))) ?></div>
                        <h4 class="design-title"><?= e($design['title']) ?></h4>
                        <div class="design-price">TZS <?= number_format($design['price']) ?></div>
                        
                        <?php if ($design['description']): ?>
                            <p style="color: var(--gray-600); font-size: 0.9rem; margin-bottom: 1rem;">
                                <?= e($design['description']) ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($design['features']): ?>
                            <ul class="design-features">
                                <?php foreach (explode("\n", $design['features']) as $feature): ?>
                                    <?php if (trim($feature)): ?>
                                        <li><i class="fas fa-check"></i> <?= e(trim($feature)) ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        
                        <div class="design-actions">
                            <button class="btn btn-sm btn-outline-primary" onclick="editDesign(<?= $design['id'] ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteDesign(<?= $design['id'] ?>, '<?= e($design['title']) ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--gray-500);">
                    <i class="fas fa-images" style="font-size: 4rem; margin-bottom: 1rem; color: var(--gray-300);"></i>
                    <h3>No card designs yet</h3>
                    <p>Upload your first card design using the form above</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function editDesign(id) {
            // Implement edit functionality
            alert('Edit functionality would be implemented here for design ID: ' + id);
        }
        
        function deleteDesign(id, title) {
            if (confirm('Are you sure you want to delete "' + title + '"? This action cannot be undone.')) {
                window.location.href = '?delete=' + id;
            }
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const price = document.getElementById('price').value;
            if (price <= 0) {
                e.preventDefault();
                alert('Please enter a valid price greater than 0');
                return;
            }
        });
    </script>
</body>
</html>