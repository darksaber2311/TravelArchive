<?php
require_once 'config.php';

// Check authentication
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get username from session
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Travel Archive</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1>Travel Archive</h1>
            <div class="nav-links">
                <span id="username-display">Hey, User</span>
                <button id="add-place-btn" onclick="showAddPlaceModal()" class="btn btn-success">Add a Place</button>
                <button id="add-dream-place-btn" onclick="showAddDreamPlaceModal()" class="btn btn-success" style="display: none;">Add Dream Place</button>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="main-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-tabs">
                <div id="my-places-tab" class="sidebar-tab active" onclick="switchToMyPlaces()">
                    <span class="tab-icon">🏛️</span>
                    <span class="tab-text">My Places</span>
                </div>
                <div id="dream-places-tab" class="sidebar-tab" onclick="switchToDreamPlaces()">
                    <span class="tab-icon">⭐</span>
                    <span class="tab-text">My Dream Places</span>
                </div>
            </div>
        </aside>
        
        <!-- Main Content -->
        <div class="content">
            <!-- My Places Section -->
            <div id="my-places-section" class="content-section">
                <div class="container">
                    <div id="empty-state" class="empty-state" style="display: none;">
                        <h2>You haven't added any places yet</h2>
                        <p>Start keeping track of all the cool places you've visited!</p>
                        <button onclick="showAddPlaceModal()" class="btn btn-primary">Add Your First Place</button>
                    </div>
                    
                    <h2 class="section-title" id="section-title" style="display: none;">My Places (<span id="place-count">0</span>)</h2>
                    
                    <div id="places-grid" class="places-grid" style="display: none;"></div>
                </div>
            </div>
            
            <!-- Dream Places Section -->
            <div id="dream-places-section" class="content-section" style="display: none;">
                <div class="container">
                    <div id="dream-empty-state" class="empty-state" style="display: none;">
                        <h2>No dream places yet</h2>
                        <p>Add places you want to visit in the future!</p>
                        <button onclick="showAddDreamPlaceModal()" class="btn btn-primary">Add Your First Dream Place</button>
                    </div>
                    
                    <h2 class="section-title" id="dream-section-title" style="display: none;">My Dream Places (<span id="dream-place-count">0</span>)</h2>
                    
                    <div id="dream-places-grid" class="places-grid" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Place Modal -->
    <div id="add-place-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add a New Place</h2>
                <span class="close-btn" onclick="closeAddPlaceModal()">&times;</span>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="add-place-form">
                <div class="form-group">
                    <label for="place_name">Place Name <span class="required">*</span></label>
                    <input type="text" id="place_name" name="place_name" required 
                           placeholder="e.g., Paris, Eiffel Tower, etc.">
                </div>
                
                <div class="form-group">
                    <label for="country">Country <span class="required">*</span></label>
                    <input type="text" id="country" name="country" required 
                           placeholder="e.g., France, Italy, etc.">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" 
                              placeholder="Tell us about your experience at this place..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="rating">Rating <span class="required">*</span></label>
                    <select id="rating" name="rating" required>
                        <option value="">Select a rating</option>
                        <option value="1">1 ⭐ (Terrible)</option>
                        <option value="2">2 ⭐⭐ (Poor)</option>
                        <option value="3">3 ⭐⭐⭐ (Average)</option>
                        <option value="4">4 ⭐⭐⭐⭐ (Good)</option>
                        <option value="5">5 ⭐⭐⭐⭐⭐ (Excellent)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="visited_date">Date Visited</label>
                    <input type="date" id="visited_date" name="visited_date">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Place</button>
                    <button type="button" onclick="closeAddPlaceModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Place Modal -->
    <div id="edit-place-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Place</h2>
                <span class="close-btn" onclick="closeEditPlaceModal()">&times;</span>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="edit-place-form">
                <div class="form-group">
                    <label for="edit_place_name">Place Name <span class="required">*</span></label>
                    <input type="text" id="edit_place_name" name="place_name" required 
                           placeholder="e.g., Paris, Eiffel Tower, etc.">
                </div>
                
                <div class="form-group">
                    <label for="edit_country">Country <span class="required">*</span></label>
                    <input type="text" id="edit_country" name="country" required 
                           placeholder="e.g., France, Italy, etc.">
                </div>
                
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" rows="5" 
                              placeholder="Tell us about your experience at this place..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_rating">Rating <span class="required">*</span></label>
                    <select id="edit_rating" name="rating" required>
                        <option value="">Select a rating</option>
                        <option value="1">1 ⭐ (Terrible)</option>
                        <option value="2">2 ⭐⭐ (Poor)</option>
                        <option value="3">3 ⭐⭐⭐ (Average)</option>
                        <option value="4">4 ⭐⭐⭐⭐ (Good)</option>
                        <option value="5">5 ⭐⭐⭐⭐⭐ (Excellent)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_visited_date">Date Visited</label>
                    <input type="date" id="edit_visited_date" name="visited_date">
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="updatePlace()" class="btn btn-primary">Update Place</button>
                    <button type="button" onclick="closeEditPlaceModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Add Dream Place Modal -->
    <div id="add-dream-place-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add a Dream Place</h2>
                <span class="close-btn" onclick="closeAddDreamPlaceModal()">&times;</span>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="add-dream-place-form">
                <div class="form-group">
                    <label for="dream_place_name">Place Name <span class="required">*</span></label>
                    <input type="text" id="dream_place_name" name="place_name" required 
                           placeholder="e.g., Tokyo, Machu Picchu, etc.">
                </div>
                
                <div class="form-group">
                    <label for="dream_country">Country <span class="required">*</span></label>
                    <input type="text" id="dream_country" name="country" required 
                           placeholder="e.g., Japan, Peru, etc.">
                </div>
                
                <div class="form-group">
                    <label for="dream_description">Why I want to go there</label>
                    <textarea id="dream_description" name="description" rows="5" 
                              placeholder="Share your dreams and plans for this place..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="addDreamPlace()" class="btn btn-primary">Add Dream Place</button>
                    <button type="button" onclick="closeAddDreamPlaceModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Dream Place Modal -->
    <div id="edit-dream-place-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Dream Place</h2>
                <span class="close-btn" onclick="closeEditDreamPlaceModal()">&times;</span>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="edit-dream-place-form">
                <div class="form-group">
                    <label for="edit_dream_place_name">Place Name <span class="required">*</span></label>
                    <input type="text" id="edit_dream_place_name" name="place_name" required 
                           placeholder="e.g., Tokyo, Machu Picchu, etc.">
                </div>
                
                <div class="form-group">
                    <label for="edit_dream_country">Country <span class="required">*</span></label>
                    <input type="text" id="edit_dream_country" name="country" required 
                           placeholder="e.g., Japan, Peru, etc.">
                </div>
                
                <div class="form-group">
                    <label for="edit_dream_description">Why I want to go there</label>
                    <textarea id="edit_dream_description" name="description" rows="5" 
                              placeholder="Share your dreams and plans for this place..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="updateDreamPlace()" class="btn btn-primary">Update Dream Place</button>
                    <button type="button" onclick="closeEditDreamPlaceModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Set username from PHP to JavaScript
        const username = <?php echo json_encode($username); ?>;
        localStorage.setItem('username', username);
    </script>
    <script src="app.js"></script>
</body>
</html>


