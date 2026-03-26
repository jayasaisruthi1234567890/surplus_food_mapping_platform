<?php
// how-it-works.php
require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container my-5">
    <h1 class="text-center mb-5">How It Works</h1>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">1</h3>
                    </div>
                    <h5 class="card-title">Register</h5>
                    <p class="card-text">Create an account as a food donor or NGO. Complete your profile with organization details.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">2</h3>
                    </div>
                    <h5 class="card-title">List Food (Donors)</h5>
                    <p class="card-text">Add details about surplus food including quantity, expiry date, and pickup location.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">3</h3>
                    </div>
                    <h5 class="card-title">Find & Claim (NGOs)</h5>
                    <p class="card-text">Browse available donations on the map and claim food that matches your needs.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">4</h3>
                    </div>
                    <h5 class="card-title">Arrange Pickup</h5>
                    <p class="card-text">Coordinate pickup details and schedule a convenient time for food collection.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">5</h3>
                    </div>
                    <h5 class="card-title">Complete Transaction</h5>
                    <p class="card-text">Confirm pickup and provide feedback to build trust in the community.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <h3 class="mb-0">6</h3>
                    </div>
                    <h5 class="card-title">Track Impact</h5>
                    <p class="card-text">Monitor your contributions and see how you're helping reduce food waste.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>