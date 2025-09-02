<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$msg=$err=null;

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $event_date = $_POST['event_date'] ?? '';
  $location = trim($_POST['location'] ?? '');
  if(!$title || !$event_date || !$location){
    $err = "Please fill required fields.";
  } else {
    $stmt = $conn->prepare("INSERT INTO events (user_id,title,description,event_date,location) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $u['id'], $title, $description, $event_date, $location);
    if($stmt->execute()){
      $event_id = $conn->insert_id;
      header("Location: invite_guests.php?event_id=$event_id");
      exit;
    } else { $err="DB error."; }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event - Shereheshika</title>
    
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
        
        .create-event-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .page-header {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .page-header h1 {
            margin: 0;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .page-header p {
            margin: 0.5rem 0 0 0;
            color: var(--gray-600);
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
        
        .back-link:hover {
            color: var(--primary-dark);
        }
        
        .form-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section:last-child {
            margin-bottom: 0;
        }
        
        .form-section h3 {
            color: var(--gray-900);
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .form-group .help-text {
            font-size: 0.875rem;
            color: var(--gray-500);
            margin-top: 0.25rem;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }
        
        .input-group .form-control {
            padding-left: 3rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            transition: all 0.2s ease;
            background-color: var(--white);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            padding-top: 2rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .event-preview {
            background: var(--gray-50);
            border: 2px dashed var(--gray-300);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .preview-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: var(--white);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .create-event-container {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="create-event-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="page-header">
            <h1>
                <i class="fas fa-plus-circle" style="color: var(--primary-color);"></i>
                Create New Event
            </h1>
            <p>Fill in the details below to create your event and start inviting guests.</p>
        </div>
        
        <?php if($msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= e($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if($err): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= e($err) ?>
            </div>
        <?php endif; ?>
        
        <div class="form-card">
            <form method="post" id="eventForm">
                <div class="form-section">
                    <h3>Event Information</h3>
                    
                    <div class="form-group">
                        <label for="title">Event Title *</label>
                        <div class="input-group">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="text" id="title" name="title" class="form-control" 
                                   placeholder="Enter your event title" required>
                        </div>
                        <div class="help-text">Choose a clear, descriptive title for your event</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" 
                                  placeholder="Describe your event, what guests can expect, dress code, etc."></textarea>
                        <div class="help-text">Provide details about your event to help guests understand what to expect</div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Event Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="event_date">Event Date *</label>
                            <div class="input-group">
                                <i class="fas fa-calendar"></i>
                                <input type="date" id="event_date" name="event_date" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Location *</label>
                            <div class="input-group">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" id="location" name="location" class="form-control" 
                                       placeholder="Enter event location" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Event Preview -->
                <div class="event-preview" id="eventPreview" style="display: none;">
                    <div class="preview-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h4 id="previewTitle">Event Preview</h4>
                    <p id="previewDescription">Event description will appear here</p>
                    <div style="display: flex; justify-content: center; gap: 2rem; margin-top: 1rem;">
                        <span id="previewDate"><i class="fas fa-calendar"></i> Date</span>
                        <span id="previewLocation"><i class="fas fa-map-marker-alt"></i> Location</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Event
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Real-time preview
        const titleInput = document.getElementById('title');
        const descriptionInput = document.getElementById('description');
        const dateInput = document.getElementById('event_date');
        const locationInput = document.getElementById('location');
        
        const preview = document.getElementById('eventPreview');
        const previewTitle = document.getElementById('previewTitle');
        const previewDescription = document.getElementById('previewDescription');
        const previewDate = document.getElementById('previewDate');
        const previewLocation = document.getElementById('previewLocation');
        
        function updatePreview() {
            const title = titleInput.value.trim();
            const description = descriptionInput.value.trim();
            const date = dateInput.value;
            const location = locationInput.value.trim();
            
            if (title || description || date || location) {
                preview.style.display = 'block';
                previewTitle.textContent = title || 'Event Title';
                previewDescription.textContent = description || 'Event description will appear here';
                previewDate.innerHTML = `<i class="fas fa-calendar"></i> ${date || 'Date'}`;
                previewLocation.innerHTML = `<i class="fas fa-map-marker-alt"></i> ${location || 'Location'}`;
            } else {
                preview.style.display = 'none';
            }
        }
        
        titleInput.addEventListener('input', updatePreview);
        descriptionInput.addEventListener('input', updatePreview);
        dateInput.addEventListener('input', updatePreview);
        locationInput.addEventListener('input', updatePreview);
        
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        dateInput.setAttribute('min', today);
        
        // Form validation
        document.getElementById('eventForm').addEventListener('submit', function(e) {
            const title = titleInput.value.trim();
            const date = dateInput.value;
            const location = locationInput.value.trim();
            
            if (!title || !date || !location) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            // Check if date is in the future
            const selectedDate = new Date(date);
            const currentDate = new Date();
            currentDate.setHours(0, 0, 0, 0);
            
            if (selectedDate < currentDate) {
                e.preventDefault();
                alert('Please select a future date for your event.');
                return;
            }
        });
        
        // Add interactive effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.01)';
                this.parentElement.style.transition = 'transform 0.2s ease';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>