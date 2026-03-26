<?php
// about.php
require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="text-center mb-4">About Us</h1>
            <div class="card">
                <div class="card-body">
                    <h3>Our Mission</h3>
                    <p>To reduce food waste and fight hunger by connecting food donors with NGOs through an innovative mapping platform.</p>
                    
                    <h3 class="mt-4">Our Vision</h3>
                    <p>A world where no edible food goes to waste and every person has access to nutritious food.</p>
                    
                    <h3 class="mt-4">What We Do</h3>
                    <p>We provide a platform that makes it easy for restaurants, grocery stores, and individuals to donate surplus food to NGOs in their area. Our mapping technology helps NGOs find and claim available food donations quickly and efficiently.</p>
                    
                    <h3 class="mt-4">Our Impact</h3>
                    <ul>
                        <li>Reduced food waste by connecting donors with recipients</li>
                        <li>Supported local communities with nutritious food</li>
                        <li>Created a sustainable food recovery network</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>