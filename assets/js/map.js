// assets/js/map.js
let map;
let markers = [];

function initMap() {
    // Default center (you can change this to your location)
    const defaultCenter = { lat: 40.7128, lng: -74.0060 };
    
    map = new google.maps.Map(document.getElementById('map'), {
        center: defaultCenter,
        zoom: 12
    });
    
    loadDonations();
}

function loadDonations() {
    $.ajax({
        url: '../api/get-donations.php',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                clearMarkers();
                response.data.forEach(addMarker);
            }
        }
    });
}

function addMarker(donation) {
    if (!donation.latitude || !donation.longitude) return;
    
    const marker = new google.maps.Marker({
        position: { lat: parseFloat(donation.latitude), lng: parseFloat(donation.longitude) },
        map: map,
        title: donation.food_name
    });
    
    const infoWindow = new google.maps.InfoWindow({
        content: `
            <div class="map-info-window">
                <h5>${donation.food_name}</h5>
                <p><strong>Quantity:</strong> ${donation.quantity}</p>
                <p><strong>Expires:</strong> ${new Date(donation.expiry_date).toLocaleDateString()}</p>
                <p><strong>Donor:</strong> ${donation.donor_name}</p>
                <button onclick="claimFood(${donation.id})" class="btn btn-sm btn-success">Claim</button>
            </div>
        `
    });
    
    marker.addListener('click', () => {
        infoWindow.open(map, marker);
    });
    
    markers.push(marker);
}

function clearMarkers() {
    markers.forEach(marker => marker.setMap(null));
    markers = [];
}

function claimFood(donationId) {
    if (confirm('Are you sure you want to claim this food?')) {
        $.ajax({
            url: '../api/claim-food-api.php',
            method: 'POST',
            data: { donation_id: donationId },
            success: function(response) {
                if (response.success) {
                    alert('Food claimed successfully!');
                    loadDonations();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}

// Geocoding function
function geocodeAddress(address, callback) {
    const geocoder = new google.maps.Geocoder();
    geocoder.geocode({ address: address }, (results, status) => {
        if (status === 'OK') {
            callback(results[0].geometry.location);
        } else {
            console.error('Geocode failed: ' + status);
            callback(null);
        }
    });
}