// Travel Archive Application Logic

// Global variables to store loaded data
let placesData = [];
let dreamPlacesData = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadPlaces();
    loadDreamPlaces();
    loadUsername();
    setupEventListeners();
});

// Event Listeners
function setupEventListeners() {
    // Add place form submission
    document.getElementById('add-place-form').addEventListener('submit', function(e) {
        e.preventDefault();
        addPlace();
    });
    
    // Close modal when clicking outside
    document.getElementById('add-place-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeAddPlaceModal();
        }
    });
}

// Get username from session
function loadUsername() {
    const username = localStorage.getItem('username');
    if (username) {
        document.getElementById('username-display').textContent = `Hey, ${username}`;
    }
}

// Load places from API
function loadPlaces() {
    fetch('api.php?action=get&type=places')
        .then(response => response.json())
        .then(places => {
            placesData = places;
            
            if (places.length === 0) {
                document.getElementById('empty-state').style.display = 'block';
                document.getElementById('section-title').style.display = 'none';
                document.getElementById('places-grid').style.display = 'none';
            } else {
                document.getElementById('empty-state').style.display = 'none';
                document.getElementById('section-title').style.display = 'block';
                document.getElementById('places-grid').style.display = 'grid';
                document.getElementById('place-count').textContent = places.length;
                
                displayPlaces(places);
            }
        })
        .catch(error => {
            console.error('Error loading places:', error);
            showAlert('Error loading places', 'error');
        });
}

// Display places in the grid
function displayPlaces(places) {
    const grid = document.getElementById('places-grid');
    grid.innerHTML = '';
    
    places.forEach(function(place) {
        const card = createPlaceCard(place);
        grid.appendChild(card);
    });
}

// Create a place card element
function createPlaceCard(place) {
    const card = document.createElement('div');
    card.className = 'place-card';
    
    // Create rating stars
    let stars = '';
    for (let i = 0; i < 5; i++) {
        stars += (i < place.rating) ? '★' : '☆';
    }
    
    // Format date if exists
    let dateHtml = '';
    if (place.visited_date) {
        const date = new Date(place.visited_date);
        const formattedDate = date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
        dateHtml = `<span class="place-date">📅 Visited: ${formattedDate}</span>`;
    }
    
    // Add description if exists
    const description = place.description ? 
        `<p class="place-description">${escapeHtml(place.description).replace(/\n/g, '<br>')}</p>` : '';
    
    card.innerHTML = `
        <div class="place-header">
            <h3>${escapeHtml(place.place_name)}</h3>
            <div class="place-rating">
                ${stars}
                <span class="rating-value">${place.rating}</span>
            </div>
        </div>
        <div class="place-country">
            <span class="country-flag">🌍</span>
            <span class="country-name">${escapeHtml(place.country || 'N/A')}</span>
        </div>
        ${description}
        <div class="place-footer">
            ${dateHtml}
            <button onclick="editPlace(${place.id})" class="btn btn-secondary btn-sm">Edit</button>
            <button onclick="deletePlace(${place.id})" class="btn btn-danger btn-sm">Delete</button>
        </div>
    `;
    
    return card;
}

// Show add place modal
function showAddPlaceModal() {
    document.getElementById('add-place-modal').style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

// Close add place modal
function closeAddPlaceModal() {
    document.getElementById('add-place-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('add-place-form').reset();
    document.getElementById('alert-container').innerHTML = '';
}

// Add a new place
function addPlace() {
    const placeName = document.getElementById('place_name').value.trim();
    const country = document.getElementById('country').value.trim();
    const description = document.getElementById('description').value.trim();
    const rating = document.getElementById('rating').value;
    const visitedDate = document.getElementById('visited_date').value;
    
    // Validation
    if (!placeName || !country || !rating) {
        showAlert('Please fill in all required fields', 'error');
        return;
    }
    
    const data = {
        place_name: placeName,
        country: country,
        description: description,
        rating: parseFloat(rating),
        visited_date: visitedDate || null
    };
    
    fetch('api.php?action=add&type=places', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeAddPlaceModal();
            loadPlaces();
            showAlert('Added!', 'success');
        } else {
            showAlert('Error adding place', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding place:', error);
        showAlert('Error adding place', 'error');
    });
}

// Show edit place modal
function editPlace(id) {
    const place = placesData.find(p => p.id === id);
    if (!place) return;
    
    // Populate the edit form
    document.getElementById('edit_place_name').value = place.place_name;
    document.getElementById('edit_country').value = place.country;
    document.getElementById('edit_description').value = place.description || '';
    document.getElementById('edit_rating').value = place.rating;
    document.getElementById('edit_visited_date').value = place.visited_date || '';
    
    // Store the ID
    document.getElementById('edit-place-modal').setAttribute('data-id', id);
    
    // Show modal
    document.getElementById('edit-place-modal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Close edit place modal
function closeEditPlaceModal() {
    document.getElementById('edit-place-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('edit-place-form').reset();
}

// Update a place
function updatePlace() {
    const id = document.getElementById('edit-place-modal').getAttribute('data-id');
    const placeName = document.getElementById('edit_place_name').value.trim();
    const country = document.getElementById('edit_country').value.trim();
    const description = document.getElementById('edit_description').value.trim();
    const rating = document.getElementById('edit_rating').value;
    const visitedDate = document.getElementById('edit_visited_date').value;
    
    // Validation
    if (!placeName || !country || !rating) {
        showAlert('Please fill in all required fields', 'error');
        return;
    }
    
    const data = {
        id: parseInt(id),
        place_name: placeName,
        country: country,
        description: description,
        rating: parseFloat(rating),
        visited_date: visitedDate || null
    };
    
    fetch('api.php?action=update&type=places', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeEditPlaceModal();
            loadPlaces();
            showAlert('Updated!', 'success');
        } else {
            showAlert('Error updating place', 'error');
        }
    })
    .catch(error => {
        console.error('Error updating place:', error);
        showAlert('Error updating place', 'error');
    });
}

// Delete a place
function deletePlace(id) {
    if (confirm('Are you sure you want to delete this place?')) {
        fetch(`api.php?action=delete&type=places&id=${id}`)
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    loadPlaces();
                    showAlert('Deleted!', 'success');
                } else {
                    showAlert('Error deleting place', 'error');
                }
            })
            .catch(error => {
                console.error('Error deleting place:', error);
                showAlert('Error deleting place', 'error');
            });
    }
}

// DREAM PLACES FUNCTIONALITY

// Load dream places from API
function loadDreamPlaces() {
    fetch('api.php?action=get&type=dream_places')
        .then(response => response.json())
        .then(places => {
            dreamPlacesData = places;
            
            if (places.length === 0) {
                document.getElementById('dream-empty-state').style.display = 'block';
                document.getElementById('dream-section-title').style.display = 'none';
                document.getElementById('dream-places-grid').style.display = 'none';
            } else {
                document.getElementById('dream-empty-state').style.display = 'none';
                document.getElementById('dream-section-title').style.display = 'block';
                document.getElementById('dream-places-grid').style.display = 'grid';
                document.getElementById('dream-place-count').textContent = places.length;
                
                displayDreamPlaces(places);
            }
        })
        .catch(error => {
            console.error('Error loading dream places:', error);
            showAlert('Error loading dream places', 'error');
        });
}

// Display dream places in the grid
function displayDreamPlaces(places) {
    const grid = document.getElementById('dream-places-grid');
    grid.innerHTML = '';
    
    places.forEach(function(place) {
        const card = createDreamPlaceCard(place);
        grid.appendChild(card);
    });
}

// Create a dream place card element
function createDreamPlaceCard(place) {
    const card = document.createElement('div');
    card.className = 'place-card';
    
    // Add description if exists
    const description = place.description ? 
        `<p class="place-description">${escapeHtml(place.description).replace(/\n/g, '<br>')}</p>` : '';
    
    card.innerHTML = `
        <div class="place-header">
            <h3>${escapeHtml(place.place_name)}</h3>
        </div>
        <div class="place-country">
            <span class="country-flag">🌍</span>
            <span class="country-name">${escapeHtml(place.country || 'N/A')}</span>
        </div>
        ${description}
        <div class="place-footer">
            <button onclick="editDreamPlace(${place.id})" class="btn btn-secondary btn-sm">Edit</button>
            <button onclick="deleteDreamPlace(${place.id})" class="btn btn-danger btn-sm">Delete</button>
        </div>
    `;
    
    return card;
}

// Show add dream place modal
function showAddDreamPlaceModal() {
    document.getElementById('add-dream-place-modal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Close add dream place modal
function closeAddDreamPlaceModal() {
    document.getElementById('add-dream-place-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('add-dream-place-form').reset();
}

// Add a new dream place
function addDreamPlace() {
    const placeName = document.getElementById('dream_place_name').value.trim();
    const country = document.getElementById('dream_country').value.trim();
    const description = document.getElementById('dream_description').value.trim();
    
    // Validation
    if (!placeName || !country) {
        showAlert('Please fill in all required fields', 'error');
        return;
    }
    
    const data = {
        place_name: placeName,
        country: country,
        description: description
    };
    
    fetch('api.php?action=add&type=dream_places', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeAddDreamPlaceModal();
            loadDreamPlaces();
            showAlert('Added!', 'success');
        } else {
            showAlert('Error adding dream place', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding dream place:', error);
        showAlert('Error adding dream place', 'error');
    });
}

// Show edit dream place modal
function editDreamPlace(id) {
    const place = dreamPlacesData.find(p => p.id === id);
    if (!place) return;
    
    // Populate the edit form
    document.getElementById('edit_dream_place_name').value = place.place_name;
    document.getElementById('edit_dream_country').value = place.country;
    document.getElementById('edit_dream_description').value = place.description || '';
    
    // Store the ID
    document.getElementById('edit-dream-place-modal').setAttribute('data-id', id);
    
    // Show modal
    document.getElementById('edit-dream-place-modal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Close edit dream place modal
function closeEditDreamPlaceModal() {
    document.getElementById('edit-dream-place-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('edit-dream-place-form').reset();
}

// Update a dream place
function updateDreamPlace() {
    const id = document.getElementById('edit-dream-place-modal').getAttribute('data-id');
    const placeName = document.getElementById('edit_dream_place_name').value.trim();
    const country = document.getElementById('edit_dream_country').value.trim();
    const description = document.getElementById('edit_dream_description').value.trim();
    
    // Validation
    if (!placeName || !country) {
        showAlert('Please fill in all required fields', 'error');
        return;
    }
    
    const data = {
        id: parseInt(id),
        place_name: placeName,
        country: country,
        description: description
    };
    
    fetch('api.php?action=update&type=dream_places', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeEditDreamPlaceModal();
            loadDreamPlaces();
            showAlert('Updated!', 'success');
        } else {
            showAlert('Error updating dream place', 'error');
        }
    })
    .catch(error => {
        console.error('Error updating dream place:', error);
        showAlert('Error updating dream place', 'error');
    });
}

// Delete a dream place
function deleteDreamPlace(id) {
    if (confirm('Are you sure you want to delete this dream place?')) {
        fetch(`api.php?action=delete&type=dream_places&id=${id}`)
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    loadDreamPlaces();
                    showAlert('Deleted!', 'success');
                } else {
                    showAlert('Error deleting dream place', 'error');
                }
            })
            .catch(error => {
                console.error('Error deleting dream place:', error);
                showAlert('Error deleting dream place', 'error');
            });
    }
}

// Switch to My Places view
function switchToMyPlaces() {
    document.getElementById('my-places-tab').classList.add('active');
    document.getElementById('dream-places-tab').classList.remove('active');
    document.getElementById('my-places-section').style.display = 'block';
    document.getElementById('dream-places-section').style.display = 'none';
    document.getElementById('add-place-btn').style.display = 'inline-block';
    document.getElementById('add-dream-place-btn').style.display = 'none';
}

// Switch to Dream Places view
function switchToDreamPlaces() {
    document.getElementById('my-places-tab').classList.remove('active');
    document.getElementById('dream-places-tab').classList.add('active');
    document.getElementById('my-places-section').style.display = 'none';
    document.getElementById('dream-places-section').style.display = 'block';
    document.getElementById('add-place-btn').style.display = 'none';
    document.getElementById('add-dream-place-btn').style.display = 'inline-block';
}

// Show alert message
function showAlert(message, type) {
    const alertContainer = document.getElementById('alert-container');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    alertContainer.appendChild(alertDiv);
    
    // Remove alert after 3 seconds
    setTimeout(function() {
        alertDiv.remove();
    }, 3000);
}

// Utility: Escape HTML to prevent XSS
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}
