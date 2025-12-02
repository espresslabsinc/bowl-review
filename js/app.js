// Bowl Review - Main Application JavaScript

const API_BASE = '/api';
let map;
let userLocation = null;
let currentUser = null;
let places = [];
let markers = [];
let selectedRatings = {
    overall: 0,
    cleanliness: 0,
    accessibility: 0
};

// Initialize app
document.addEventListener('DOMContentLoaded', () => {
    initMap();
    checkAuth();
    setupEventListeners();
    getUserLocation();
});

// Initialize Leaflet Map
function initMap() {
    map = L.map('map').setView([40.7128, -74.0060], 13); // Default to NYC

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // Click to add place marker
    map.on('click', (e) => {
        if (currentUser) {
            const { lat, lng } = e.latlng;
            showAddPlaceModal(lat, lng);
        }
    });
}

// Get user location
function getUserLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                userLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };
                map.setView([userLocation.lat, userLocation.lng], 13);
                loadPlaces();
            },
            (error) => {
                console.log('Location access denied, loading all places');
                loadPlaces();
            }
        );
    } else {
        loadPlaces();
    }
}

// Setup event listeners
function setupEventListeners() {
    // Auth buttons
    document.getElementById('login-btn').addEventListener('click', () => showModal('login-modal'));
    document.getElementById('register-btn').addEventListener('click', () => showModal('register-modal'));
    document.getElementById('logout-btn').addEventListener('click', logout);

    // Modal close buttons
    document.querySelectorAll('.modal .close').forEach(btn => {
        btn.addEventListener('click', (e) => {
            closeModal(e.target.closest('.modal').id);
        });
    });

    // Click outside modal to close
    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target.id);
        }
    });

    // Switch between login/register
    document.getElementById('switch-to-register').addEventListener('click', (e) => {
        e.preventDefault();
        closeModal('login-modal');
        showModal('register-modal');
    });

    document.getElementById('switch-to-login').addEventListener('click', (e) => {
        e.preventDefault();
        closeModal('register-modal');
        showModal('login-modal');
    });

    // Forms
    document.getElementById('login-form').addEventListener('submit', handleLogin);
    document.getElementById('register-form').addEventListener('submit', handleRegister);
    document.getElementById('add-place-form').addEventListener('submit', handleAddPlace);
    document.getElementById('add-review-form').addEventListener('submit', handleAddReview);

    // Add place button
    document.getElementById('add-place-btn').addEventListener('click', () => {
        const center = map.getCenter();
        showAddPlaceModal(center.lat, center.lng);
    });

    // Star ratings
    setupStarRating('overall-rating', 'overall');
    setupStarRating('cleanliness-rating', 'cleanliness');
    setupStarRating('accessibility-rating', 'accessibility');
}

// Star rating functionality
function setupStarRating(elementId, ratingType) {
    const container = document.getElementById(elementId);
    const stars = container.querySelectorAll('.star');

    stars.forEach(star => {
        star.addEventListener('click', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            selectedRatings[ratingType] = rating;

            stars.forEach(s => {
                const sRating = parseInt(s.getAttribute('data-rating'));
                s.classList.toggle('active', sRating <= rating);
            });
        });

        star.addEventListener('mouseenter', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            stars.forEach(s => {
                const sRating = parseInt(s.getAttribute('data-rating'));
                s.style.color = sRating <= rating ? '#FF9800' : '#E0E0E0';
            });
        });
    });

    container.addEventListener('mouseleave', () => {
        stars.forEach(s => {
            const sRating = parseInt(s.getAttribute('data-rating'));
            const isActive = sRating <= selectedRatings[ratingType];
            s.style.color = isActive ? '#FF9800' : '#E0E0E0';
        });
    });
}

// Modal functions
function showModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Authentication
function checkAuth() {
    const sessionId = localStorage.getItem('session_id');
    if (sessionId) {
        fetch(`${API_BASE}/auth.php?action=me`, {
            headers: {
                'Authorization': `Bearer ${sessionId}`
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.user) {
                currentUser = data.user;
                updateAuthUI();
            } else {
                localStorage.removeItem('session_id');
            }
        })
        .catch(error => {
            console.error('Auth check failed:', error);
            localStorage.removeItem('session_id');
        });
    }
}

function updateAuthUI() {
    if (currentUser) {
        document.getElementById('auth-section').style.display = 'none';
        document.getElementById('user-section').style.display = 'flex';
        document.getElementById('username-display').textContent = currentUser.username;
        document.getElementById('add-place-btn').style.display = 'block';
    } else {
        document.getElementById('auth-section').style.display = 'flex';
        document.getElementById('user-section').style.display = 'none';
        document.getElementById('add-place-btn').style.display = 'none';
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const username = document.getElementById('login-username').value;
    const password = document.getElementById('login-password').value;

    try {
        const response = await fetch(`${API_BASE}/auth.php?action=login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });

        const data = await response.json();

        if (data.session_id) {
            localStorage.setItem('session_id', data.session_id);
            currentUser = data.user;
            updateAuthUI();
            closeModal('login-modal');
            document.getElementById('login-form').reset();
            showSuccess('Logged in successfully!');
        } else {
            showError(data.error || 'Login failed');
        }
    } catch (error) {
        showError('Login failed. Please try again.');
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const username = document.getElementById('register-username').value;
    const email = document.getElementById('register-email').value;
    const password = document.getElementById('register-password').value;

    try {
        const response = await fetch(`${API_BASE}/auth.php?action=register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, email, password })
        });

        const data = await response.json();

        if (data.session_id) {
            localStorage.setItem('session_id', data.session_id);
            currentUser = data.user;
            updateAuthUI();
            closeModal('register-modal');
            document.getElementById('register-form').reset();
            showSuccess('Account created successfully!');
        } else {
            showError(data.error || 'Registration failed');
        }
    } catch (error) {
        showError('Registration failed. Please try again.');
    }
}

function logout() {
    const sessionId = localStorage.getItem('session_id');
    if (sessionId) {
        fetch(`${API_BASE}/auth.php?action=logout`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${sessionId}`
            }
        });
    }

    localStorage.removeItem('session_id');
    currentUser = null;
    updateAuthUI();
    showSuccess('Logged out successfully!');
}

// Places
async function loadPlaces() {
    try {
        let url = `${API_BASE}/places.php`;
        if (userLocation) {
            url += `?lat=${userLocation.lat}&lng=${userLocation.lng}&radius=10`;
        }

        const response = await fetch(url);
        const data = await response.json();

        if (data.places) {
            places = data.places;
            displayPlaces();
            displayPlacesOnMap();
        }
    } catch (error) {
        console.error('Failed to load places:', error);
        document.getElementById('places-container').innerHTML = '<p class="error">Failed to load washrooms</p>';
    }
}

function displayPlaces() {
    const container = document.getElementById('places-container');

    if (places.length === 0) {
        container.innerHTML = '<p class="empty">No washrooms found nearby. Be the first to add one!</p>';
        return;
    }

    container.innerHTML = places.map(place => `
        <div class="place-card" onclick="showPlaceDetails(${place.id})">
            <h3>${escapeHtml(place.name)}</h3>
            <p class="address">${escapeHtml(place.address)}</p>
            <div class="rating">
                <span class="stars">${renderStars(place.average_rating)}</span>
                <span>${parseFloat(place.average_rating).toFixed(1)}</span>
                <span class="review-count">(${place.review_count} reviews)</span>
            </div>
        </div>
    `).join('');
}

function displayPlacesOnMap() {
    // Clear existing markers
    markers.forEach(marker => map.removeLayer(marker));
    markers = [];

    places.forEach(place => {
        const marker = L.marker([place.latitude, place.longitude])
            .addTo(map)
            .bindPopup(`
                <div class="popup-content">
                    <h3>${escapeHtml(place.name)}</h3>
                    <p>${escapeHtml(place.address)}</p>
                    <div class="rating">
                        <span class="stars">${renderStars(place.average_rating)}</span>
                        <span>${parseFloat(place.average_rating).toFixed(1)}</span>
                    </div>
                    <button class="btn btn-primary" onclick="showPlaceDetails(${place.id})">View Details</button>
                </div>
            `);
        markers.push(marker);
    });
}

function showAddPlaceModal(lat, lng) {
    if (!currentUser) {
        showError('Please login to add a washroom');
        showModal('login-modal');
        return;
    }

    document.getElementById('place-latitude').value = lat;
    document.getElementById('place-longitude').value = lng;
    showModal('add-place-modal');
}

async function handleAddPlace(e) {
    e.preventDefault();

    const name = document.getElementById('place-name').value;
    const address = document.getElementById('place-address').value;
    const description = document.getElementById('place-description').value;
    const latitude = document.getElementById('place-latitude').value;
    const longitude = document.getElementById('place-longitude').value;

    try {
        const sessionId = localStorage.getItem('session_id');
        const response = await fetch(`${API_BASE}/places.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${sessionId}`
            },
            body: JSON.stringify({
                name,
                address,
                description,
                latitude: parseFloat(latitude),
                longitude: parseFloat(longitude)
            })
        });

        const data = await response.json();

        if (data.success) {
            closeModal('add-place-modal');
            document.getElementById('add-place-form').reset();
            showSuccess('Washroom added successfully!');
            loadPlaces();
        } else {
            showError(data.error || 'Failed to add washroom');
        }
    } catch (error) {
        showError('Failed to add washroom. Please try again.');
    }
}

async function showPlaceDetails(placeId) {
    try {
        const [placeResponse, reviewsResponse] = await Promise.all([
            fetch(`${API_BASE}/places.php?id=${placeId}`),
            fetch(`${API_BASE}/reviews.php?place_id=${placeId}`)
        ]);

        const placeData = await placeResponse.json();
        const reviewsData = await reviewsResponse.json();

        if (placeData.place) {
            displayPlaceDetails(placeData.place, reviewsData.reviews || []);
            showModal('place-details-modal');
        }
    } catch (error) {
        showError('Failed to load place details');
    }
}

function displayPlaceDetails(place, reviews) {
    const hasReviewed = currentUser && reviews.some(r => r.user_id === currentUser.id);

    const content = `
        <div class="place-details">
            <div class="place-header">
                <h2>${escapeHtml(place.name)}</h2>
                <p class="place-info">${escapeHtml(place.address)}</p>
                ${place.description ? `<p class="place-info">${escapeHtml(place.description)}</p>` : ''}
            </div>

            <div class="place-rating">
                <div>
                    <div class="rating-display">${parseFloat(place.average_rating).toFixed(1)}</div>
                    <div class="stars">${renderStars(place.average_rating)}</div>
                    <div>${place.review_count} reviews</div>
                </div>
            </div>

            ${currentUser && !hasReviewed ? `
                <button class="btn btn-primary" onclick="showAddReviewModal(${place.id})">
                    Leave a Review
                </button>
            ` : ''}

            <div class="reviews-section">
                <h3>Reviews</h3>
                ${reviews.length > 0 ? reviews.map(review => `
                    <div class="review-card">
                        <div class="review-header">
                            <span class="review-username">${escapeHtml(review.username)}</span>
                            <span class="review-date">${formatDate(review.created_at)}</span>
                        </div>
                        <div class="review-rating">${renderStars(review.rating)}</div>
                        ${review.comment ? `<p class="review-comment">${escapeHtml(review.comment)}</p>` : ''}
                        ${review.cleanliness_rating ? `<p><strong>Cleanliness:</strong> ${renderStars(review.cleanliness_rating)}</p>` : ''}
                        ${review.accessibility_rating ? `<p><strong>Accessibility:</strong> ${renderStars(review.accessibility_rating)}</p>` : ''}
                    </div>
                `).join('') : '<p class="empty">No reviews yet. Be the first to review!</p>'}
            </div>
        </div>
    `;

    document.getElementById('place-details-content').innerHTML = content;
}

function showAddReviewModal(placeId) {
    if (!currentUser) {
        showError('Please login to leave a review');
        closeModal('place-details-modal');
        showModal('login-modal');
        return;
    }

    document.getElementById('review-place-id').value = placeId;
    selectedRatings = { overall: 0, cleanliness: 0, accessibility: 0 };

    // Reset star ratings
    document.querySelectorAll('.star-rating .star').forEach(star => {
        star.classList.remove('active');
    });

    closeModal('place-details-modal');
    showModal('add-review-modal');
}

async function handleAddReview(e) {
    e.preventDefault();

    if (selectedRatings.overall === 0) {
        showError('Please select an overall rating');
        return;
    }

    const placeId = document.getElementById('review-place-id').value;
    const comment = document.getElementById('review-comment').value;

    const reviewData = {
        place_id: parseInt(placeId),
        rating: selectedRatings.overall,
        comment: comment || null
    };

    if (selectedRatings.cleanliness > 0) {
        reviewData.cleanliness_rating = selectedRatings.cleanliness;
    }

    if (selectedRatings.accessibility > 0) {
        reviewData.accessibility_rating = selectedRatings.accessibility;
    }

    try {
        const sessionId = localStorage.getItem('session_id');
        const response = await fetch(`${API_BASE}/reviews.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${sessionId}`
            },
            body: JSON.stringify(reviewData)
        });

        const data = await response.json();

        if (data.success) {
            closeModal('add-review-modal');
            document.getElementById('add-review-form').reset();
            showSuccess('Review submitted successfully!');
            loadPlaces();
            showPlaceDetails(placeId);
        } else {
            showError(data.error || 'Failed to submit review');
        }
    } catch (error) {
        showError('Failed to submit review. Please try again.');
    }
}

// Utility functions
function renderStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    let stars = '★'.repeat(fullStars);

    if (hasHalfStar && fullStars < 5) {
        stars += '☆';
    }

    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    stars += '☆'.repeat(emptyStars);

    return stars;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showSuccess(message) {
    alert(message); // Replace with toast notification in production
}

function showError(message) {
    alert(message); // Replace with toast notification in production
}
